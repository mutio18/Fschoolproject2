<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$contract_id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Get contract details
if ($_SESSION['user_type'] === 'client') {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, u.username as freelancer_name, u.id as freelancer_id
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.freelancer_id = u.id
        WHERE c.id = ? AND c.client_id = ?
    ");
} else {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, u.username as client_name, u.id as client_id
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.client_id = u.id
        WHERE c.id = ? AND c.freelancer_id = ?
    ");
}

$stmt->bind_param("ii", $contract_id, $user_id);
$stmt->execute();
$contract = $stmt->get_result()->fetch_assoc();

if (!$contract) {
    die("Contract not found.");
}

// Handle completion and review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'];
    $comment = trim($_POST['comment']);
    
    // Convert rating to string for ENUM (since ENUM values are stored as strings)
    $rating_str = (string)$rating;
    
    // Validate rating range
    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating.";
    } else {
        // Determine who is reviewing whom
        if ($_SESSION['user_type'] === 'client') {
            $reviewer_id = $user_id;
            $reviewee_id = $contract['freelancer_id'];
        } else {
            $reviewer_id = $user_id;
            $reviewee_id = $contract['client_id'];
        }
        
        // Check if review already exists
        $check_stmt = $conn->prepare("SELECT id FROM reviews WHERE contract_id = ? AND reviewer_id = ?");
        $check_stmt->bind_param("ii", $contract_id, $reviewer_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = "You have already reviewed this contract.";
        } else {
            // Insert review - use the string value for ENUM
            $stmt = $conn->prepare("INSERT INTO reviews (contract_id, reviewer_id, reviewee_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiss", $contract_id, $reviewer_id, $reviewee_id, $rating_str, $comment);
            
            if ($stmt->execute()) {
                // Mark contract as completed if not already
                if ($contract['status'] !== 'completed') {
                    $update_stmt = $conn->prepare("UPDATE contracts SET status = 'completed' WHERE id = ?");
                    $update_stmt->bind_param("i", $contract_id);
                    $update_stmt->execute();
                }
                
                $success = "Thank you for your review!";
                header("refresh:2;url=my-contracts.php");
            } else {
                $error = "Failed to submit review. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Project - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .rating-stars {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .rating-stars input {
            display: none;
        }
        .rating-stars label {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }
        .rating-stars label:hover,
        .rating-stars input:checked ~ label {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container" style="margin-top: 100px;">
        <h2 class="text-center">Complete Project</h2>
        
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
            <h3><?php echo htmlspecialchars($contract['project_title']); ?></h3>
            <p>
                <?php if ($_SESSION['user_type'] === 'client'): ?>
                    Freelancer: <?php echo htmlspecialchars($contract['freelancer_name']); ?>
                <?php else: ?>
                    Client: <?php echo htmlspecialchars($contract['client_name']); ?>
                <?php endif; ?>
            </p>
            <p>Salary: KES<?php echo number_format($contract['salary']); ?></p>
        </div>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Rate your experience</label>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                    <label for="star<?php echo $i; ?>">★</label>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="comment">Review Comment (Optional)</label>
                <textarea id="comment" name="comment" rows="4" placeholder="Share your experience working on this project..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Review & Complete Project</button>
            <a href="contract-details.php?id=<?php echo $contract_id; ?>" class="btn btn-outline" style="width: 100%; margin-top: 0.5rem;">Cancel</a>
        </form>
    </div>
</body>
</html>
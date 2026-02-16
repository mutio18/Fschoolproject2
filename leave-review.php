<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$contract_id = $_GET['contract_id'] ?? 0;
$error = '';
$success = '';

// Get contract details
$stmt = $conn->prepare("
    SELECT c.*, 
           p.title as project_title,
           CASE 
               WHEN ? = c.client_id THEN c.freelancer_id
               ELSE c.client_id
           END as reviewee_id,
           CASE 
               WHEN ? = c.client_id THEN u_f.username
               ELSE u_c.username
           END as reviewee_name,
           CASE 
               WHEN ? = c.client_id THEN u_f.user_type
               ELSE u_c.user_type
           END as reviewee_type
    FROM contracts c
    JOIN projects p ON c.project_id = p.id
    LEFT JOIN users u_f ON c.freelancer_id = u_f.id
    LEFT JOIN users u_c ON c.client_id = u_c.id
    WHERE c.id = ? AND (c.client_id = ? OR c.freelancer_id = ?) AND c.status = 'completed'
");
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $contract_id, $user_id, $user_id);
$stmt->execute();
$contract = $stmt->get_result()->fetch_assoc();

if (!$contract) {
    die("Contract not found or you don't have permission to review it.");
}

// Check if review already exists
$check_stmt = $conn->prepare("SELECT id FROM reviews WHERE contract_id = ? AND reviewer_id = ?");
$check_stmt->bind_param("ii", $contract_id, $user_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    die("You have already reviewed this contract.");
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if (empty($rating) || $rating < 1 || $rating > 5) {
        $error = 'Please select a valid rating between 1 and 5.';
    } else {
        $stmt = $conn->prepare("INSERT INTO reviews (contract_id, reviewer_id, reviewee_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $contract_id, $user_id, $contract['reviewee_id'], $rating, $comment);
        
        if ($stmt->execute()) {
            $success = 'Review submitted successfully!';
            header("refresh:2;url=reviews.php");
        } else {
            $error = 'Failed to submit review. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Review - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .rating-input {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .rating-input input {
            display: none;
        }
        .rating-input label {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }
        .rating-input label:hover,
        .rating-input input:checked ~ label {
            color: #ffc107;
        }
        .rating-input input:checked ~ label {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container" style="margin-top: 100px;">
        <h2 class="text-center">Leave a Review</h2>
        
        <!-- Contract Info -->
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
            <h3><?php echo htmlspecialchars($contract['project_title']); ?></h3>
            <p>You're reviewing <strong><?php echo htmlspecialchars($contract['reviewee_name']); ?></strong> 
               (<?php echo ucfirst($contract['reviewee_type']); ?>)</p>
            <p>Contract Amount: $<?php echo number_format($contract['agreed_amount'], 2); ?></p>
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

        <form method="POST" action="">
            <div class="form-group">
                <label>Rating</label>
                <div class="rating-input">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                    <label for="star<?php echo $i; ?>">★</label>
                    <?php endfor; ?>
                </div>
                <small>Select a rating from 1 (worst) to 5 (best)</small>
            </div>
            
            <div class="form-group">
                <label for="comment">Review Comment (Optional)</label>
                <textarea id="comment" name="comment" rows="5" placeholder="Share your experience working with this person..."><?php echo $_POST['comment'] ?? ''; ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Review</button>
            <a href="reviews.php" class="btn btn-outline" style="width: 100%; margin-top: 0.5rem;">Cancel</a>
        </form>
    </div>
</body>
</html>
<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get contracts based on user type
if ($_SESSION['user_type'] === 'client') {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, u.username as freelancer_name, p.salary as project_salary
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.freelancer_id = u.id
        WHERE c.client_id = ?
        ORDER BY c.created_at DESC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, u.username as client_name, p.salary as project_salary
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.client_id = u.id
        WHERE c.freelancer_id = ?
        ORDER BY c.created_at DESC
    ");
}

// Check if prepare was successful
if ($stmt === false) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$contracts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Contracts - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>My Contracts</h1>

        <div class="contracts-list">
            <?php foreach ($contracts as $contract): ?>
            <div class="contract-card" style="background: white; padding: 1.5rem; margin-bottom: 1rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <h3><?php echo htmlspecialchars($contract['project_title']); ?></h3>
                        <p>
                            <?php if ($_SESSION['user_type'] === 'client'): ?>
                                Freelancer: <?php echo htmlspecialchars($contract['freelancer_name']); ?>
                            <?php else: ?>
                                Client: <?php echo htmlspecialchars($contract['client_name']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <span class="contract-amount" style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                            KES <?php echo number_format($contract['salary']); ?>
                        </span>
                        <div style="margin-top: 0.5rem;">
                            <span class="status-badge" style="background: <?php 
                                echo $contract['status'] == 'active' ? '#28a745' : 
                                      ($contract['status'] == 'completed' ? '#6c757d' : '#dc3545'); 
                            ?>; color: white; padding: 0.25rem 0.5rem; border-radius: 15px; font-size: 0.8rem;">
                                <?php echo ucfirst($contract['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div style="margin: 1rem 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <strong>Start Date:</strong><br>
                        <?php echo date('M d, Y', strtotime($contract['start_date'])); ?>
                    </div>
                    <div>
                        <strong>End Date:</strong><br>
                        <?php echo date('M d, Y', strtotime($contract['end_date'])); ?>
                    </div>
                    <div>
                        <strong>Project Budget:</strong><br>
                        KES<?php echo number_format($contract['project_salary']); ?>
                    </div>
                </div>
                
                <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                    <a href="contract-details.php?id=<?php echo $contract['id']; ?>" class="btn btn-primary">View Details</a>
                    <a href="workroom.php?contract=<?php echo $contract['id']; ?>" class="btn btn-outline">Workroom</a>
                    <?php if ($contract['status'] === 'completed'): ?>
                        <a href="leave-review.php?contract_id=<?php echo $contract['id']; ?>" class="btn btn-outline">Leave Review</a>
                         <a href="reviews.php" class="btn btn-outline">View All Reviews</a>
                    <?php endif; ?>
                </div>

            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($contracts)): ?>
            <div class="text-center" style="padding: 3rem;">
                <h3>No contracts yet</h3>
                <p>
                    <?php if ($_SESSION['user_type'] === 'client'): ?>
                        Post projects and accept bids to start contracts.
                    <?php else: ?>
                        Get your bids accepted to start contracts.
                    <?php endif; ?>
                </p>
                <?php if ($_SESSION['user_type'] === 'client'): ?>
                    <a href="post-project.php" class="btn btn-primary">Post a Project</a>
                <?php else: ?>
                    <a href="projects.php" class="btn btn-primary">Browse Projects</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
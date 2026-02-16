<?php
require_once 'config.php';
requireFreelancer();

if ($_SESSION['user_type'] !== 'freelancer') {
    header("Location: dashboard.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Check connection
if (!$conn) {
    die("Database connection failed");
}

$user_id = $_SESSION['user_id'];
$applications = [];

// ================================
// GET FREELANCER APPLICATIONS - FIXED COLUMN NAMES
// ================================
$sql = "
    SELECT a.*, 
           p.title AS project_title,
           p.salary AS project_salary,
           p.status AS project_status,
           u.username AS client_name
    FROM job_applications a
    JOIN projects p ON a.project_id = p.id
    JOIN users u ON p.client_id = u.id
    WHERE a.freelancer_id = ?
    ORDER BY a.applied_at DESC  -- Changed from created_at to applied_at
";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    // Log the error for debugging
    error_log("SQL Prepare Error: " . $conn->error);
    die("There was an error preparing the query. Please check the logs.");
}

$stmt->bind_param("i", $user_id);
    
if (!$stmt->execute()) {
    error_log("SQL Execute Error: " . $stmt->error);
    die("There was an error executing the query. Please check the logs.");
}

$result = $stmt->get_result();
    
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'header.php'; ?>

<div class="container" style="padding-top: 100px;">
    <h1>My Applications</h1>

    <div class="bids-list">
        <?php foreach ($applications as $app): ?>
            <div class="bid-item"
                 style="background:white;padding:1.5rem;margin-bottom:1rem;
                        border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">

                <div style="display:flex;justify-content:space-between;align-items:start;">
                    <div>
                        <h3><?php echo htmlspecialchars($app['project_title']); ?></h3>
                        <p>Client: <?php echo htmlspecialchars($app['client_name']); ?></p>
                    </div>

                    <div style="text-align:right;">
                        <?php if ($app['expected_salary']): ?>
                            <span style="font-size:1.5rem;font-weight:bold;color:#007bff;">
                                KES <?php echo number_format($app['expected_salary']); ?>
                            </span>
                        <?php endif; ?>

                        <div style="margin-top:0.5rem;">
                            <span class="status-badge"
                                  style="background: <?php
                                      echo $app['status'] === 'accepted' ? '#28a745' :
                                           ($app['status'] === 'rejected' ? '#dc3545' : '#6c757d');
                                  ?>;
                                  color:white;padding:0.25rem 0.5rem;
                                  border-radius:15px;font-size:0.8rem;">
                                <?php echo ucfirst($app['status'] ?? 'pending'); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div style="margin:1rem 0;">
                    <p><strong>Cover Letter:</strong></p>
                    <p><?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?></p>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;
                            font-size:0.9rem;color:#666;">
                    <span>
                        Project Salary: KES <?php echo number_format($app['project_salary']); ?>
                    </span>

                    <span>
                        Submitted: <?php 
                            // Use applied_at instead of created_at
                            echo date('M d, Y', strtotime($app['applied_at'] ?? $app['applied_at'])); 
                        ?>
                    </span>
                </div>

                <?php if (!empty($app['cv_file'])): ?>
                    <div style="margin-top:1rem;">
                        <a href="<?php echo htmlspecialchars($app['cv_file']); ?>"
                           target="_blank"
                           class="btn btn-outline btn-sm">
                            📄 View Uploaded CV
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($applications)): ?>
        <div class="text-center" style="padding:3rem;">
            <h3>No applications submitted yet</h3>
            <p>Apply for jobs to start your freelance journey!</p>
            <a href="projects.php" class="btn btn-primary">Browse Jobs</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
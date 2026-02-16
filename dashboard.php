<?php
// dashboard.php
require_once 'config.php';
$db = new Database();
$conn = $db->getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get user stats
if ($user_type === 'client') {
    // Client stats
    $projects_count = $conn->query("SELECT COUNT(*) FROM projects WHERE client_id = $user_id")->fetch_row()[0];
    $active_projects = $conn->query("SELECT COUNT(*) FROM projects WHERE client_id = $user_id AND status = 'in_progress'")->fetch_row()[0];
    $completed_projects = $conn->query("SELECT COUNT(*) FROM projects WHERE client_id = $user_id AND status = 'completed'")->fetch_row()[0];
} else {
    // Freelancer stats
    $applications_count = $conn->query("SELECT COUNT(*) FROM job_applications WHERE freelancer_id = $user_id")->fetch_row()[0];
    $active_contracts = $conn->query("SELECT COUNT(*) FROM contracts WHERE freelancer_id = $user_id AND status = 'active'")->fetch_row()[0];
    $completed_contracts = $conn->query("SELECT COUNT(*) FROM contracts WHERE freelancer_id = $user_id AND status = 'completed'")->fetch_row()[0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav class="navbar container">
            <a href="index.php" class="logo">FreelanceHub</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="projects.php">Projects</a></li>
                <li><a href="freelancers.php">Freelancers</a></li>
            </ul>
            <div class="auth-buttons">
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        </nav>
    </header>

    <div class="dashboard container">
        <div class="dashboard-header">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
            <p>Here's your dashboard overview.</p>
        </div>

        <!-- Stats Section -->
        <div class="stats-grid">
            <?php if ($user_type === 'client'): ?>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $projects_count; ?></span>
                    <span class="stat-label">Total Projects</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $active_projects; ?></span>
                    <span class="stat-label">Active Projects</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $completed_projects; ?></span>
                    <span class="stat-label">Completed Projects</span>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $applications_count; ?></span>
                    <span class="stat-label">Total Applications</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $active_contracts; ?></span>
                    <span class="stat-label">Active Contracts</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $completed_contracts; ?></span>
                    <span class="stat-label">Completed Contracts</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 3rem;">
            <?php if ($user_type === 'client'): ?>
                <a href="post-project.php" class="btn btn-primary">Post New Project</a>
                <a href="my-projects.php" class="btn btn-outline">My Projects</a>
                <a href="my-contracts.php" class="btn btn-outline">My Contracts</a>
            <?php else: ?>
                <a href="projects.php" class="btn btn-primary">Browse Projects</a>
                <a href="my-applications.php" class="btn btn-outline">My Applications</a>
                <a href="my-contracts.php" class="btn btn-outline">My Contracts</a>
                <a href="profile.php" class="btn btn-outline">Edit Profile</a>
            <?php endif; ?>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h2>Recent Activity</h2>
            <div class="activity-list" style="background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                <?php
                if ($user_type === 'client') {
                    $stmt = $conn->prepare("
                        SELECT p.title, p.status, p.created_at 
                        FROM projects p 
                        WHERE p.client_id = ? 
                        ORDER BY p.created_at DESC 
                        LIMIT 5
                    ");
                } else {
                    $stmt = $conn->prepare("
                        SELECT p.title, a.status, a.applied_at as created_at 
                        FROM job_applications a 
                        JOIN projects p ON a.project_id = p.id 
                        WHERE a.freelancer_id = ? 
                        ORDER BY a.applied_at DESC 
                        LIMIT 5
                    ");
                }
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo '<div style="padding: 1rem; border-bottom: 1px solid #eee;">';
                        echo '<strong>' . htmlspecialchars($row['title']) . '</strong>';
                        echo '<br><small>Status: ' . ucfirst(str_replace('_', ' ', $row['status'])) . '</small>';
                        echo '<br><small>Date: ' . date('M d, Y', strtotime($row['created_at'])) . '</small>';
                        echo '</div>';
                    }
                } else {
                    echo '<p>No recent activity.</p>';
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>
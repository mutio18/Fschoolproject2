<?php
require_once '../config.php';
requireLogin();

// Check if user is admin (you'll need to add an admin field to users table)
if ($_SESSION['user_type'] !== 'admin') {
    header("Location: admin.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get stats for admin dashboard
$stats = [
    'total_users' => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    'total_projects' => $conn->query("SELECT COUNT(*) FROM projects")->fetch_row()[0],
    'total_contracts' => $conn->query("SELECT COUNT(*) FROM contracts")->fetch_row()[0],
    'total_earnings' => $conn->query("SELECT COALESCE(SUM(agreed_amount), 0) FROM contracts WHERE status = 'completed'")->fetch_row()[0],
    'pending_projects' => $conn->query("SELECT COUNT(*) FROM projects WHERE status = 'open'")->fetch_row()[0],
    'active_contracts' => $conn->query("SELECT COUNT(*) FROM contracts WHERE status = 'active'")->fetch_row()[0],
];

// Get recent activities
$recent_activities = [];
$stmt = $conn->prepare("
    (SELECT 'project' as type, title as description, created_at FROM projects ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'user' as type, username as description, created_at FROM users ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'contract' as type, CONCAT('Contract #', id) as description, created_at FROM contracts ORDER BY created_at DESC LIMIT 5)
    ORDER BY created_at DESC LIMIT 10
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_activities[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .admin-stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
        }
        .admin-stat-card.users { border-left-color: #28a745; }
        .admin-stat-card.projects { border-left-color: #ffc107; }
        .admin-stat-card.contracts { border-left-color: #dc3545; }
        .admin-stat-card.earnings { border-left-color: #6f42c1; }
        .admin-stat-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        .admin-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
        }
        .admin-sidebar {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
        }
        .admin-sidebar a {
            display: block;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            text-decoration: none;
            color: #333;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .admin-sidebar a:hover, .admin-sidebar a.active {
            background: #007bff;
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Admin Dashboard</h1>
        
        <!-- Stats Overview -->
        <div class="admin-stats">
            <div class="admin-stat-card users">
                <span class="admin-stat-number"><?php echo $stats['total_users']; ?></span>
                <span class="stat-label">Total Users</span>
            </div>
            <div class="admin-stat-card projects">
                <span class="admin-stat-number"><?php echo $stats['total_projects']; ?></span>
                <span class="stat-label">Total Projects</span>
            </div>
            <div class="admin-stat-card contracts">
                <span class="admin-stat-number"><?php echo $stats['total_contracts']; ?></span>
                <span class="stat-label">Total Contracts</span>
            </div>
            <div class="admin-stat-card earnings">
                <span class="admin-stat-number">$<?php echo number_format($stats['total_earnings'], 2); ?></span>
                <span class="stat-label">Platform Earnings</span>
            </div>
        </div>

        <div class="admin-layout">
            <!-- Sidebar -->
            <div class="admin-sidebar">
                <h3>Admin Menu</h3>
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="users.php">User Management</a>
                <a href="projects.php">Project Moderation</a>
                <a href="transactions.php">Transactions</a>
                <a href="reports.php">Reports</a>
                <a href="../dashboard.php">← Back to Main Site</a>
            </div>

            <!-- Main Content -->
            <div class="admin-content">
                <!-- Quick Stats -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                    <div style="background: white; padding: 1.5rem; border-radius: 10px; text-align: center;">
                        <h3 style="margin: 0 0 0.5rem 0; color: #ffc107;">Pending Projects</h3>
                        <div style="font-size: 2rem; font-weight: bold; color: #ffc107;">
                            <?php echo $stats['pending_projects']; ?>
                        </div>
                    </div>
                    <div style="background: white; padding: 1.5rem; border-radius: 10px; text-align: center;">
                        <h3 style="margin: 0 0 0.5rem 0; color: #28a745;">Active Contracts</h3>
                        <div style="font-size: 2rem; font-weight: bold; color: #28a745;">
                            <?php echo $stats['active_contracts']; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div style="background: white; padding: 1.5rem; border-radius: 10px;">
                    <h3>Recent Activity</h3>
                    <div class="activity-list">
                        <?php foreach ($recent_activities as $activity): ?>
                        <div style="padding: 0.75rem; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 1rem;">
                            <span style="
                                background: <?php 
                                    echo $activity['type'] == 'project' ? '#ffc107' : 
                                           ($activity['type'] == 'user' ? '#28a745' : '#007bff'); 
                                ?>; 
                                color: white; 
                                padding: 0.25rem 0.5rem; 
                                border-radius: 15px; 
                                font-size: 0.7rem;
                            ">
                                <?php echo ucfirst($activity['type']); ?>
                            </span>
                            <span style="flex: 1;"><?php echo htmlspecialchars($activity['description']); ?></span>
                            <span style="color: #666; font-size: 0.8rem;">
                                <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
require_once 'config.php';
requireLogin();
if ($_SESSION['user_type'] !== 'client') {
    header("Location: dashboard.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$user_id = $_SESSION['user_id'];
$projects = [];

$stmt = $conn->prepare("SELECT p.*, c.name as category_name, 
                       (SELECT COUNT(*) FROM job_applications WHERE project_id = p.id) as application_count
                       FROM projects p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.client_id = ? 
                       ORDER BY p.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $projects[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Projects - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>My Projects</h1>
        <a href="post-project.php" class="btn btn-primary">Post New Project</a>

        <div class="projects-grid" style="margin-top: 2rem;">
            <?php foreach ($projects as $project): ?>
            <div class="project-card">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                    <span class="status-badge" style="background: <?php 
                        echo $project['status'] == 'open' ? '#28a745' : 
                              ($project['status'] == 'in_progress' ? '#007bff' : '#6c757d'); 
                    ?>; color: white; padding: 0.25rem 0.5rem; border-radius: 15px; font-size: 0.8rem;">
                        <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                    </span>
                </div>
                <p><?php echo substr(htmlspecialchars($project['description']), 0, 150); ?>...</p>
                <div class="project-meta">
                    <span class="salary">KES <?php echo number_format($project['salary']); ?></span>
                    <span class="deadline">Due: <?php echo date('M d, Y', strtotime($project['deadline'])); ?></span>
                </div>
                <div class="project-info">
                    <small>Category: <?php echo htmlspecialchars($project['category_name']); ?></small>
                    <small>Applications: <?php echo $project['application_count']; ?></small>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 1rem;">
                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-outline">View Details</a>
                    <a href="project-applications.php?id=<?php echo $project['id']; ?>" class="btn btn-primary">View Applications (<?php echo $project['application_count']; ?>)</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($projects)): ?>
            <div class="text-center" style="padding: 3rem;">
                <h3>No projects posted yet</h3>
                <p>Start by posting your first project!</p>
                <a href="post-project.php" class="btn btn-primary">Post Your First Project</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
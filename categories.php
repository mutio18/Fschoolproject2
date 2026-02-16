<?php
require_once 'config.php';
$db = new Database();
$conn = $db->getConnection();

// Get all categories with project counts
$categories = [];
$stmt = $conn->prepare("
    SELECT c.*, COUNT(p.id) as project_count 
    FROM categories c 
    LEFT JOIN projects p ON c.id = p.category_id AND p.status = 'open'
    GROUP BY c.id 
    ORDER BY project_count DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Get featured projects from each category
$featured_projects = [];
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, u.username as client_name
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    JOIN users u ON p.client_id = u.id
    WHERE p.status = 'open'
    ORDER BY p.created_at DESC
    LIMIT 6
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $featured_projects[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Categories - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .category-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .category-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .project-count {
            background: #007bff;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            display: inline-block;
            margin-top: 0.5rem;
        }
        .category-description {
            color: #666;
            margin: 1rem 0;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Browse Categories</h1>
        <p style="text-align: center; color: #666; margin-bottom: 3rem; font-size: 1.1rem;">
            Find projects that match your skills and interests
        </p>

        <!-- Categories Grid -->
        <div class="categories-grid">
            <?php foreach ($categories as $category): ?>
            <a href="projects.php?category=<?php echo $category['id']; ?>" 
               style="text-decoration: none; color: inherit;">
                <div class="category-card">
                    <div class="category-icon">
                        <?php 
                        // Simple icon mapping
                        $icons = [
                            'Web Development' => '💻',
                            'Mobile Development' => '📱',
                            'Graphic Design' => '🎨',
                            'Content Writing' => '✍️',
                            'Digital Marketing' => '📈',
                            'Data Entry' => '📊'
                        ];
                        echo $icons[$category['name']] ?? '📁';
                        ?>
                    </div>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p class="category-description">
                        <?php echo htmlspecialchars($category['description']); ?>
                    </p>
                    <span class="project-count">
                        <?php echo $category['project_count']; ?> Open Projects
                    </span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Featured Projects -->
        <div class="projects-section">
            <h2 class="section-title">Featured Projects</h2>
            <div class="projects-grid">
                <?php foreach ($featured_projects as $project): ?>
                <div class="project-card">
                    <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                    <p><?php echo substr(htmlspecialchars($project['description']), 0, 150); ?>...</p>
                    <div class="project-meta">
                        <span class="salary">KES<?php echo number_format($project['salary']); ?></span>
                        <span class="deadline">Due: <?php echo date('M d, Y', strtotime($project['deadline'])); ?></span>
                    </div>
                    <div class="project-info">
                        <small>Category: <?php echo htmlspecialchars($project['category_name']); ?></small>
                        <small>Client: <?php echo htmlspecialchars($project['client_name']); ?></small>
                    </div>
                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary mt-1" style="width: 100%;">View Project</a>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center">
                <a href="projects.php" class="btn btn-outline">View All Projects</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
// index.php
require_once 'config.php';
$db = new Database();
$conn = $db->getConnection();

// Get featured projects
$featured_projects = [];
$stmt = $conn->prepare("
    SELECT p.*, u.username as client_name, c.name as category_name 
    FROM projects p 
    JOIN users u ON p.client_id = u.id 
    JOIN categories c ON p.category_id = c.id 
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
    <title>FreelanceHub - Find Freelancers & Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header -->
    <header>
        <nav class="navbar container">
            <a href="index.php" class="logo">FreelanceHub</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="projects.php">Projects</a></li>
                <li><a href="freelancers.php">Freelancers</a></li>
                <li><a href="how-it-works.php">How It Works</a></li>
            </ul>
            <div class="auth-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                    <a href="logout.php" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Find the Perfect Freelance Services for Your Business</h1>
            <p>Connect with skilled freelancers from around the world. Get your projects done faster and better.</p>
            <div class="hero-buttons">
                <a href="post-project.php" class="btn btn-primary">Post a Project</a>
                <a href="freelancers.php" class="btn btn-outline">Find Work</a>
            </div>
        </div>
    </section>

    <!-- Featured Projects -->
    <section class="projects-section">
        <div class="container">
            <h2 class="section-title">Featured Projects</h2>
            <div class="projects-grid">
                <?php foreach ($featured_projects as $project): ?>
                <div class="project-card">
                    <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                    <p><?php echo substr(htmlspecialchars($project['description']), 0, 150); ?>...</p>
                    <div class="project-meta">
    <span class="salary">KES <?php echo number_format($project['salary']); ?></span>
    <span class="deadline">Due: <?php echo date('M d, Y', strtotime($project['deadline'])); ?></span>
</div>
                    <div class="project-category">
                        <small>Category: <?php echo htmlspecialchars($project['category_name']); ?></small>
                    </div>
                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary mt-1" style="width: 100%;">View Project</a>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center">
                <a href="projects.php" class="btn btn-outline">View All Projects</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" style="padding: 80px 0; background: #f8f9fa;">
        <div class="container">
            <h2 class="section-title">Why Choose FreelanceHub?</h2>
            <div class="features-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <div class="feature-card" style="text-align: center; padding: 2rem;">
                    <h3>🚀 Fast & Easy</h3>
                    <p>Post projects and get bids from freelancers within minutes.</p>
                </div>
                <div class="feature-card" style="text-align: center; padding: 2rem;">
                    <h3>💼 Quality Work</h3>
                    <p>Connect with verified freelancers with proven track records.</p>
                </div>
                <div class="feature-card" style="text-align: center; padding: 2rem;">
                    <h3>🔒 Secure Payments</h3>
                    <p>Safe and secure payment system with money-back guarantee.</p>
                </div>
                <div class="feature-card" style="text-align: center; padding: 2rem;">
                    <h3>🌍 Global Talent</h3>
                    <p>Access to freelancers from all around the world.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
<section class="categories-section" style="padding: 80px 0; background: #f8f9fa;">
    <div class="container">
        <h2 class="section-title">Browse by Category</h2>
        <div class="categories-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem;">
            <?php 
            $categories = $conn->query("SELECT * FROM categories LIMIT 6")->fetch_all(MYSQLI_ASSOC);
            foreach ($categories as $cat): 
            ?>
            <a href="projects.php?category=<?php echo $cat['id']; ?>" 
               style="text-decoration: none; color: inherit;">
                <div style="background: white; padding: 1.5rem; border-radius: 10px; text-align: center; transition: transform 0.3s;">
                    <div style="font-size: 2rem; margin-bottom: 1rem;">
                        <?php 
                        $icons = ['💻', '📱', '🎨', '✍️', '📈', '📊'];
                        echo $icons[array_rand($icons)]; 
                        ?>
                    </div>
                    <h4 style="margin: 0;"><?php echo htmlspecialchars($cat['name']); ?></h4>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="text-center" style="margin-top: 2rem;">
            <a href="categories.php" class="btn btn-outline">View All Categories</a>
        </div>
    </div>
</section>

    <script src="script.js"></script>
</body>
</html>
<header>
    <nav class="navbar container">
        <a href="index.php" class="logo">FreelanceHub</a>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            
            <!-- Projects Dropdown -->
            <li class="dropdown">
                <a href="projects.php" class="dropdown-toggle">Projects ▾</a>
                <div class="dropdown-menu">
                    <a href="projects.php">Browse Projects</a>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'client'): ?>
                        <a href="my-projects.php">My Projects</a>
                        <a href="post-project.php">Post Project</a>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'freelancer'): ?>
                        <a href="my-applications.php">My Applications</a>
                    <?php endif; ?>
                </div>
            </li>
            
            <!-- Work Dropdown -->
            <li class="dropdown">
                <a href="my-contracts.php" class="dropdown-toggle">Work ▾</a>
                <div class="dropdown-menu">
                    <a href="my-contracts.php">Contracts</a>
                    <a href="reviews.php">Reviews</a>
                    <a href="messages.php">Messages</a>
                    <a href="bookmark.php">Bookmarks</a>
                </div>
            </li>
            
            <!-- Find Talent -->
            <li class="dropdown">
                <a href="freelancers.php" class="dropdown-toggle">Find Talent ▾</a>
                <div class="dropdown-menu">
                    <a href="freelancers.php">Freelancers</a>
                    <a href="categories.php">Categories</a>
                </div>
            </li>
            
            <!-- Resources -->
            <li class="dropdown">
                <a href="how-it-works.php" class="dropdown-toggle">Resources ▾</a>
                <div class="dropdown-menu">
                    <a href="how-it-works.php">How It Works</a>
                    <a href="payment-methods.php">Payment Methods</a>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'freelancer'): ?>
                        <a href="email-preferences.php">Job Alerts</a>
                        
                    <?php endif; ?>
                </div>
            </li>
        </ul>
        
        <div class="auth-buttons">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profile.php" class="btn btn-outline">My Profile</a>
                <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline">Login</a>
                <a href="register.php" class="btn btn-primary">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<style>
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-toggle {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    min-width: 200px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
    border-radius: 5px;
    z-index: 1000;
    margin-top: 0.5rem;
}

.dropdown-menu a {
    display: block;
    padding: 0.75rem 1rem;
    color: #333;
    text-decoration: none;
    border-bottom: 1px solid #eee;
    white-space: nowrap;
}

.dropdown-menu a:hover {
    background: #f8f9fa;
}

.dropdown-menu a:last-child {
    border-bottom: none;
}

.dropdown:hover .dropdown-menu {
    display: block;
}

/* Keep the main nav items visible */
.nav-links > li > a {
    padding: 0.5rem 1rem;
}

/* Responsive design */
@media (max-width: 768px) {
    .nav-links {
        display: none;
    }
    
    .mobile-menu-btn {
        display: block;
    }
}
</style>
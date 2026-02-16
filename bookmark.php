<?php
require_once 'config.php';
requireLogin();
require_once 'bookmark_function.php';

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$bookmarks = getUserBookmarks($user_id);
$success = '';
$error = '';

// Handle bookmark removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_bookmark'])) {
    if (removeBookmark($user_id, $_POST['project_id'])) {
        $success = "Bookmark removed!";
        // Refresh bookmarks
        $bookmarks = getUserBookmarks($user_id);
    } else {
        $error = "Failed to remove bookmark.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookmarks - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>My Bookmarked Projects</h1>

        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 2rem;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 2rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="projects-grid">
            <?php if (empty($bookmarks)): ?>
                <div class="text-center" style="padding: 3rem; background: white; border-radius: 10px;">
                    <h3>No bookmarks yet</h3>
                    <p>Bookmark projects you're interested in to save them for later!</p>
                    <a href="projects.php" class="btn btn-primary">Browse Projects</a>
                </div>
            <?php else: ?>
                <?php foreach ($bookmarks as $bookmark): ?>
                <div class="project-card">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <h3 style="margin: 0; flex: 1;"><?php echo htmlspecialchars($bookmark['title']); ?></h3>
                        <span class="salary" style="font-size: 1.2rem; font-weight: bold;">
                            KES <?php echo number_format($bookmark['salary']); ?>
                        </span>
                    </div>
                    
                    <p style="margin-bottom: 1rem;"><?php echo substr(htmlspecialchars($bookmark['description']), 0, 200); ?>...</p>
                    
                    <div class="project-meta">
                        <div>
                            <strong>Category:</strong> <?php echo htmlspecialchars($bookmark['category_name']); ?>
                        </div>
                        <div>
                            <strong>Client:</strong> <?php echo htmlspecialchars($bookmark['client_name']); ?>
                        </div>
                        <div>
                            <strong>Due:</strong> <?php echo date('M d, Y', strtotime($bookmark['deadline'])); ?>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <a href="project-details.php?id=<?php echo $bookmark['project_id']; ?>" class="btn btn-primary" style="flex: 1;">View Project</a>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="remove_bookmark" value="1">
                            <input type="hidden" name="project_id" value="<?php echo $bookmark['project_id']; ?>">
                            <button type="submit" class="btn btn-outline" title="Remove bookmark">★</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
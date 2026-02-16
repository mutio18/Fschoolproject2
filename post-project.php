<?php
require_once 'config.php';
requireClient();
if ($_SESSION['user_type'] !== 'client') {
    header("Location: dashboard.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get categories
$categories = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];
    $salary = $_POST['salary'];
    $deadline = $_POST['deadline'];
    $client_id = $_SESSION['user_id'];

    if (empty($title) || empty($description) || empty($salary) || empty($deadline)) {
        $error = 'All fields are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO projects (client_id, title, description, category_id, salary, deadline) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issids", $client_id, $title, $description, $category_id, $salary, $deadline);
        
        if ($stmt->execute()) {
            $success = 'Project posted successfully!';
            // Clear form
            $_POST = array();
        } else {
            $error = 'Failed to post project. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Project - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container" style="margin-top: 100px;">
        <h2 class="text-center">Post a New Project</h2>
        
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
                <label for="title">Project Title</label>
                <input type="text" id="title" name="title" required value="<?php echo $_POST['title'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Project Description</label>
                <textarea id="description" name="description" required><?php echo $_POST['description'] ?? ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="salary">Salary (KES)/month</label>
                <input type="number" id="salary" name="salary" min="1" required value="<?php echo $_POST['salary'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="deadline">Deadline</label>
                <input type="date" id="deadline" name="deadline" min="<?php echo date('Y-m-d'); ?>" required value="<?php echo $_POST['deadline'] ?? ''; ?>">
            </div>

            <div class="form-group">
            <label for="qualifications">Required Qualifications</label>
            <textarea id="qualifications" name="qualifications" placeholder="List the required skills, experience, or qualifications..."><?php echo $_POST['qualifications'] ?? ''; ?></textarea>
            <small>Be specific about what you're looking for (e.g., "3+ years PHP experience", "Portfolio required", "SEO certification preferred")</small>
            </div>

            <div class="form-group">
    <label for="work_type">Work Type</label>
    <select id="work_type" name="work_type" required>
        <option value="remote" <?php echo ($_POST['work_type'] ?? '') == 'remote' ? 'selected' : ''; ?>>🖥️ Remote</option>
        <option value="onsite" <?php echo ($_POST['work_type'] ?? '') == 'onsite' ? 'selected' : ''; ?>>🏢 On-site</option>
        <option value="hybrid" <?php echo ($_POST['work_type'] ?? '') == 'hybrid' ? 'selected' : ''; ?>>🔀 Hybrid</option>
    </select>
</div>

<div class="form-group" id="location-field" style="display: none;">
    <label for="location">Location</label>
    <input type="text" id="location" name="location" 
           placeholder="e.g., Nairobi, Kenya"
           value="<?php echo $_POST['location'] ?? ''; ?>">
</div>

            <div class="form-group">
    <label for="project_duration">Project Duration (months)</label>
    <input type="number" id="project_duration" name="project_duration" min="1" max="24" required 
           value="<?php echo $_POST['project_duration'] ?? '1'; ?>">
    <small>How many months should this project take to complete?</small>
</div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Post Project</button>
        </form>
    </div>
</body>
</html>
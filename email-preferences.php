<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user preferences
$user_stmt = $conn->prepare("SELECT email_notifications, job_alerts FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_prefs = $user_stmt->get_result()->fetch_assoc();

// Get current subscriptions
$subscriptions = [];
$sub_stmt = $conn->prepare("
    SELECT js.*, c.name as category_name 
    FROM job_alert_subscriptions js 
    JOIN categories c ON js.category_id = c.id 
    WHERE js.user_id = ? AND js.is_active = TRUE
");
$sub_stmt->bind_param("i", $user_id);
$sub_stmt->execute();
$sub_result = $sub_stmt->get_result();
while ($row = $sub_result->fetch_assoc()) {
    $subscriptions[] = $row;
}

// Get all categories
$categories = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_preferences'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $job_alerts = isset($_POST['job_alerts']) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE users SET email_notifications = ?, job_alerts = ? WHERE id = ?");
        $stmt->bind_param("iii", $email_notifications, $job_alerts, $user_id);
        
        if ($stmt->execute()) {
            $success = "Email preferences updated successfully!";
            $user_prefs['email_notifications'] = $email_notifications;
            $user_prefs['job_alerts'] = $job_alerts;
        } else {
            $error = "Failed to update preferences.";
        }
    }
    
    if (isset($_POST['add_subscription'])) {
        $category_id = $_POST['category_id'];
        $keywords = trim($_POST['keywords']);
        $min_salary = $_POST['min_salary'] ?: NULL;
        $max_salary = $_POST['max_salary'] ?: NULL;
        $frequency = $_POST['frequency'];
        
        // Check if subscription already exists
        $check_stmt = $conn->prepare("SELECT id FROM job_alert_subscriptions WHERE user_id = ? AND category_id = ?");
        $check_stmt->bind_param("ii", $user_id, $category_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            // Update existing subscription
            $stmt = $conn->prepare("UPDATE job_alert_subscriptions SET keywords = ?, min_salary = ?, max_salary = ?, frequency = ? WHERE user_id = ? AND category_id = ?");
            $stmt->bind_param("sddssi", $keywords, $min_salary, $max_salary, $frequency, $user_id, $category_id);
        } else {
            // Create new subscription
            $stmt = $conn->prepare("INSERT INTO job_alert_subscriptions (user_id, category_id, keywords, min_salary, max_salary, frequency) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisddd", $user_id, $category_id, $keywords, $min_salary, $max_salary, $frequency);
        }
        
        if ($stmt->execute()) {
            $success = "Job alert subscription updated!";
            // Refresh subscriptions
            $sub_stmt->execute();
            $sub_result = $sub_stmt->get_result();
            $subscriptions = [];
            while ($row = $sub_result->fetch_assoc()) {
                $subscriptions[] = $row;
            }
        } else {
            $error = "Failed to update subscription.";
        }
    }
    
    if (isset($_POST['delete_subscription'])) {
        $subscription_id = $_POST['subscription_id'];
        
        $stmt = $conn->prepare("UPDATE job_alert_subscriptions SET is_active = FALSE WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $subscription_id, $user_id);
        
        if ($stmt->execute()) {
            $success = "Subscription removed!";
            // Refresh subscriptions
            $sub_stmt->execute();
            $sub_result = $sub_stmt->get_result();
            $subscriptions = [];
            while ($row = $sub_result->fetch_assoc()) {
                $subscriptions[] = $row;
            }
        } else {
            $error = "Failed to remove subscription.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Preferences - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .preferences-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .preference-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .subscription-item {
            border: 1px solid #e9ecef;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        .subscription-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        .filter-badge {
            background: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
<?php include 'header.php'; ?>

<div class="container" style="padding-top: 100px;">
    <h1>Email Preferences & Job Alerts</h1>
    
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

    <div class="preferences-grid">
        <!-- Email Preferences -->
        <div class="preference-section">
            <h2>📧 Email Preferences</h2>
            <form method="POST">
                <input type="hidden" name="update_preferences" value="1">
                
                <div style="margin-bottom: 2rem;">
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <input type="checkbox" id="email_notifications" name="email_notifications" value="1"
                               <?php echo $user_prefs['email_notifications'] ? 'checked' : ''; ?>>
                        <label for="email_notifications" style="margin: 0; font-weight: bold;">Enable Email Notifications</label>
                    </div>
                    <p style="color: #666; font-size: 0.9rem; margin: 0;">
                        Receive notifications about your projects, messages, and bids via email.
                    </p>
                </div>
                
                <div>
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <input type="checkbox" id="job_alerts" name="job_alerts" value="1"
                               <?php echo $user_prefs['job_alerts'] ? 'checked' : ''; ?>>
                        <label for="job_alerts" style="margin: 0; font-weight: bold;">Enable Job Alerts</label>
                    </div>
                    <p style="color: #666; font-size: 0.9rem; margin: 0;">
                        Receive email alerts when new jobs matching your criteria are posted.
                    </p>
                </div>
                
                <button type="submit" class="btn btn-primary" style="margin-top: 2rem;">Save Preferences</button>
            </form>
        </div>

        <!-- Job Alert Subscriptions -->
        <div class="preference-section">
            <h2>🔔 Job Alerts</h2>

            <!-- Add New Subscription -->
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3>Add New Job Alert</h3>
                <form method="POST">
                    <input type="hidden" name="add_subscription" value="1">

                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="keywords">Keywords (optional)</label>
                        <input type="text" id="keywords" name="keywords" placeholder="e.g., PHP, React, WordPress">
                        <small>Separate multiple keywords with commas</small>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="min_salary">Min Salary (optional)</label>
                            <input type="number" id="min_salary" name="min_salary" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label for="max_salary">Max Salary (optional)</label>
                            <input type="number" id="max_salary" name="max_salary" placeholder="No limit">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="frequency">Alert Frequency</label>
                        <select id="frequency" name="frequency" required>
                            <option value="instant">Instant (as soon as posted)</option>
                            <option value="daily">Daily Digest</option>
                            <option value="weekly">Weekly Digest</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Create Job Alert</button>
                </form>
            </div>

            <!-- Current Subscriptions -->
            <h3>Your Active Job Alerts</h3>
            <?php if (empty($subscriptions)): ?>
                <p style="text-align: center; color: #666; padding: 2rem;">
                    No active job alerts. Create one to get notified about new projects!
                </p>
            <?php else: ?>
                <?php foreach ($subscriptions as $sub): ?>
                    <div class="subscription-item">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <div>
                                <h4 style="margin: 0 0 0.5rem 0;">
                                    <?php echo htmlspecialchars($sub['category_name']); ?>
                                </h4>
                                <div style="color: #666;">
                                    Frequency: <strong><?php echo ucfirst($sub['frequency']); ?></strong>
                                </div>
                            </div>
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="delete_subscription" value="1">
                                <input type="hidden" name="subscription_id" value="<?php echo $sub['id']; ?>">
                                <button type="submit" class="btn btn-outline btn-sm"
                                        onclick="return confirm('Are you sure you want to remove this job alert?')">
                                    Remove
                                </button>
                            </form>
                        </div>

                        <div style="margin-top: 1rem;">
                            <?php if (!empty($sub['keywords'])): ?>
                                <span class="filter-badge">
                                    Keywords: <?php echo htmlspecialchars($sub['keywords']); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($sub['min_salary']): ?>
                                <span class="filter-badge">
                                    Min: KES <?php echo number_format($sub['min_salary']); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($sub['max_salary']): ?>
                                <span class="filter-badge">
                                    Max: KES <?php echo number_format($sub['max_salary']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>


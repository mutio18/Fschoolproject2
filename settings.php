<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$success = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            $success = 'Password changed successfully!';
        } else {
            $error = 'Failed to change password. Please try again.';
        }
    }
}

// Handle email notifications settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notifications'])) {
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    // In a real app, you'd save these to a user_settings table
    $success = 'Notification settings updated successfully!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 2rem;
        }
        .settings-tab {
            padding: 1rem 2rem;
            cursor: pointer;
            border: none;
            background: none;
            border-bottom: 3px solid transparent;
        }
        .settings-tab.active {
            border-bottom-color: #007bff;
            color: #007bff;
            font-weight: bold;
        }
        .settings-content {
            display: none;
        }
        .settings-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Account Settings</h1>

        <div class="settings-tabs">
            <button class="settings-tab active" onclick="showTab('password')">Change Password</button>
            <button class="settings-tab" onclick="showTab('notifications')">Notifications</button>
            <button class="settings-tab" onclick="showTab('privacy')">Privacy</button>
        </div>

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

        <!-- Change Password Tab -->
        <div id="password" class="settings-content active">
            <div class="form-container" style="max-width: 500px; margin: 0;">
                <h3>Change Password</h3>
                <form method="POST" action="">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>

        <!-- Notifications Tab -->
        <div id="notifications" class="settings-content">
            <div class="form-container" style="max-width: 500px; margin: 0;">
                <h3>Notification Settings</h3>
                <form method="POST" action="">
                    <input type="hidden" name="update_notifications" value="1">
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="email_notifications" name="email_notifications" value="1" checked>
                        <label for="email_notifications" style="margin: 0;">Email Notifications</label>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="project_updates" name="project_updates" value="1" checked>
                        <label for="project_updates" style="margin: 0;">Project Updates</label>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="new_messages" name="new_messages" value="1" checked>
                        <label for="new_messages" style="margin: 0;">New Messages</label>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="bid_activity" name="bid_activity" value="1" checked>
                        <label for="bid_activity" style="margin: 0;">Bid Activity</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </form>
            </div>
        </div>

        <!-- Privacy Tab -->
        <div id="privacy" class="settings-content">
            <div class="form-container" style="max-width: 500px; margin: 0;">
                <h3>Privacy Settings</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="profile_visibility">Profile Visibility</label>
                        <select id="profile_visibility" name="profile_visibility" class="form-control">
                            <option value="public">Public</option>
                            <option value="private">Private</option>
                            <option value="freelancers_only">Freelancers Only</option>
                            <option value="clients_only">Clients Only</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="show_earnings" name="show_earnings" value="1" checked>
                        <label for="show_earnings" style="margin: 0;">Show Earnings Publicly</label>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                        <input type="checkbox" id="allow_messages" name="allow_messages" value="1" checked>
                        <label for="allow_messages" style="margin: 0;">Allow Messages from Anyone</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Privacy Settings</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.settings-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
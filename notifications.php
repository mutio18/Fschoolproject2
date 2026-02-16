<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Mark notification as read if requested
if (isset($_GET['mark_read'])) {
    $notification_id = $_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    header("Location: notifications.php");
    exit();
}

// Get notifications
$notifications = [];
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications_result = $stmt->get_result();
while ($row = $notifications_result->fetch_assoc()) {
    $notifications[] = $row;
}

// Get unread count
$unread_count = 0;
foreach ($notifications as $notification) {
    if (!$notification['is_read']) {
        $unread_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .notification-item {
            background: white;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 5px;
            border-left: 4px solid #007bff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .notification-item.unread {
            background: #f8f9fa;
            border-left-color: #28a745;
            font-weight: 500;
        }
        .notification-item.read {
            opacity: 0.7;
        }
        .notification-time {
            font-size: 0.8rem;
            color: #666;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 2rem;">
            <h1>Notifications</h1>
            <div>
                <?php if ($unread_count > 0): ?>
                    <a href="notifications.php?mark_all_read=1" class="btn btn-outline">Mark All as Read</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <div style="background: white; padding: 3rem; text-align: center; border-radius: 10px;">
                <h3>No notifications yet</h3>
                <p>You'll see notifications about your projects, bids, and messages here.</p>
            </div>
        <?php else: ?>
            <div class="notifications-list">
                <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                    <div style="display: flex; justify-content: between; align-items: start;">
                        <div style="flex: 1;">
                            <p style="margin: 0;"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <div class="notification-time">
                                <?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?>
                            </div>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                            <a href="notifications.php?mark_read=<?php echo $notification['id']; ?>" 
                               style="margin-left: 1rem; color: #666; text-decoration: none;" 
                               title="Mark as read">✓</a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($notification['action_url'])): ?>
                        <div style="margin-top: 0.5rem;">
                            <a href="<?php echo $notification['action_url']; ?>" class="btn btn-sm btn-outline">View</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get conversations
$conversations = [];
$stmt = $conn->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id
            ELSE m.sender_id
        END as other_user_id,
        u.username as other_username,
        u.user_type as other_user_type,
        MAX(m.created_at) as last_message_time,
        (SELECT content FROM messages 
         WHERE (sender_id = ? AND receiver_id = other_user_id) 
            OR (sender_id = other_user_id AND receiver_id = ?)
         ORDER BY created_at DESC LIMIT 1) as last_message
    FROM messages m
    JOIN users u ON u.id = CASE 
        WHEN m.sender_id = ? THEN m.receiver_id
        ELSE m.sender_id
    END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY other_user_id, u.username, u.user_type
    ORDER BY last_message_time DESC
");
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$conversations_result = $stmt->get_result();
while ($row = $conversations_result->fetch_assoc()) {
    $conversations[] = $row;
}

// Get messages for selected conversation
$selected_user_id = $_GET['user_id'] ?? null;
$messages = [];
if ($selected_user_id) {
    $stmt = $conn->prepare("
        SELECT m.*, u.username as sender_username
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("iiii", $user_id, $selected_user_id, $selected_user_id, $user_id);
    $stmt->execute();
    $messages_result = $stmt->get_result();
    while ($row = $messages_result->fetch_assoc()) {
        $messages[] = $row;
    }
}

// Handle sending new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $content = trim($_POST['content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $receiver_id, $content);
        
        if ($stmt->execute()) {
            header("Location: messages.php?user_id=" . $receiver_id);
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .messages-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 0;
            height: 80vh;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .conversations-list {
            border-right: 1px solid #eee;
            overflow-y: auto;
        }
        .conversation-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s;
        }
        .conversation-item:hover, .conversation-item.active {
            background: #f8f9fa;
        }
        .messages-area {
            display: flex;
            flex-direction: column;
        }
        .messages-list {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: #f8f9fa;
        }
        .message {
            margin-bottom: 1rem;
            max-width: 70%;
        }
        .message.sent {
            margin-left: auto;
            background: #007bff;
            color: white;
            border-radius: 15px 15px 0 15px;
        }
        .message.received {
            background: white;
            border-radius: 15px 15px 15px 0;
        }
        .message-content {
            padding: 0.75rem 1rem;
        }
        .message-form {
            padding: 1rem;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <h1>Messages</h1>

        <div class="messages-container">
            <!-- Conversations List -->
            <div class="conversations-list">
                <h3 style="padding: 1rem; margin: 0; border-bottom: 1px solid #eee;">Conversations</h3>
                <?php if (empty($conversations)): ?>
                    <div style="padding: 2rem; text-align: center; color: #666;">
                        No conversations yet
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                    <div class="conversation-item <?php echo $selected_user_id == $conv['other_user_id'] ? 'active' : ''; ?>" 
                         onclick="window.location='messages.php?user_id=<?php echo $conv['other_user_id']; ?>'">
                        <div style="font-weight: bold;"><?php echo htmlspecialchars($conv['other_username']); ?></div>
                        <div style="font-size: 0.8rem; color: #666;"><?php echo ucfirst($conv['other_user_type']); ?></div>
                        <div style="font-size: 0.8rem; color: #999; margin-top: 0.5rem;">
                            <?php echo substr($conv['last_message'], 0, 50); ?>...
                        </div>
                        <div style="font-size: 0.7rem; color: #999;">
                            <?php echo date('M d', strtotime($conv['last_message_time'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Messages Area -->
            <div class="messages-area">
                <?php if ($selected_user_id): ?>
                    <?php 
                    $other_user = null;
                    foreach ($conversations as $conv) {
                        if ($conv['other_user_id'] == $selected_user_id) {
                            $other_user = $conv;
                            break;
                        }
                    }
                    ?>
                    
                    <div style="padding: 1rem; border-bottom: 1px solid #eee; background: white;">
                        <h3 style="margin: 0;"><?php echo htmlspecialchars($other_user['other_username']); ?></h3>
                        <small style="color: #666;"><?php echo ucfirst($other_user['other_user_type']); ?></small>
                    </div>

                    <div class="messages-list">
                        <?php if (empty($messages)): ?>
                            <div style="text-align: center; color: #666; margin-top: 2rem;">
                                No messages yet. Start the conversation!
                            </div>
                        <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                <div class="message-content">
                                    <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                                    <div style="font-size: 0.7rem; margin-top: 0.5rem; opacity: 0.7;">
                                        <?php echo date('M d, H:i', strtotime($message['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <form method="POST" class="message-form">
                        <input type="hidden" name="receiver_id" value="<?php echo $selected_user_id; ?>">
                        <div style="display: flex; gap: 0.5rem;">
                            <textarea name="content" placeholder="Type your message..." 
                                      style="flex: 1; padding: 0.75rem; border: 1px solid #ddd; border-radius: 20px; resize: none; height: 50px;"></textarea>
                            <button type="submit" name="send_message" class="btn btn-primary" style="align-self: end; border-radius: 20px;">Send</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">
                        Select a conversation to start messaging
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
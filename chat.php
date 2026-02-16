<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$other_user_id = $_GET['user_id'] ?? 0;

// Verify the other user exists and get their info
$stmt = $conn->prepare("SELECT username, user_type FROM users WHERE id = ?");
$stmt->bind_param("i", $other_user_id);
$stmt->execute();
$other_user = $stmt->get_result()->fetch_assoc();

if (!$other_user) {
    die("User not found.");
}

// Handle sending messages via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_send_message'])) {
    $content = trim($_POST['content']);
    
    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $other_user_id, $content);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to send message']);
        }
    }
    exit;
}

// Get messages for this conversation
$messages = [];
$stmt = $conn->prepare("
    SELECT m.*, u.username as sender_username
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? AND m.receiver_id = ?) 
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->bind_param("iiii", $user_id, $other_user_id, $other_user_id, $user_id);
$stmt->execute();
$messages_result = $stmt->get_result();
while ($row = $messages_result->fetch_assoc()) {
    $messages[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($other_user['username']); ?> - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .chat-container {
            max-width: 800px;
            margin: 100px auto 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            height: 80vh;
            display: flex;
            flex-direction: column;
        }
        .chat-header {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            background: #f8f9fa;
        }
        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 15px;
            position: relative;
        }
        .message.sent {
            align-self: flex-end;
            background: #007bff;
            color: white;
            border-bottom-right-radius: 5px;
        }
        .message.received {
            align-self: flex-start;
            background: #f1f3f4;
            color: #333;
            border-bottom-left-radius: 5px;
        }
        .message-time {
            font-size: 0.7rem;
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        .chat-input {
            padding: 1rem;
            border-top: 1px solid #eee;
            background: #f8f9fa;
        }
        .message-form {
            display: flex;
            gap: 0.5rem;
        }
        .message-input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 25px;
            resize: none;
            height: 50px;
            font-family: inherit;
        }
        .send-btn {
            padding: 0.75rem 1.5rem;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .send-btn:hover {
            background: #0056b3;
        }
        .send-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="chat-container">
        <div class="chat-header">
            <h2 style="margin: 0;">
                💬 Chat with <?php echo htmlspecialchars($other_user['username']); ?>
                <small style="color: #666; font-weight: normal;">
                    (<?php echo ucfirst($other_user['user_type']); ?>)
                </small>
            </h2>
            <a href="messages.php" style="color: #007bff; text-decoration: none; font-size: 0.9rem;">
                ← Back to messages
            </a>
        </div>

        <div class="chat-messages" id="chatMessages">
            <?php foreach ($messages as $message): ?>
            <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                <div class="message-content">
                    <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                </div>
                <div class="message-time">
                    <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                    <?php if ($message['sender_id'] == $user_id && $message['is_read']): ?>
                        ✓ Read
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="chat-input">
            <form class="message-form" id="messageForm">
                <input type="hidden" name="other_user_id" value="<?php echo $other_user_id; ?>">
                <textarea 
                    class="message-input" 
                    name="content" 
                    placeholder="Type your message..." 
                    required
                    id="messageInput"
                ></textarea>
                <button type="submit" class="send-btn" id="sendBtn">Send</button>
            </form>
        </div>
    </div>

    <script>
        // Auto-scroll to bottom
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Real-time messaging
        document.getElementById('messageForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const content = formData.get('content').trim();
            const sendBtn = document.getElementById('sendBtn');
            const messageInput = document.getElementById('messageInput');
            
            if (!content) return;
            
            // Disable form while sending
            sendBtn.disabled = true;
            sendBtn.textContent = 'Sending...';
            
            try {
                const response = await fetch('chat.php?user_id=<?php echo $other_user_id; ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'ajax_send_message=1&content=' + encodeURIComponent(content)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Add message to chat immediately
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'message sent';
                    messageDiv.innerHTML = `
                        <div class="message-content">${content.replace(/\n/g, '<br>')}</div>
                        <div class="message-time">Just now • Sending...</div>
                    `;
                    
                    chatMessages.appendChild(messageDiv);
                    messageInput.value = '';
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                    
                    // Update message status after a delay
                    setTimeout(() => {
                        messageDiv.querySelector('.message-time').textContent = 
                            new Date().toLocaleString('en-US', { 
                                month: 'short', 
                                day: 'numeric', 
                                hour: 'numeric', 
                                minute: 'numeric',
                                hour12: true 
                            }) + ' • Sent';
                    }, 1000);
                    
                } else {
                    alert('Failed to send message: ' + result.error);
                }
            } catch (error) {
                console.error('Error sending message:', error);
                alert('Failed to send message. Please try again.');
            } finally {
                sendBtn.disabled = false;
                sendBtn.textContent = 'Send';
            }
        });

        // Auto-focus message input
        document.getElementById('messageInput').focus();

        // Periodic message check (simple polling)
        setInterval(async () => {
            try {
                const response = await fetch(`get_messages.php?user_id=<?php echo $other_user_id; ?>&last_check=${Date.now()}`);
                const newMessages = await response.json();
                
                if (newMessages.length > 0) {
                    newMessages.forEach(message => {
                        const messageDiv = document.createElement('div');
                        messageDiv.className = 'message received';
                        messageDiv.innerHTML = `
                            <div class="message-content">${message.content.replace(/\n/g, '<br>')}</div>
                            <div class="message-time">${new Date(message.created_at).toLocaleString('en-US', { 
                                month: 'short', 
                                day: 'numeric', 
                                hour: 'numeric', 
                                minute: 'numeric',
                                hour12: true 
                            })}</div>
                        `;
                        
                        chatMessages.appendChild(messageDiv);
                    });
                    
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
            } catch (error) {
                console.error('Error fetching new messages:', error);
            }
        }, 3000); // Check every 3 seconds
    </script>
</body>
</html>
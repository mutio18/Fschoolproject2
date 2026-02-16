<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$contract_id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Get contract details
if ($_SESSION['user_type'] === 'client') {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, p.description as project_description, 
               u.username as freelancer_name, u.email as freelancer_email, u.profile_picture as freelancer_picture,
               u.skills as freelancer_skills, u.bio as freelancer_bio
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.freelancer_id = u.id
        WHERE c.id = ? AND c.client_id = ?
    ");
} else {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, p.description as project_description,
               u.username as client_name, u.email as client_email, u.profile_picture as client_picture
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.client_id = u.id
        WHERE c.id = ? AND c.freelancer_id = ?
    ");
}

$stmt->bind_param("ii", $contract_id, $user_id);
$stmt->execute();
$contract = $stmt->get_result()->fetch_assoc();

if (!$contract) {
    die("Contract not found or you don't have permission to view it.");
}

// Handle contract status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_completed'])) {
        $stmt = $conn->prepare("UPDATE contracts SET status = 'completed', end_date = CURDATE() WHERE id = ?");
        $stmt->bind_param("i", $contract_id);
        
        if ($stmt->execute()) {
            $success = "Contract marked as completed!";
            // Refresh contract data
            $stmt->bind_param("ii", $contract_id, $user_id);
            $stmt->execute();
            $contract = $stmt->get_result()->fetch_assoc();
            
            // Create notification
            $other_user_id = ($_SESSION['user_type'] === 'client') ? $contract['freelancer_id'] : $contract['client_id'];
            $message = "Contract '{$contract['project_title']}' has been marked as completed!";
            $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, action_url) VALUES (?, ?, ?)");
            $action_url = "contract-details.php?id=" . $contract_id;
            $notif_stmt->bind_param("iss", $other_user_id, $message, $action_url);
            $notif_stmt->execute();
        } else {
            $error = "Failed to update contract status.";
        }
    }
    
    if (isset($_POST['send_message'])) {
        $message_content = trim($_POST['message_content']);
        if (!empty($message_content)) {
            $receiver_id = ($_SESSION['user_type'] === 'client') ? $contract['freelancer_id'] : $contract['client_id'];
            
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $user_id, $receiver_id, $message_content);
            
            if ($stmt->execute()) {
                $success = "Message sent successfully!";
            } else {
                $error = "Failed to send message.";
            }
        }
    }
}

// Get contract messages
$messages = [];
$other_user_id = ($_SESSION['user_type'] === 'client') ? $contract['freelancer_id'] : $contract['client_id'];
$stmt = $conn->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
    LIMIT 50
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
    <title>Contract Details - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .contract-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 1.5rem 0;
        }
        .detail-card {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        .message-area {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .message {
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 8px;
            max-width: 80%;
        }
        .message.sent {
            background: #007bff;
            color: white;
            margin-left: auto;
        }
        .message.received {
            background: #f1f3f4;
            color: #333;
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-completed { background: #e2e3e5; color: #383d41; }
        .status-terminated { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <!-- Contract Header -->
        <div class="contract-header">
            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 1rem;">
                <div>
                    <h1 style="margin: 0 0 0.5rem 0;"><?php echo htmlspecialchars($contract['project_title']); ?></h1>
                    <p style="color: #666; margin: 0;">
                        Contract with: 
                        <?php if ($_SESSION['user_type'] === 'client'): ?>
                            <?php echo htmlspecialchars($contract['freelancer_name']); ?>
                        <?php else: ?>
                            <?php echo htmlspecialchars($contract['client_name']); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div style="text-align: right;">
                    <span class="status-badge status-<?php echo $contract['status']; ?>">
                        <?php echo ucfirst($contract['status']); ?>
                    </span>
                    <div style="font-size: 2rem; font-weight: bold; color: #007bff; margin-top: 0.5rem;">
                     KES <?php echo number_format($contract['salary']); ?>
                  </div>
                </div>
            </div>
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

        <!-- Contract Details -->
        <div class="details-grid">
            <div class="detail-card">
                <strong>Start Date</strong>
                <div><?php echo date('F j, Y', strtotime($contract['start_date'])); ?></div>
            </div>
            
            <div class="detail-card">
                <strong>End Date</strong>
                <div><?php echo date('F j, Y', strtotime($contract['end_date'])); ?></div>
            </div>
            
            <div class="detail-card">
    <strong>Agreed Salary</strong>
    <div style="font-size: 1.2rem; font-weight: bold; color: #007bff;">
        KES <?php echo number_format($contract['salary']); ?>
    </div>
</div>
            
            <div class="detail-card">
                <strong>Contract Duration</strong>
                <div>
                    <?php 
                    $start = new DateTime($contract['start_date']);
                    $end = new DateTime($contract['end_date']);
                    $interval = $start->diff($end);
                    echo $interval->format('%a days');
                    ?>
                </div>
            </div>
        </div>

        <!-- Project Description -->
        <div style="background: white; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
            <h3>Project Description</h3>
            <p><?php echo nl2br(htmlspecialchars($contract['project_description'])); ?></p>
        </div>

        <!-- Freelancer Info (for clients) -->
        <?php if ($_SESSION['user_type'] === 'client' && isset($contract['freelancer_bio'])): ?>
        <div style="background: white; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
            <h3>Freelancer Information</h3>
            <div style="display: flex; gap: 1rem; align-items: start;">
                <img src="<?php echo $contract['freelancer_picture'] ?: 'https://via.placeholder.com/80'; ?>" 
                     style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 0.5rem 0;"><?php echo htmlspecialchars($contract['freelancer_name']); ?></h4>
                    <?php if ($contract['freelancer_bio']): ?>
                        <p style="margin: 0 0 1rem 0;"><?php echo nl2br(htmlspecialchars($contract['freelancer_bio'])); ?></p>
                    <?php endif; ?>
                    <?php if ($contract['freelancer_skills']): ?>
                        <div>
                            <strong>Skills:</strong>
                            <div style="margin-top: 0.5rem;">
                                <?php 
                                $skills = explode(',', $contract['freelancer_skills']);
                                foreach ($skills as $skill): 
                                    $skill = trim($skill);
                                    if (!empty($skill)):
                                ?>
                                    <span style="background: #e9ecef; padding: 0.25rem 0.5rem; border-radius: 15px; font-size: 0.8rem; margin-right: 0.5rem;">
                                        <?php echo htmlspecialchars($skill); ?>
                                    </span>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Contract Actions -->
        <div style="background: white; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
            <h3>Contract Actions</h3>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="chat.php?user_id=<?php echo $other_user_id; ?>" class="btn btn-primary">Send Message</a>
                <a href="workroom.php?contract=<?php echo $contract_id; ?>" class="btn btn-outline">Workroom</a>
                
                <?php if ($contract['status'] === 'active'): ?>
                    <form method="POST" style="margin: 0;">
                        <button type="submit" name="mark_completed" class="btn btn-outline" 
                                onclick="return confirm('Are you sure you want to mark this contract as completed?')">
                            Mark as Completed
                        </button>
                    </form>
                <?php endif; ?>
                
                <?php if ($contract['status'] === 'completed' && !isset($_GET['reviewed'])): ?>
                    <a href="leave-review.php?contract_id=<?php echo $contract['id']; ?>" class="btn btn-outline">Leave Review</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Messages -->
        <div class="message-area">
            <h3>Recent Messages</h3>
            <?php if (empty($messages)): ?>
                <p style="color: #666; text-align: center; padding: 2rem;">No messages yet. Start the conversation!</p>
            <?php else: ?>
                <div style="max-height: 400px; overflow-y: auto; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                    <?php foreach ($messages as $message): ?>
                    <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                        <div style="font-weight: bold; margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($message['sender_name']); ?>
                        </div>
                        <div><?php echo nl2br(htmlspecialchars($message['content'])); ?></div>
                        <div style="font-size: 0.8rem; opacity: 0.7; margin-top: 0.5rem;">
                            <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Quick Message Form -->
            <form method="POST" style="margin-top: 1.5rem;">
                <div class="form-group">
                    <label for="message_content">Quick Message</label>
                    <textarea id="message_content" name="message_content" rows="3" placeholder="Type your message here..." required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
            </form>
        </div>
    </div>
</body>
</html>
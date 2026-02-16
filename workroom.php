<?php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$contract_id = $_GET['contract'] ?? 0;
$success = '';
$error = '';

// Get contract details and verify access
if ($_SESSION['user_type'] === 'client') {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, p.description as project_description,
               u.username as freelancer_name, u.profile_picture as freelancer_picture
        FROM contracts c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.freelancer_id = u.id
        WHERE c.id = ? AND c.client_id = ?
    ");
} else {
    $stmt = $conn->prepare("
        SELECT c.*, p.title as project_title, p.description as project_description,
               u.username as client_name, u.profile_picture as client_picture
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
    die("Contract not found or you don't have permission to access this workroom.");
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['project_file'])) {
    $file = $_FILES['project_file'];
    $description = trim($_POST['file_description']);
    
    if ($file['error'] === 0) {
        $allowed_types = [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf', 
            'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'application/zip',
            'application/x-zip-compressed'
        ];
        
        $file_type = $file['type'];
        $file_size = $file['size'];
        
        if (in_array($file_type, $allowed_types)) {
            if ($file_size <= 10 * 1024 * 1024) { // 10MB limit
                $upload_dir = 'uploads/workroom/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'contract_' . $contract_id . '_' . time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    $stmt = $conn->prepare("INSERT INTO workroom_files (contract_id, user_id, filename, original_name, file_path, description, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("iissssi", $contract_id, $user_id, $filename, $file['name'], $file_path, $description, $file_size);
                    
                    if ($stmt->execute()) {
                        $success = "File uploaded successfully!";
                        
                        // Create notification for the other party
                        $other_user_id = ($_SESSION['user_type'] === 'client') ? $contract['freelancer_id'] : $contract['client_id'];
                        $message = "New file uploaded to workroom for '{$contract['project_title']}'";
                        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, action_url) VALUES (?, ?, ?)");
                        $action_url = "workroom.php?contract=" . $contract_id;
                        $notif_stmt->bind_param("iss", $other_user_id, $message, $action_url);
                        $notif_stmt->execute();
                    } else {
                        $error = "Failed to save file information.";
                    }
                } else {
                    $error = "Failed to upload file.";
                }
            } else {
                $error = "File size too large. Maximum size is 10MB.";
            }
        } else {
            $error = "File type not allowed. Allowed types: images, PDF, Word documents, text files, ZIP archives.";
        }
    } else {
        $error = "File upload error: " . $file['error'];
    }
}

// Handle file deletion
if (isset($_GET['delete_file'])) {
    $file_id = $_GET['delete_file'];
    
    // Verify file ownership
    $stmt = $conn->prepare("SELECT file_path FROM workroom_files WHERE id = ? AND (user_id = ? OR contract_id IN (SELECT id FROM contracts WHERE client_id = ? OR freelancer_id = ?))");
    $stmt->bind_param("iiii", $file_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    
    if ($file) {
        // Delete physical file
        if (file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        
        // Delete database record
        $stmt = $conn->prepare("DELETE FROM workroom_files WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        
        if ($stmt->execute()) {
            $success = "File deleted successfully!";
        } else {
            $error = "Failed to delete file record.";
        }
    } else {
        $error = "File not found or you don't have permission to delete it.";
    }
}

// Get workroom files
$files = [];
$stmt = $conn->prepare("
    SELECT wf.*, u.username as uploader_name 
    FROM workroom_files wf 
    JOIN users u ON wf.user_id = u.id 
    WHERE wf.contract_id = ? 
    ORDER BY wf.created_at DESC
");
$stmt->bind_param("i", $contract_id);
$stmt->execute();
$files_result = $stmt->get_result();
while ($row = $files_result->fetch_assoc()) {
    $files[] = $row;
}

// Get workroom messages
$messages = [];
$other_user_id = ($_SESSION['user_type'] === 'client') ? $contract['freelancer_id'] : $contract['client_id'];
$stmt = $conn->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at DESC
    LIMIT 20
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
    <title>Workroom - <?php echo htmlspecialchars($contract['project_title']); ?> - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .workroom-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .workroom-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .workroom-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .file-item {
            border: 1px solid #e9ecef;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .file-info {
            flex: 1;
        }
        .file-icon {
            font-size: 2rem;
            margin-right: 1rem;
        }
        .file-actions {
            display: flex;
            gap: 0.5rem;
        }
        .message-item {
            border-left: 3px solid #007bff;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 0 8px 8px 0;
        }
        .upload-area {
            border: 2px dashed #007bff;
            padding: 2rem;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 1rem;
            background: #f8f9ff;
        }
        .file-size {
            color: #666;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container" style="padding-top: 100px;">
        <!-- Workroom Header -->
        <div class="workroom-header">
            <div style="display: flex; justify-content: between; align-items: center;">
                <div>
                    <h1 style="margin: 0 0 0.5rem 0;">Workroom: <?php echo htmlspecialchars($contract['project_title']); ?></h1>
                    <p style="color: #666; margin: 0;">
                        Working with: 
                        <?php if ($_SESSION['user_type'] === 'client'): ?>
                            <?php echo htmlspecialchars($contract['freelancer_name']); ?>
                        <?php else: ?>
                            <?php echo htmlspecialchars($contract['client_name']); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div style="text-align: right;">
                    <span class="status-badge" style="background: <?php echo $contract['status'] == 'active' ? '#28a745' : '#6c757d'; ?>; 
                          color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: bold;">
                        <?php echo ucfirst($contract['status']); ?>
                    </span>
                    <div style="margin-top: 0.5rem;">
                        <a href="contract-details.php?id=<?php echo $contract_id; ?>" class="btn btn-outline">Contract Details</a>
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

        <div class="workroom-layout">
            <!-- File Sharing Section -->
            <div class="workroom-section">
                <h2>📁 Project Files</h2>
                
                <!-- File Upload Form -->
                <div class="upload-area">
                    <h3>Upload New File</h3>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <input type="file" name="project_file" required style="margin: 1rem 0;">
                        </div>
                        <div class="form-group">
                            <textarea name="file_description" rows="2" placeholder="File description..." style="width: 100%; padding: 0.5rem;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload File</button>
                    </form>
                    <p style="color: #666; font-size: 0.8rem; margin-top: 1rem;">
                        Max file size: 10MB. Allowed: Images, PDF, Word, Text, ZIP
                    </p>
                </div>

                <!-- Files List -->
                <h3>Shared Files (<?php echo count($files); ?>)</h3>
                <?php if (empty($files)): ?>
                    <p style="text-align: center; color: #666; padding: 2rem;">
                        No files shared yet. Upload the first file to get started!
                    </p>
                <?php else: ?>
                    <?php foreach ($files as $file): ?>
                    <div class="file-item">
                        <div style="display: flex; align-items: center; flex: 1;">
                            <div class="file-icon">
                                <?php
                                $extension = pathinfo($file['original_name'], PATHINFO_EXTENSION);
                                $icons = [
                                    'pdf' => '📄',
                                    'doc' => '📝', 'docx' => '📝',
                                    'txt' => '📄',
                                    'zip' => '📦',
                                    'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️'
                                ];
                                echo $icons[strtolower($extension)] ?? '📁';
                                ?>
                            </div>
                            <div class="file-info">
                                <strong><?php echo htmlspecialchars($file['original_name']); ?></strong>
                                <div class="file-size">
                                    Uploaded by <?php echo htmlspecialchars($file['uploader_name']); ?> • 
                                    <?php echo date('M j, g:i A', strtotime($file['created_at'])); ?> • 
                                    <?php echo round($file['file_size'] / 1024 / 1024, 2); ?>MB
                                </div>
                                <?php if (!empty($file['description'])): ?>
                                    <div style="margin-top: 0.25rem; color: #666;">
                                        <?php echo htmlspecialchars($file['description']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="file-actions">
                            <a href="<?php echo $file['file_path']; ?>" download class="btn btn-outline btn-sm">Download</a>
                            <?php if ($file['user_id'] == $user_id): ?>
                                <a href="workroom.php?contract=<?php echo $contract_id; ?>&delete_file=<?php echo $file['id']; ?>" 
                                   class="btn btn-outline btn-sm" 
                                   onclick="return confirm('Are you sure you want to delete this file?')">Delete</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Communication Section -->
            <div class="workroom-section">
                <h2>💬 Project Communication</h2>
                
                <!-- Quick Actions -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                    <a href="chat.php?user_id=<?php echo $other_user_id; ?>" class="btn btn-primary">Open Chat</a>
                    <a href="contract-details.php?id=<?php echo $contract_id; ?>" class="btn btn-outline">Contract Details</a>
                </div>

                <!-- Recent Messages -->
                <h3>Recent Messages</h3>
                <?php if (empty($messages)): ?>
                    <p style="text-align: center; color: #666; padding: 2rem;">
                        No messages yet. Start the conversation!
                    </p>
                <?php else: ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($messages as $message): ?>
                        <div class="message-item">
                            <div style="display: flex; justify-content: between; align-items: start;">
                                <strong><?php echo htmlspecialchars($message['sender_name']); ?></strong>
                                <span style="color: #666; font-size: 0.8rem;">
                                    <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                                </span>
                            </div>
                            <div style="margin-top: 0.5rem;">
                                <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Project Progress -->
                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #e9ecef;">
                    <h3>Project Status</h3>
                    <div style="background: #e7f3ff; padding: 1rem; border-radius: 8px;">
                        <strong>Contract Status:</strong> 
                        <span style="color: <?php echo $contract['status'] == 'active' ? '#28a745' : '#6c757d'; ?>; font-weight: bold;">
                            <?php echo ucfirst($contract['status']); ?>
                        </span>
                        <div style="margin-top: 0.5rem;">
                            <strong>Duration:</strong> 
                            <?php 
                            $start = new DateTime($contract['start_date']);
                            $end = new DateTime($contract['end_date']);
                            $now = new DateTime();
                            $total_days = $start->diff($end)->days;
                            $elapsed_days = $start->diff($now)->days;
                            $progress = min(100, ($elapsed_days / $total_days) * 100);
                            ?>
                            <?php echo $elapsed_days; ?> of <?php echo $total_days; ?> days
                            <div style="background: #dee2e6; height: 8px; border-radius: 4px; margin-top: 0.5rem;">
                                <div style="background: #007bff; height: 100%; border-radius: 4px; width: <?php echo $progress; ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
// get_messages.php
require_once 'config.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$other_user_id = $_GET['user_id'] ?? 0;
$last_check = $_GET['last_check'] ?? 0;

// Get new messages since last check
$stmt = $conn->prepare("
    SELECT m.*, u.username as sender_username
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
        OR (m.sender_id = ? AND m.receiver_id = ?))
    AND m.created_at > FROM_UNIXTIME(?)
    ORDER BY m.created_at ASC
");
$stmt->bind_param("iiiii", $other_user_id, $user_id, $other_user_id, $user_id, $last_check);
$stmt->execute();
$result = $stmt->get_result();

$new_messages = [];
while ($row = $result->fetch_assoc()) {
    $new_messages[] = $row;
}

header('Content-Type: application/json');
echo json_encode($new_messages);
?>
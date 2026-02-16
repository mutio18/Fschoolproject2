<?php
// Bookmark functions
function isProjectBookmarked($user_id, $project_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND project_id = ?");
    $stmt->bind_param("ii", $user_id, $project_id);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function addBookmark($user_id, $project_id) {
    global $conn;
    // Check if already bookmarked
    if (!isProjectBookmarked($user_id, $project_id)) {
        $stmt = $conn->prepare("INSERT INTO bookmarks (user_id, project_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $project_id);
        return $stmt->execute();
    }
    return false;
}

function removeBookmark($user_id, $project_id) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND project_id = ?");
    $stmt->bind_param("ii", $user_id, $project_id);
    return $stmt->execute();
}

function getUserBookmarks($user_id) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT b.*, p.title, p.description, p.salary, p.deadline, 
               u.username as client_name, c.name as category_name
        FROM bookmarks b
        JOIN projects p ON b.project_id = p.id
        JOIN users u ON p.client_id = u.id
        JOIN categories c ON p.category_id = c.id
        WHERE b.user_id = ? AND p.status = 'open'
        ORDER BY b.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
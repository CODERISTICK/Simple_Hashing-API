<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';

if ($user_id <= 0 || empty($current) || empty($new)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
    exit;
}

// Fetch current hash
$stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}
$row = $result->fetch_assoc();
$stmt->close();

if (!password_verify($current, $row['password'])) {
    echo json_encode(['status' => 'error', 'message' => 'Current password incorrect']);
    exit;
}

if (strlen($new) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'New password too short']);
    exit;
}

$newHash = password_hash($new, PASSWORD_BCRYPT);
$update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
$update->bind_param('si', $newHash, $user_id);
if ($update->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Password updated']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to update password']);
}
$update->close();
$conn->close();
?>

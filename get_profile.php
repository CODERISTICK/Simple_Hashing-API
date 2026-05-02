<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$user_id = intval($_GET['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Missing user']);
    exit;
}

$stmt = $conn->prepare('SELECT id, first_name, middle_name, last_name, email, is_verified, profile_image FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

echo json_encode([
    'status' => 'success',
    'user' => [
        'id' => (int)$user['id'],
        'first_name' => $user['first_name'] ?? '',
        'middle_name' => $user['middle_name'] ?? '',
        'last_name' => $user['last_name'] ?? '',
        'name' => trim(($user['first_name'] ?? '') . ' ' . (($user['middle_name'] ?? '') !== '' ? $user['middle_name'] . ' ' : '') . ($user['last_name'] ?? '')),
        'email' => $user['email'],
        'is_verified' => (int)$user['is_verified'] === 1,
        'profile_image' => $user['profile_image'] ?? null
    ]
]);
?>

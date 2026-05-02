<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$fav_id = intval($_POST['favorite_id'] ?? 0);
$quote_id = isset($_POST['quote_id']) ? intval($_POST['quote_id']) : -1;

if ($user_id <= 0 || ($fav_id <= 0 && $quote_id < 0)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing ids']);
    exit;
}

if ($fav_id > 0) {
    $stmt = $conn->prepare('DELETE FROM favorites WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $fav_id, $user_id);
} else {
    $stmt = $conn->prepare('DELETE FROM favorites WHERE user_id = ? AND quote_id = ?');
    $stmt->bind_param('ii', $user_id, $quote_id);
}
if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Removed']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to remove']);
}
$stmt->close();
$conn->close();
?>

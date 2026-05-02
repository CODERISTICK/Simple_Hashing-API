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

$stmt = $conn->prepare('SELECT id, quote_id, quote, author FROM favorites WHERE user_id = ? ORDER BY id DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$favs = [];
while ($row = $result->fetch_assoc()) {
    $favs[] = $row;
}
$stmt->close();
$conn->close();

echo json_encode(['status' => 'success', 'favorites' => $favs]);
?>

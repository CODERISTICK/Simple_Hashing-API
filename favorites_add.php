<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$quote_id = isset($_POST['quote_id']) ? intval($_POST['quote_id']) : -1; // allow 0-based ids
$quote = trim($_POST['quote'] ?? '');
$author = trim($_POST['author'] ?? '');

if ($user_id <= 0 || $quote === '') {
    echo json_encode(['status' => 'error', 'message' => 'Missing user or quote']);
    exit;
}

// Prevent duplicates for the same quote_id if provided
if ($quote_id >= 0) {
    $check = $conn->prepare('SELECT id FROM favorites WHERE user_id = ? AND quote_id = ? LIMIT 1');
    $check->bind_param('ii', $user_id, $quote_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Already saved']);
        $check->close();
        exit;
    }
    $check->close();
}

$stmt = $conn->prepare('INSERT INTO favorites (user_id, quote_id, quote, author) VALUES (?, ?, ?, ?)');
$stmt->bind_param('iiss', $user_id, $quote_id, $quote, $author);
if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Saved to favorites', 'favorite_id' => $stmt->insert_id]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save']);
}
$stmt->close();
$conn->close();
?>

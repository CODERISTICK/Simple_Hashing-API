<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$firstName = trim($_POST['first_name'] ?? '');
$middleName = trim($_POST['middle_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($user_id <= 0 || $firstName === '' || $lastName === '') {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

// Fetch current user
$currentStmt = $conn->prepare('SELECT id, first_name, middle_name, last_name, email, is_verified, profile_image FROM users WHERE id = ?');
$currentStmt->bind_param('i', $user_id);
$currentStmt->execute();
$current = $currentStmt->get_result()->fetch_assoc();
$currentStmt->close();

if (!$current) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

$nextEmail = $email !== '' ? $email : $current['email'];

// If email changed, ensure uniqueness
if (strcasecmp($nextEmail, $current['email']) !== 0) {
    $check = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
    $check->bind_param('si', $nextEmail, $user_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already taken']);
        $check->close();
        exit;
    }
    $check->close();
}

$update = $conn->prepare('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ? WHERE id = ?');
$update->bind_param('ssssi', $firstName, $middleName, $lastName, $nextEmail, $user_id);

if ($update->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Profile updated',
        'user' => [
            'id' => $user_id,
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'name' => trim($firstName . ' ' . ($middleName !== '' ? $middleName . ' ' : '') . $lastName),
            'email' => $nextEmail,
            'is_verified' => (int)$current['is_verified'] === 1,
            'profile_image' => $current['profile_image'] ?? null
        ]
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to update profile']);
}
$update->close();
$conn->close();
?>

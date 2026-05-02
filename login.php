<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Email and password are required']);
    exit;
}

$stmt = $conn->prepare('SELECT id, first_name, middle_name, last_name, email, password, is_verified, profile_image FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

$fullName = trim(($user['first_name'] ?? '') . ' ' . (($user['middle_name'] ?? '') !== '' ? $user['middle_name'] . ' ' : '') . ($user['last_name'] ?? ''));

// Check password
if (!password_verify($password, $user['password'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid password']);
    exit;
}

// CHECK IF VERIFIED – NEW
if ($user['is_verified'] == 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Email not verified. Please check your inbox for the OTP code.',
        'requires_verification' => true,
        'email' => $email
    ]);
    exit;
}

// Login successful
echo json_encode([
    'status' => 'success',
    'message' => 'Login successful',
    'user' => [
        'id' => (int)$user['id'],
        'first_name' => $user['first_name'] ?? '',
        'middle_name' => $user['middle_name'] ?? '',
        'last_name' => $user['last_name'] ?? '',
        'name' => $fullName,
        'email' => $user['email'],
        'is_verified' => (int)$user['is_verified'] === 1,
        'profile_image' => $user['profile_image'] ?? null
    ]
]);

$conn->close();
?>
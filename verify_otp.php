<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$otp = trim($_POST['otp'] ?? '');

if (empty($email) || empty($otp)) {
    echo json_encode(['status' => 'error', 'message' => 'Email and OTP are required']);
    exit;
}

// Find user and check OTP
$stmt = $conn->prepare('SELECT id, otp_code, otp_created_at FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if OTP is correct (plaintext comparison)
if ($user['otp_code'] !== $otp) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid OTP code']);
    exit;
}

// Check if OTP expired (10 minutes)
$otpTime = strtotime($user['otp_created_at']);
$currentTime = time();
$diffMinutes = ($currentTime - $otpTime) / 60;

if ($diffMinutes > 10) {
    echo json_encode(['status' => 'error', 'message' => 'OTP has expired. Please request a new one.']);
    exit;
}

// Update user: set is_verified = 1 and clear OTP
$updateStmt = $conn->prepare('UPDATE users SET is_verified = 1, otp_code = NULL WHERE email = ?');
$updateStmt->bind_param('s', $email);

if ($updateStmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Email verified successfully! You can now log in.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Verification failed. Please try again.']);
}

$updateStmt->close();
$conn->close();
?>
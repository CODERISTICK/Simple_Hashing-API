<?php
require_once 'db.php';
require_once 'sendOTPEmail.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Email is required']);
    exit;
}

// Find user
$stmt = $conn->prepare('SELECT first_name, middle_name, last_name FROM users WHERE email = ? AND is_verified = 0');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'User not found or already verified']);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

$fullName = trim(($user['first_name'] ?? '') . ' ' . (($user['middle_name'] ?? '') !== '' ? $user['middle_name'] . ' ' : '') . ($user['last_name'] ?? ''));

// Generate new OTP (plaintext - no hashing for short-lived OTPs)
$newOtp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Update plaintext OTP and timestamp
$updateStmt = $conn->prepare('UPDATE users SET otp_code = ?, otp_created_at = NOW() WHERE email = ?');
$updateStmt->bind_param('ss', $newOtp, $email);

if ($updateStmt->execute()) {
    $mailSent = sendOTPEmail($email, $fullName, $newOtp);
    
    if ($mailSent) {
        echo json_encode(['status' => 'success', 'message' => 'New OTP sent to your email']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send OTP. Please try again.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to generate new OTP']);
}

$updateStmt->close();
$conn->close();
?>
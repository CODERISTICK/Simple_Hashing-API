<?php
require_once 'db.php';
require_once 'sendOTPEmail.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$firstName = trim($_POST['first_name'] ?? '');
$middleName = trim($_POST['middle_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$fullName = trim($firstName . ' ' . ($middleName !== '' ? $middleName . ' ' : '') . $lastName);

// Validate input
if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'First name, last name, email, and password are required']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Check if email already exists
$checkStmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$checkStmt->bind_param('s', $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
    exit;
}
$checkStmt->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Generate 6-digit OTP (plain text - no hashing for short-lived OTPs)
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Insert user with is_verified = 0, storing plaintext OTP
$insertStmt = $conn->prepare('INSERT INTO users (first_name, middle_name, last_name, email, password, otp_code, is_verified, otp_created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())');
$insertStmt->bind_param('ssssss', $firstName, $middleName, $lastName, $email, $hashedPassword, $otp);

if ($insertStmt->execute()) {
    // Send OTP via email
    $mailSent = sendOTPEmail($email, $fullName, $otp);
    
    if ($mailSent) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Registration successful! Check your email for OTP verification code.',
            'email' => $email // Frontend uses this to redirect to OTP screen
        ]);
    } else {
        // OTP not sent, but user created. Show error and ask to resend.
        echo json_encode([
            'status' => 'error',
            'message' => 'Account created, but failed to send OTP. Please try resend OTP.',
            'email' => $email
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Registration failed. Please try again.']);
}

$insertStmt->close();
$conn->close();
?>
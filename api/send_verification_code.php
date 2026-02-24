<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$email = isset($input['email']) ? trim($input['email']) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Invalid email'], 400);
}

try {
    $pdo = db();
    
    // Avoid redundant: do not send if email is already registered
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        json_response(['success' => false, 'message' => 'This email is already registered'], 400);
    }
    
    $code = (string)random_int(100000, 999999);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    $pdo->prepare('DELETE FROM email_verification WHERE email = :email')->execute(['email' => $email]);
    $ins = $pdo->prepare('INSERT INTO email_verification (email, code, expires_at) VALUES (:email, :code, :expires_at)');
    $ins->execute(['email' => $email, 'code' => $code, 'expires_at' => $expiresAt]);
    
    $subject = 'DCSA Campus Connect - Verification Code';
    $body = "Your verification code is: {$code}\n\nIt expires in 10 minutes.\n\nIf you did not request this, please ignore.";
    $headers = "From: noreply@dcsa.edu\r\nContent-Type: text/plain; charset=UTF-8";
    
    $sent = @mail($email, $subject, $body, $headers);
    // On XAMPP, mail() may not be configured. For Gmail: use SMTP (e.g. PHPMailer) or EmailJS server-side.
    
    json_response([
        'success' => true,
        'message' => $sent ? 'Verification code sent to your email' : 'Code generated. Configure PHP mail() or SMTP (e.g. PHPMailer with Gmail) to receive it in your inbox.'
    ]);
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Server error'], 500);
}

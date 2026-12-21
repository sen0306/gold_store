<?php
// Sends the activation email again, with the same link register.php made
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/mailer.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = strtolower(trim($input['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['error' => 'Type your email in the Email box first']);
    exit;
}

// Only accounts that registered but never activated
$stmt = $pdo->prepare('select u.activation_string, p.name
                       from user u join user_profile p on p.uid = u.UID
                       where u.email = ? and u.is_active is null and u.is_delete is null and u.activation_string is not null');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    try {
        send_activation_email($email, $user['name'], mail_config()['app_url'] . '/api/activate.php?code=' . $user['activation_string']);
    } catch (Throwable $e) {
        error_log('Resend activation email failed: ' . $e->getMessage());
        http_response_code(502);
        echo json_encode(['error' => 'Could not send the activation email. Please try again later.']);
        exit;
    }
}

// Same answer either way, so this page cannot be used to find out which emails have accounts
echo json_encode([
    'message' => 'If ' . $email . ' has an account waiting for activation, we sent the link again. Please check your inbox (and spam folder).',
]);

<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/mailer.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$name = trim((string) ($input['name'] ?? ''));
$phone = trim((string) ($input['phone_number'] ?? ''));

// Same phone rule as the profile page (update_profile.php), so a customer can always save their profile later
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $name === '' || !phone_ok($phone)) {
    fail(422, 'Valid email, name, phone (10 or 11 digits) and password (min 8 characters) are required');
}

$uid = 'UID_' . strtoupper(substr(hash('sha256', $email), 0, 10));
$hash = password_hash($password, PASSWORD_BCRYPT);
$activation = hash('sha256', $email . time() . bin2hex(random_bytes(16)));

$roleKey = $pdo->query("select role_key from role where role_name = 'Customer'")->fetchColumn();
$tierId = $pdo->query("select tier_id from tier where tier_name = 'Bronze'")->fetchColumn();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('insert into user (email, password_hash, UID, activation_string) values (?, ?, ?, ?)');
    $stmt->execute([$email, $hash, $uid, $activation]);

    $stmt = $pdo->prepare('insert into user_profile (uid, name, phone_number, tier_id, role_key) values (?, ?, ?, ?, ?)');
    $stmt->execute([$uid, $name, $phone, $tierId, $roleKey]);

    // Send before committing: if the email fails, the account is not kept and the user can try again
    $link = mail_config()['app_url'] . '/api/activate.php?code=' . $activation;
    send_activation_email($email, $name, $link);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        fail(409, 'Email already registered');
    }
    fail(500, 'Registration failed');
} catch (Throwable $e) {
    // Email could not be sent (Gmail login wrong, no internet, mail.php empty...)
    $pdo->rollBack();
    error_log('Activation email failed: ' . $e->getMessage());
    fail(502, 'Could not send the activation email. Please try again later.');
}

// The link is only in the email, so activating proves the person owns this address
echo json_encode([
    'message' => 'Registered. We sent an activation link to ' . $email . '. Please check your inbox (and spam folder).',
]);

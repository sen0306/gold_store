<?php
// Sends an error and stops the script ("never" = this function never returns)
function fail(int $code, string $message): never {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// Log out: empty the session and expire its cookie
function end_session(): void {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
}

// Reads the logged-in user again on every request, because the admin can delete a user
// or move staff to another branch while they are logged in (a TV page never logs out).
// Updates role, branch and tier in the session. A deleted user is logged out.
// Returns false for guests and deleted users. session_start() must already have run.
function refresh_session(PDO $pdo): bool {
    if (!isset($_SESSION['uid'])) {
        return false;
    }
    $stmt = $pdo->prepare('select r.role_name, p.branch_id, p.tier_id
                           from user u
                           join user_profile p on p.uid = u.UID
                           join role r on r.role_key = p.role_key
                           where u.UID = ? and u.is_delete is null');
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch();
    if (!$user) {
        end_session();
        return false;
    }
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['branch_id'] = $user['branch_id'];
    $_SESSION['tier_id'] = $user['tier_id'] !== null ? (int) $user['tier_id'] : null;
    return true;
}

// POST only, logged in, and one of $roles. No roles given: any logged-in user.
// Every API file that needs a login starts with this one line.
function require_role(PDO $pdo, string ...$roles): void {
    session_start();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail(405, 'Method not allowed');
    }
    if (!refresh_session($pdo)) {
        fail(401, 'Please log in');
    }
    if ($roles && !in_array($_SESSION['role'], $roles, true)) {
        fail(403, implode(' or ', $roles) . ' only');
    }
}

// True if $password is this user's current password
function password_ok(PDO $pdo, string $uid, string $password): bool {
    $stmt = $pdo->prepare('select password_hash from user where UID = ? and is_delete is null');
    $stmt->execute([$uid]);
    $hash = $stmt->fetchColumn();
    return $hash !== false && password_verify($password, $hash);
}

// 10 or 11 digits, numbers only: the same rule as pattern="[0-9]{10,11}" on the phone boxes
function phone_ok(string $phone): bool {
    return preg_match('/^[0-9]{10,11}$/', $phone) === 1;
}

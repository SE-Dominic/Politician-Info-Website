<?php
require_once __DIR__ . '/laceSession.php';
startLaceSession();
require_once __DIR__ . '/laceDatabase.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Invalid request.');
}

$login = $_POST['accountSignIn'] ?? '';
$password = $_POST['accountPassword'] ?? '';
$adminLogin = ($_POST['loginIntent'] ?? '') === 'admin';
if (!is_string($login) || !is_string($password) ||
    trim($login) === '' || $password === '') {
    http_response_code(400);
    exit('Please enter your username/email and password.');
}
$login = trim($login);

try {
    $db = connectLaceDatabase();
    $rows = laceRows_SELECT(
        $db,
        'SELECT user_id, username, user_password, role, status
         FROM users WHERE username = ? OR email = ? LIMIT 1',
        [$login, $login]
    );
    $db->close();
} catch (Throwable $error) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    error_log('Login error: ' . $error->getMessage());
    http_response_code(500);
    exit('Unable to sign in right now. Please try again.');
}

$user = $rows[0] ?? null;
if (!$user || !password_verify($password, (string) $user['user_password'])) {
    http_response_code(401);
    exit('Invalid username/email or password.');
}
if (($user['status'] ?? '') !== 'active') {
    http_response_code(403);
    exit('This account is not active.');
}
if ($adminLogin && ($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Administrator access is only available to admin accounts.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['user_id'];
$_SESSION['username'] = (string) $user['username'];
$_SESSION['role'] = (string) $user['role'];

header('Location: ' . ($adminLogin ? 'admin.php' : 'profile.html'));
exit;

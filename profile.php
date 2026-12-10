<?php
declare(strict_types=1);

require_once __DIR__ . '/laceSession.php';
startLaceSession();
require_once __DIR__ . '/laceDatabase.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function accountActionReply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function accountActionUserId(): int
{
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($userId === false) {
        accountActionReply(401, ['error' => 'Please sign in to manage your account.']);
    }
    return $userId;
}

function clearAccountSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

$userId = accountActionUserId();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $_SESSION['account_action_csrf_token'] ??= bin2hex(random_bytes(32));
    accountActionReply(200, ['csrf_token' => $_SESSION['account_action_csrf_token']]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    accountActionReply(405, ['error' => 'Use GET or POST.']);
}

$providedToken = $_POST['csrf_token'] ?? '';
$expectedToken = $_SESSION['account_action_csrf_token'] ?? '';
if (!is_string($providedToken) || !is_string($expectedToken) || $expectedToken === '' ||
    !hash_equals($expectedToken, $providedToken)) {
    accountActionReply(403, ['error' => 'Your session expired. Reload the page and try again.']);
}

$action = $_POST['action'] ?? '';
if ($action === 'logout') {
    clearAccountSession();
    accountActionReply(200, ['message' => 'Signed out.']);
}

if ($action !== 'delete_account') {
    accountActionReply(400, ['error' => 'Choose a valid account action.']);
}

try {
    $db = connectLaceDatabase();
    inLaceTransaction($db, static function () use ($db, $userId): void {
        $statement = executeLaceStatement(
            $db,
            'DELETE FROM users WHERE user_id = ?',
            [$userId]
        );
        $deleted = $statement->affected_rows;
        $statement->close();

        if ($deleted !== 1) {
            throw new OutOfBoundsException('The account no longer exists.');
        }
    });
    $db->close();
} catch (OutOfBoundsException $error) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    accountActionReply(404, ['error' => $error->getMessage()]);
} catch (mysqli_sql_exception $error) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    if ($error->getCode() === 1451) {
        accountActionReply(409, [
            'error' => 'Related account records prevent deletion. Please contact support.',
        ]);
    }
    error_log('Account deletion error: ' . $error->getMessage());
    accountActionReply(500, ['error' => 'Unable to delete your account. Please try again.']);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    error_log('Account deletion error: ' . $error->getMessage());
    accountActionReply(500, ['error' => 'Unable to delete your account. Please try again.']);
}

clearAccountSession();
accountActionReply(200, ['message' => 'Your account has been deleted.']);

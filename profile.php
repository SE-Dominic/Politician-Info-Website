<?php
declare(strict_types=1);

require_once __DIR__ . '/laceSession.php';
startLaceSession();
require_once __DIR__ . '/laceDatabase.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function profileReply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function clearProfileSession(): void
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

function profileRequireCsrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['profile_csrf_token'] ?? '';
    if (!is_string($provided) || !is_string($expected) || $expected === '' ||
        !hash_equals($expected, $provided)) {
        profileReply(403, ['error' => 'Your session expired. Reload the page and try again.']);
    }
}

function profileRead(mysqli $db, int $userId): array
{
    $columns = array_column(laceRows_SELECT($db, 'SHOW COLUMNS FROM users'), 'Field');
    $select = 'u.username, u.role, u.status, c.state, c.district';
    foreach (['created_at', 'created_on', 'date_created'] as $candidate) {
        if (in_array($candidate, $columns, true)) {
            $select .= ', u.`' . $candidate . '` AS account_created';
            break;
        }
    }
    foreach (['political_affiliation', 'political_party', 'affiliation', 'party'] as $candidate) {
        if (in_array($candidate, $columns, true)) {
            $select .= ', u.`' . $candidate . '` AS affiliation';
            break;
        }
    }

    $rows = laceRows_SELECT(
        $db,
        "SELECT $select
         FROM users u LEFT JOIN constituency c ON c.user_id = u.user_id
         WHERE u.user_id = ? LIMIT 1",
        [$userId]
    );
    if (!$rows) {
        profileReply(401, ['error' => 'Your account could not be found. Please sign in again.']);
    }

    $row = $rows[0];
    $createdYear = null;
    if (!empty($row['account_created'])) {
        $timestamp = strtotime((string) $row['account_created']);
        if ($timestamp !== false) {
            $createdYear = date('Y', $timestamp);
        }
    }

    $state = $row['state'] ?? '';
    return [
        'username' => $row['username'],
        'created_year' => $createdYear,
        'state' => $state,
        'state_name' => LACE_STATES[$state] ?? $state,
        'district' => $row['district'],
        'affiliation' => $row['affiliation'] ?? null,
        'role' => $row['role'],
        'status' => $row['status'],
    ];
}

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($userId === false) {
    profileReply(401, ['error' => 'Please sign in to view your profile.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $_SESSION['profile_csrf_token'] ??= bin2hex(random_bytes(32));
    try {
        $db = connectLaceDatabase();
        $profile = profileRead($db, $userId);
        $db->close();
        profileReply(200, [
            'profile' => $profile,
            'csrf_token' => $_SESSION['profile_csrf_token'],
        ]);
    } catch (Throwable $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        error_log('Profile read error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to load your profile. Please try again.']);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: GET, POST');
    profileReply(405, ['error' => 'Use GET or POST.']);
}

profileRequireCsrf();
$action = $_POST['action'] ?? '';

if ($action === 'logout') {
    clearProfileSession();
    profileReply(200, ['message' => 'Signed out.']);
}

if ($action === 'delete_account') {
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
        profileReply(404, ['error' => $error->getMessage()]);
    } catch (mysqli_sql_exception $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        if ($error->getCode() === 1451) {
            profileReply(409, [
                'error' => 'Related account records prevent deletion. Please contact support.',
            ]);
        }
        error_log('Account deletion error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to delete your account. Please try again.']);
    } catch (Throwable $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        error_log('Account deletion error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to delete your account. Please try again.']);
    }

    clearProfileSession();
    profileReply(200, ['message' => 'Your account has been deleted.']);
}

if ($action === 'edit_profile') {
    $usernameInput = $_POST['username'] ?? '';
    $stateInput = $_POST['state'] ?? '';
    $districtInput = $_POST['district'] ?? null;
    if (!is_string($usernameInput) || !is_string($stateInput) ||
        !is_string($districtInput)) {
        profileReply(400, ['error' => 'Choose a valid username, state, and district.']);
    }
    $username = trim($usernameInput);
    $state = trim($stateInput);
    $district = filter_var($districtInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 60],
    ]);

    if (strlen($username) < 3 || strlen($username) > 50) {
        profileReply(400, ['error' => 'Username must be between 3 and 50 characters.']);
    }
    if (!isset(LACE_STATES[$state]) || $district === false) {
        profileReply(400, ['error' => 'Choose a valid state and district.']);
    }

    try {
        $db = connectLaceDatabase();
        inLaceTransaction($db, function () use ($db, $username, $state, $district, $userId): void {
            executeLaceStatement(
                $db,
                'UPDATE users SET username = ? WHERE user_id = ?',
                [$username, $userId]
            )->close();
            executeLaceStatement(
                $db,
                'UPDATE constituency SET state = ?, district = ? WHERE user_id = ?',
                [$state, $district, $userId]
            )->close();
        });
        $profile = profileRead($db, $userId);
        $db->close();
        profileReply(200, ['profile' => $profile, 'message' => 'Profile updated.']);
    } catch (mysqli_sql_exception $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        if ($error->getCode() === 1062) {
            profileReply(409, ['error' => 'That username is already in use.']);
        }
        error_log('Profile update error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to update your profile. Please try again.']);
    } catch (Throwable $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        error_log('Profile update error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to update your profile. Please try again.']);
    }
}

if ($action === 'update_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if (!is_string($currentPassword) || !is_string($newPassword) ||
        !is_string($confirmPassword) || $currentPassword === '' || $newPassword === '') {
        profileReply(400, ['error' => 'Enter your current and new password.']);
    }
    if (strlen($newPassword) < 8) {
        profileReply(400, ['error' => 'New password must be at least 8 characters.']);
    }
    if ($newPassword !== $confirmPassword) {
        profileReply(400, ['error' => 'New passwords do not match.']);
    }

    try {
        $db = connectLaceDatabase();
        $rows = laceRows_SELECT(
            $db,
            'SELECT user_password FROM users WHERE user_id = ? LIMIT 1',
            [$userId]
        );
        if (!$rows || !password_verify($currentPassword, $rows[0]['user_password'])) {
            $db->close();
            profileReply(400, ['error' => 'Current password is incorrect.']);
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        executeLaceStatement(
            $db,
            'UPDATE users SET user_password = ? WHERE user_id = ?',
            [$hash, $userId]
        )->close();
        $db->close();
        profileReply(200, ['message' => 'Password updated.']);
    } catch (Throwable $error) {
        if (isset($db) && $db instanceof mysqli) {
            $db->close();
        }
        error_log('Password update error: ' . $error->getMessage());
        profileReply(500, ['error' => 'Unable to update your password. Please try again.']);
    }
}

profileReply(400, ['error' => 'Unknown profile action.']);

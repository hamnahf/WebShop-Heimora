<?php

const USER_FILE  = __DIR__ . '/../data/users.json';
const ORDER_FILE = __DIR__ . '/../data/orders.json';

// pages a user may be sent to after logging in (whitelist, prevents open redirects)
const NEXT_PAGES = ['shoppingCart.php', 'customer.php'];

// session

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

//Flash messages (shown once after a redirect)

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function renderFlashes(): void
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    foreach ($flashes as $f) {
        if ($f['type'] === 'error') {
            renderError($f['message']);
        } elseif ($f['type'] === 'order') {
            // order confirmation: no "toast-message" class, so it does not disappear
            echo '<p class="success-message" role="status">' . e($f['message']) . "</p>\n";
        } else {
            echo '<p class="success-message toast-message" role="status" aria-live="polite">' . e($f['message']) . "</p>\n";
        }
    }
    if ($flashes) {
        echo "<script>document.querySelectorAll('.toast-message').forEach(function(toast){window.setTimeout(function(){toast.classList.add('toast-hide');window.setTimeout(function(){toast.remove();},180);},1500);});</script>\n";
    }
}

// CSRF token for all POST forms

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfValid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrfToken(), $sent);
}

// JSON storage with file locking

function modifyJsonList(string $file, string $key, callable $change)
{
    $handle = fopen($file, 'c+');
    if ($handle === false) {
        return null;
    }
    flock($handle, LOCK_EX);
    $data = json_decode(stream_get_contents($handle), true);
    if (!is_array($data) || !isset($data[$key]) || !is_array($data[$key])) {
        $data = [$key => []];
    }
    $result = $change($data[$key]);
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $result;
}

// users

function loadUsers(): array
{
    return readJsonList(USER_FILE, 'user');
}

function findUser(string $username): ?array
{
    foreach (loadUsers() as $user) {
        if (strcasecmp($user['username'], $username) === 0) {
            return $user;
        }
    }
    return null;
}

// same rules as the JavaScript validation in script.js; returns a list of error messages
function validateRegistration(string $username, string $password, string $confirm): array
{
    $errors = [];
    if (strlen($username) < 5) {
        $errors[] = "Username must be at least 5 characters long.";
    } elseif (strlen($username) > 40) {
        $errors[] = "Username must not be longer than 40 characters.";
    } elseif (!preg_match('/[A-Z]/', $username) || !preg_match('/[a-z]/', $username)) {
        $errors[] = "Username must contain at least one uppercase and one lowercase letter.";
    } elseif (!preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
        $errors[] = "Username may only contain letters, digits, \".\", \"_\" and \"-\".";
    }
    if (strlen($password) < 10) {
        $errors[] = "Password must be at least 10 characters long.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }
    return $errors;
}

//administrator and blocked customers

// creates the administrator account once, if there is none yet 
function ensureAdmin(): void
{
    foreach (loadUsers() as $u) {
        if (($u['role'] ?? '') === 'admin') {
            return;
        }
    }
    modifyJsonList(USER_FILE, 'user', function (array &$users) {
        foreach ($users as $u) {
            if (strcasecmp($u['username'], 'Admin') === 0) {
                return false;
            }
        }
        $users[] = [
            'username'      => 'Admin',
            'password_hash' => password_hash('HeimoraAdmin1', PASSWORD_DEFAULT),
            'created'       => date('Y-m-d H:i:s'),
            'role'          => 'admin',
        ];
        return true;
    });
}

function isAdmin(string $username): bool
{
    return (findUser($username)['role'] ?? '') === 'admin';
}

function isBlocked(string $username): bool
{
    return !empty(findUser($username)['blocked']);
}

function requireAdmin(): void
{
    $user = currentUser();
    if ($user === null || !isAdmin($user)) {
        redirect('login.php');
    }
}

function toggleBlocked(string $username): void
{
    modifyJsonList(USER_FILE, 'user', function (array &$users) use ($username) {
        foreach ($users as &$u) {
            if ($u['username'] === $username && ($u['role'] ?? '') !== 'admin') {
                $u['blocked'] = empty($u['blocked']);
            }
        }
    });
}

/* creates the user; returns false if the name is already taken */
function createUser(string $username, string $password): bool
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $created = modifyJsonList(USER_FILE, 'user', function (array &$users) use ($username, $hash) {
        foreach ($users as $u) {
            if (strcasecmp($u['username'], $username) === 0) {
                return false;
            }
        }
        $users[] = [
            'username'      => $username,
            'password_hash' => $hash,
            'created'       => date('Y-m-d H:i:s'),
        ];
        return true;
    });
    return $created === true;
}

/* checks the credentials; returns the stored username (correct spelling) or null */
function checkCredentials(string $username, string $password): ?string
{
    $user = findUser($username);
    // always run password_verify so the response time does not reveal if the user exists
    $hash = $user['password_hash'] ?? '$2y$10$LDYkaiWZ4RXXuBsIkZ9xpukEUgLoVTkkFRx4Vk.9rQiZ8zlpjdgGW';
    if (password_verify($password, $hash) && $user !== null) {
        return $user['username'];
    }
    return null;
}

function logIn(string $username): void
{
    unset($_SESSION['address']);
    session_regenerate_id(true);   // new session id after authentication (session fixation)
    $_SESSION['user'] = $username;
    mergeGuestLists($username);    // saved.php
}

function currentUser(): ?string
{
    return $_SESSION['user'] ?? null;
}

function logOut(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* returns a safe "next" page from $_GET/$_POST, or the default */
function nextPage(string $default = 'customer.php'): string
{
    $next = $_POST['next'] ?? $_GET['next'] ?? '';
    return (is_string($next) && in_array($next, NEXT_PAGES, true)) ? $next : $default;
}

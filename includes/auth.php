<?php

if (session_status() === PHP_SESSION_NONE) {
    $onLocalPc = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

    // On the live site, never show PHP errors on screen (they can reveal paths and table names)
    if (!$onLocalPc) {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
    }

    // The session cookie cannot be read by JavaScript and is sent only over https when the site uses it
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function loginUser($user)
{
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
}

function requireAdmin()
{
    if (
        !isset($_SESSION['user_id']) ||
        ($_SESSION['role'] ?? '') !== 'admin'
    ) {
        header('Location: login.php');
        exit;
    }
}

// Admin or staff (cashier) accounts
function requireStaff()
{
    if (
        !isset($_SESSION['user_id']) ||
        !in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true)
    ) {
        header('Location: login.php');
        exit;
    }
}

function requireCustomer()
{
    if (
        !isset($_SESSION['user_id']) ||
        ($_SESSION['role'] ?? '') !== 'customer'
    ) {
        header('Location: login.php');
        exit;
    }
}

// ---- Protection against forged form submissions (CSRF) ----

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Every POST must carry this session's token
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        http_response_code(403);
        exit('This form has expired. Go back, refresh the page, and try again.');
    }
}

// Adds the hidden token to every POST form on the page
$csrfField = '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';

ob_start(function ($html) use ($csrfField) {
    // Leave images and other non-HTML responses untouched
    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false) {
            return $html;
        }
    }

    $result = preg_replace_callback(
        '/<form\b(?:[^>"\']++|"[^"]*"|\'[^\']*\')*+>/i',
        function ($match) use ($csrfField) {
            return preg_match('/\bmethod\s*=\s*["\']?post\b/i', $match[0])
                ? $match[0] . $csrfField
                : $match[0];
        },
        $html
    );

    return $result ?? $html;
});

<?php
// Slows down password guessing: 5 wrong tries in 15 minutes lock that email and that device
require_once __DIR__ . '/booking.php';

const LOGIN_MAX_TRIES = 5;
const LOGIN_WINDOW_MINUTES = 15;

function loginClientIp()
{
    return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
}

// Returns the minutes left if the login is locked, otherwise 0
function loginLockedMinutes($email)
{
    try {
        $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
        $stmt = query(
            'SELECT
                SUM(CASE WHEN email = :email THEN 1 ELSE 0 END) AS email_tries,
                COUNT(*) AS ip_tries,
                MIN(attempted_at) AS first_try
             FROM login_attempts
             WHERE attempted_at >= :since AND ip = :ip OR (attempted_at >= :since2 AND email = :email2)',
            ['email' => $email, 'since' => $since, 'ip' => loginClientIp(), 'since2' => $since, 'email2' => $email]
        );
        $row = $stmt->fetch();

        // 5 wrong tries for one email, or 25 from one place (a shared Wi-Fi) lock the log-in for a while
        if ($row && ((int)$row['email_tries'] >= LOGIN_MAX_TRIES || (int)$row['ip_tries'] >= 25)) {
            $unlock = strtotime($row['first_try']) + LOGIN_WINDOW_MINUTES * 60;
            return max(1, (int)ceil(($unlock - time()) / 60));
        }
    } catch (Throwable $problem) {
        // lunar_update9.sql was not run yet: no limit
    }

    return 0;
}

function loginFailed($email)
{
    try {
        query(
            'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, :at)',
            ['email' => substr($email, 0, 150), 'ip' => loginClientIp(), 'at' => date('Y-m-d H:i:s')]
        );
        // Old rows are not needed any more
        query('DELETE FROM login_attempts WHERE attempted_at < :old', ['old' => date('Y-m-d H:i:s', time() - 86400)]);
    } catch (Throwable $problem) {
        error_log($problem->getMessage());
    }
}

function loginSucceeded($email)
{
    try {
        query('DELETE FROM login_attempts WHERE email = :email', ['email' => $email]);
    } catch (Throwable $problem) {
    }
}

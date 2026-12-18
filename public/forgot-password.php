<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/mailer.php';

$message = '';
$devLink = '';
$onLocalPc = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    // The same answer is shown whether or not the email has an account
    $message = 'If that email address has an account, we sent a link to reset the password. The link works for 30 minutes.';

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $user = query('SELECT user_id, fullname, email FROM users WHERE email = :email LIMIT 1', ['email' => $email])->fetch();

            if ($user) {
                $recent = (int)query(
                    'SELECT COUNT(*) FROM password_resets WHERE user_id = :id AND created_at >= :since',
                    ['id' => $user['user_id'], 'since' => date('Y-m-d H:i:s', time() - 3600)]
                )->fetchColumn();

                if ($recent < 3) {
                    $token = bin2hex(random_bytes(32));

                    query(
                        'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
                         VALUES (:id, :hash, :expires, :created)',
                        [
                            'id' => $user['user_id'],
                            'hash' => hash('sha256', $token),
                            'expires' => date('Y-m-d H:i:s', time() + 1800),
                            'created' => date('Y-m-d H:i:s')
                        ]
                    );

                    $link = rtrim(appConfig()['app_url'], '/') . '/reset-password.php?token=' . $token;
                    $name = htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8');
                    $sent = sendMail(
                        $user['email'], 'Reset your LUNAR password',
                        '<div style="font-family:Arial,sans-serif;max-width:480px"><h2 style="color:#1E0427">Reset your password</h2>'
                        . "<p>Hi $name,</p><p>Press the button to choose a new password. The link works for 30 minutes.</p>"
                        . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="background:#1E0427;color:#16e6ff;padding:12px 22px;text-decoration:none;font-weight:bold">RESET PASSWORD</a></p>'
                        . '<p style="color:#777;font-size:12px">If you did not ask for this, you can ignore this email. Your password stays the same.</p></div>'
                    );

                    // On your own computer without e-mail set up, show the link so it can still be tested
                    if (!$sent && $onLocalPc) {
                        $devLink = $link;
                    }
                }
            }
        } catch (Throwable $problem) {
            error_log('Password reset: ' . $problem->getMessage());
            $message = 'The reset could not be started. Please ask the administrator for help.';
        }
    } else {
        $message = 'Please enter a valid email address.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/login.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
</head>
<body>
<div class="login-page">
    <div class="background-overlay"></div>
    <a href="login.php" class="back-link"><i class="fas fa-arrow-left"></i> BACK TO LOG IN</a>
    <div class="login-container">
        <div class="login-brand">
            <img src="../assets/img/logo.png" alt="Lunar Logo">
            <h1>LUN<span>AR</span></h1>
            <p>RESTO • CAFÉ • BAR</p>
            <div class="brand-line"></div>
            <h2>WE'LL GET YOU<br>BACK IN.</h2>
            <p class="brand-description">Reset your password safely with a link sent to your email.</p>
        </div>

        <div class="login-card">
            <div class="form-heading">
                <p class="eyebrow">ACCOUNT HELP</p>
                <h2>FORGOT PASSWORD</h2>
                <p>Enter your email address and we will send you a reset link.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="success-message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($devLink !== ''): ?>
                <div class="success-message">Test only (e-mail is not set up on this computer):<br>
                    <a href="<?= htmlspecialchars($devLink, ENT_QUOTES, 'UTF-8') ?>" style="word-break:break-all;color:#16e6ff">Open the reset link</a></div>
            <?php endif; ?>

            <form action="forgot-password.php" method="POST">
                <div class="input-group">
                    <label for="email">EMAIL ADDRESS</label>
                    <div class="input-box">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your email address" required autocomplete="email">
                    </div>
                </div>
                <button type="submit" class="login-submit">SEND RESET LINK <i class="fas fa-arrow-right"></i></button>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/mobile.js"></script>
</body>
</html>

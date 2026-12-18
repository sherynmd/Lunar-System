<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$done = false;
$reset = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $reset = query(
            'SELECT reset_id, user_id FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at >= :now LIMIT 1',
            ['hash' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]
        )->fetch() ?: null;
    } catch (Throwable $problem) {
        error_log($problem->getMessage());
    }
}

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 8) {
        $error = 'The password must have at least 8 characters.';
    } elseif ($password !== ($_POST['confirm_password'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        transaction(function () use ($reset, $password) {
            query('UPDATE users SET password_hash = :hash WHERE user_id = :id',
                ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $reset['user_id']]);
            // Every reset link of this account stops working
            query('UPDATE password_resets SET used_at = :now WHERE user_id = :id AND used_at IS NULL',
                ['now' => date('Y-m-d H:i:s'), 'id' => $reset['user_id']]);
        });

        // Remove an old log-in lock, if lunar_update9/10 was run
        try {
            query('DELETE FROM login_attempts WHERE email = (SELECT email FROM users WHERE user_id = :id)', ['id' => $reset['user_id']]);
        } catch (Throwable $ignore) {
        }

        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | LUNAR</title>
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
                <h2>NEW PASSWORD</h2>
                <p>Choose a new password for your account.</p>
            </div>

            <?php if ($done): ?>
                <div class="success-message">Your password was changed. You can now log in.</div>
                <a href="login.php" class="login-submit" style="display:flex;justify-content:center;align-items:center;gap:10px;text-decoration:none">LOG IN <i class="fas fa-arrow-right"></i></a>
            <?php elseif (!$reset): ?>
                <div class="error-message">This reset link is not valid or has expired.</div>
                <a href="forgot-password.php" class="login-submit" style="display:flex;justify-content:center;align-items:center;gap:10px;text-decoration:none">GET A NEW LINK <i class="fas fa-arrow-right"></i></a>
            <?php else: ?>
                <?php if ($error !== ''): ?>
                    <div class="error-message"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form action="reset-password.php" method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="input-group">
                        <label for="password">NEW PASSWORD</label>
                        <div class="input-box">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="At least 8 characters" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="confirm_password">CONFIRM PASSWORD</label>
                        <div class="input-box">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Type it again" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <button type="submit" class="login-submit">CHANGE PASSWORD <i class="fas fa-arrow-right"></i></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="../assets/js/mobile.js"></script>
</body>
</html>

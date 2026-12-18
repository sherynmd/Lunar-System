<?php

require_once dirname(__DIR__) . '/includes/UserRepository.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/login_guard.php';

$repository = new UserRepository();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $locked = loginLockedMinutes($email);

    if ($locked) {
        $error = "Too many wrong attempts. Please try again in $locked minute(s).";
        $user = null;
    } else {
        $user = $repository->findByEmail($email);
    }

    if ($user && $repository->verifyPassword($user, $password)) {

        loginSucceeded($email);
        loginUser($user);

        if ($user['role'] === 'admin') {
            header('Location: admin_dashboard.php');
            exit;
        }

        if ($user['role'] === 'staff') {
            header('Location: pos.php');
            exit;
        }

        if ($user['role'] === 'customer') {
            header('Location: homepage.php');
            exit;
        }

        $error = 'Your account role is not recognized.';

    } elseif (!$locked) {
        loginFailed($email);
        $error = 'Invalid email address or password.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | LUNAR</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../css/login.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
</head>

<body>

    <div class="login-page">

        <!-- BACKGROUND OVERLAY -->
        <div class="background-overlay"></div>

        <!-- BACK TO LANDING PAGE -->
        <a href="landingpage.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            BACK TO HOME
        </a>

        <!-- LOGIN CONTAINER -->
        <div class="login-container">

            <!-- BRANDING -->
            <div class="login-brand">

                <img src="../assets/img/logo.png" alt="Lunar Logo">

                <h1>LUN<span>AR</span></h1>

                <p>RESTO • CAFÉ • BAR</p>

                <div class="brand-line"></div>

                <h2>YOUR NIGHT<br>STARTS HERE.</h2>

                <p class="brand-description">
                    Great food, unforgettable moments,
                    and nights worth remembering.
                </p>

            </div>


            <!-- LOGIN FORM -->
            <div class="login-card">

                <div class="form-heading">

                    <p class="eyebrow">WELCOME BACK</p>

                    <h2>LOG IN</h2>

                    <p>Enter your account details to continue.</p>

                </div>

                <?php if ($error !== ''): ?>
    <div class="error-message">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['registered'])): ?>
    <div class="success-message">
        Account created successfully! You can now log in.
    </div>
<?php endif; ?>

                <form action="login.php" method="POST">

                    <!-- EMAIL -->
                    <div class="input-group">

                        <label for="email">EMAIL ADDRESS</label>

                        <div class="input-box">
                            <i class="fas fa-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email address"
                                required
                                autocomplete="email"
                            >
                        </div>

                    </div>


                    <!-- PASSWORD -->
                    <div class="input-group">

                        <div class="password-label">
                            <label for="password">PASSWORD</label>

                            <a href="forgot-password.php">
                                Forgot Password?
                            </a>
                        </div>

                        <div class="input-box">
                            <i class="fas fa-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Show password"
                            >
                                <i class="fas fa-eye"></i>
                            </button>

                        </div>

                    </div>


                    <!-- REMEMBER ME -->
                    <div class="form-options">

                        <label class="remember-me">
                            <input type="checkbox" name="remember">
                            <span>Remember me</span>
                        </label>

                    </div>


                    <!-- LOGIN BUTTON -->
                    <button type="submit" class="login-submit">
                        LOG IN
                        <i class="fas fa-arrow-right"></i>
                    </button>

                </form>


                <!-- REGISTER LINK -->
                <div class="signup-link">
                    Don't have an account?
                    <a href="signup.php">Create an account</a>
                </div>

                <div class="divider">
                    <span></span>
                    <p>OR</p>
                    <span></span>
                </div>

                <a href="landingpage.php" class="guest-link">
                    <i class="fas fa-house"></i>
                    Back to Lunar Homepage
                </a>

            </div>

        </div>


        <!-- FOOTER -->
        <footer class="login-footer">
            © 2026 LUNAR RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.<br><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a>
        </footer>

    </div>


    <!-- SHOW / HIDE PASSWORD -->
    <script>

        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        togglePassword.addEventListener('click', function () {

            const isPassword = password.type === 'password';

            password.type = isPassword ? 'text' : 'password';

            this.innerHTML = isPassword
                ? '<i class="fas fa-eye-slash"></i>'
                : '<i class="fas fa-eye"></i>';

            this.setAttribute(
                'aria-label',
                isPassword ? 'Hide password' : 'Show password'
            );

        });

    </script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

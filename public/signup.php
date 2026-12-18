<?php

require_once dirname(__DIR__) . '/includes/UserRepository.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$repository = new UserRepository();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $terms = $_POST['terms'] ?? '';

    if ($fullname === '') {
        $error = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^09[0-9]{9}$/', $phone)) {
        $error = 'Please enter a valid Philippine mobile number.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif ($terms !== 'accepted') {
        $error = 'Please agree to the Terms and Conditions.';
    } else {

        $created = $repository->createCustomer(
            $fullname,
            $email,
            $phone,
            $password
        );

        if ($created) {
            header('Location: login.php?registered=1');
            exit;
        } else {
            $error = 'This email address is already registered.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign Up | LUNAR</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../css/signup.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
</head>

<body>

    <div class="signup-page">

        <div class="background-overlay"></div>

        <!-- BACK BUTTON -->
        <a href="landingpage.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            BACK TO HOME
        </a>


        <div class="signup-container">

            <!-- BRANDING SIDE -->
            <div class="signup-brand">

                <img src="../assets/img/logo.png" alt="Lunar Logo">

                <h1>LUN<span>AR</span></h1>

                <p class="brand-subtitle">RESTO • CAFÉ • BAR</p>

                <div class="brand-line"></div>

                <h2>BE PART OF<br>THE EXPERIENCE.</h2>

                <p class="brand-description">
                    Create your account and get ready to enjoy
                    great food, exciting events, and unforgettable
                    nights at Lunar.
                </p>

                <div class="brand-note">
                    <i class="fas fa-moon"></i>
                    YOUR NIGHT STARTS HERE.
                </div>

            </div>

            <?php if ($error !== ''): ?>
    <div class="error-message">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

            <!-- SIGNUP FORM -->
            <div class="signup-card">

                <div class="form-heading">

                    <p class="eyebrow">JOIN THE LUNAR EXPERIENCE</p>

                    <h2>CREATE ACCOUNT</h2>

                    <p>Fill in your details to get started.</p>

                </div>


                <form action="signup.php" method="POST" id="signupForm">

                    <!-- FULL NAME -->
                    <div class="input-group">

                        <label for="fullname">FULL NAME</label>

                        <div class="input-box">
                            <i class="fas fa-user"></i>

                            <input
                                type="text"
                                id="fullname"
                                name="fullname"
                                placeholder="Enter your full name"
                                required
                                autocomplete="name"
                            >
                        </div>

                    </div>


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


                    <!-- PHONE NUMBER -->
                    <div class="input-group">

                        <label for="phone">PHONE NUMBER</label>

                        <div class="input-box">
                            <i class="fas fa-phone"></i>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="09XXXXXXXXX"
                                pattern="09[0-9]{9}"
                                maxlength="11"
                                required
                                autocomplete="tel"
                            >
                        </div>

                    </div>


                    <!-- PASSWORD -->
                    <div class="input-group">

                        <label for="password">PASSWORD</label>

                        <div class="input-box">
                            <i class="fas fa-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Create a password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                data-target="password"
                                aria-label="Show password"
                            >
                                <i class="fas fa-eye"></i>
                            </button>

                        </div>

                        <small class="input-hint">
                            Password must contain at least 8 characters.
                        </small>

                    </div>


                    <!-- CONFIRM PASSWORD -->
                    <div class="input-group">

                        <label for="confirm_password">CONFIRM PASSWORD</label>

                        <div class="input-box">
                            <i class="fas fa-lock"></i>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Re-enter your password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                data-target="confirm_password"
                                aria-label="Show password"
                            >
                                <i class="fas fa-eye"></i>
                            </button>

                        </div>

                    </div>


                    <!-- TERMS AND CONDITIONS -->
                    <div class="terms-group">

                        <label class="terms-label">

                            <input
                                type="checkbox"
                                id="terms"
                                name="terms"
                                value="accepted"
                                required
                            >

                            <span>
                                I agree to the
                                <a href="terms.php">Terms and Conditions</a>
                                and
                                <a href="privacy.php">Privacy Policy</a>.
                            </span>

                        </label>

                    </div>


                    <!-- SUBMIT BUTTON -->
                    <button type="submit" class="signup-submit">

                        CREATE ACCOUNT
                        <i class="fas fa-arrow-right"></i>

                    </button>

                </form>


                <!-- LOGIN LINK -->
                <div class="login-link">
                    Already have an account?
                    <a href="login.php">Log in</a>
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
        <footer class="signup-footer">
            © 2026 LUNAR RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.<br><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a>
        </footer>

    </div>


    <!-- SHOW / HIDE PASSWORD AND VALIDATION -->
    <script>

        // Show or hide password
        document.querySelectorAll('.toggle-password').forEach(button => {

            button.addEventListener('click', function () {

                const target = document.getElementById(
                    this.dataset.target
                );

                const isPassword = target.type === 'password';

                target.type = isPassword ? 'text' : 'password';

                this.innerHTML = isPassword
                    ? '<i class="fas fa-eye-slash"></i>'
                    : '<i class="fas fa-eye"></i>';

                this.setAttribute(
                    'aria-label',
                    isPassword ? 'Hide password' : 'Show password'
                );

            });

        });


        // Confirm password validation
        const signupForm = document.getElementById('signupForm');

        signupForm.addEventListener('submit', function(event) {

            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {

                event.preventDefault();

                alert('Passwords do not match. Please try again.');

                document.getElementById('confirm_password').focus();

            }

        });

    </script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

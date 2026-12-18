<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
// Customers come back here from PayMongo, or press "Pay now"
require_once dirname(__DIR__) . '/includes/payments.php';
requireCustomer();

$ref = $_POST['ref'] ?? $_GET['ref'] ?? '';

if (!is_string($ref) || !preg_match('/^[a-f0-9]{32}$/', $ref)) {
    header('Location: profile.php');
    exit;
}

$result = '';
$error = '';

try {
    if (isset($_POST['pay_now'])) {
        header('Location: ' . startCheckout($ref, $_SESSION['user_id']));
        exit;
    }

    // The payment is checked with PayMongo, never taken from the address bar
    $result = verifyCheckout($ref, $_SESSION['user_id']);

} catch (BookingError $problem) {
    $error = $problem->getMessage();
} catch (PDOException $problem) {
    error_log($problem->getMessage());
    $error = 'Your payment could not be checked. Please try again.';
}

$screens = [
    'paid' => ['Payment Received', 'Thank you! Your QR code is ready in My Profile.'],
    'unpaid' => ['Payment Not Completed', 'We have not received your payment yet. If you just paid, wait a moment and check again.'],
    'review' => ['Please Contact Our Staff', 'We received money that needs checking, for example because the booking was cancelled.'],
    'none' => ['Nothing to Pay', 'We found no open payment for this booking.']
];
[$title, $text] = $screens[$result] ?? ['Payment Not Checked', $error];

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>

<?php userNav('services'); ?>

<main class="profile-page">
    <section class="card result">
        <h2><?= e($title) ?></h2>
        <p><?= e($text) ?></p>

        <?php if ($result === 'unpaid' || $error !== ''): ?>
            <form method="POST" action="payment_return.php" class="inline-form">
                <input type="hidden" name="ref" value="<?= e($ref) ?>">
                <button type="submit" name="pay_now">Pay now</button>
            </form>
            <a class="check-link" href="payment_return.php?ref=<?= e($ref) ?>">Check again</a>
        <?php endif; ?>

        <p><a class="check-link" href="profile.php">Go to My Profile</a></p>
    </section>
</main>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

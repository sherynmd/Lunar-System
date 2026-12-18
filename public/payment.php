<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/payments.php';
requireCustomer();

// Reservation without a pre-order, sent from reservation.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['from_reservation'])) {
    unset($_SESSION['pending_order'], $_SESSION['confirmed_order']);

    $_SESSION['reservation_details'] = [
        'customer_name' => $_POST['customer_name'] ?? $_POST['fullname'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'reservation_date' => $_POST['reservation_date'] ?? '',
        'reservation_time' => $_POST['reservation_time'] ?? '',
        'table_number' => $_POST['table_number'] ?? '',
        'guests' => $_POST['guests'] ?? '',
        'notes' => $_POST['notes'] ?? ''
    ];
}

$reservation = $_SESSION['reservation_details'] ?? [];
$order = $_SESSION['confirmed_order'] ?? [];
$ticket = $_SESSION['ticket_order'] ?? [];

if (!$reservation && !$order && !$ticket) {
    header('Location: services.php');
    exit;
}

$total = (float)($order['total'] ?? 0) + (float)($ticket['total'] ?? 0);
$paymentSuccess = false;
$errors = [];

// Save everything when the customer submits
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_payment'])) {
    $paymentMethod = $_POST['payment_method'] ?? '';

    if (!in_array($paymentMethod, ['gcash', 'maya', 'card', 'cash'], true)) {
        $errors[] = 'Please select a valid payment method.';
    } else {
        try {
            $ids = saveCheckout($_SESSION['user_id'], $reservation, $order, $ticket, $paymentMethod);

            $_SESSION['receipt'] = [
                'ids' => $ids,
                'reservation' => $reservation,
                'order' => $order,
                'ticket' => $ticket,
                'payment_method' => $paymentMethod,
                'total' => $total
            ];

            unset(
                $_SESSION['reservation_details'], $_SESSION['pending_order'],
                $_SESSION['confirmed_order'], $_SESSION['ticket_order'],
                $_SESSION['confirmed_ticket_order'],
                $_SESSION['reservation_draft']
            );

            if ($paymentMethod !== 'cash' && $total > 0 && onlineReady()) {
                try {
                    header('Location: ' . startCheckout($ids['ref'], $_SESSION['user_id']));
                    exit;
                } catch (BookingError $problem) {
                    $_SESSION['payment_notice'] = $problem->getMessage() . ' Your booking is saved.';
                } catch (Throwable $problem) {
                    error_log($problem->getMessage());
                    $_SESSION['payment_notice'] = 'Online payment could not start. Try again from My Profile.';
                }
            }

            header('Location: receipt.php');
            exit;
        } catch (BookingError $problem) {
            $errors[] = $problem->getMessage();
        } catch (PDOException $problem) {
            error_log($problem->getMessage());
            $errors[] = 'Your booking could not be saved. Please try again.';
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Name and contact come from the ticket booking if there is no reservation
$contact = $reservation ?: $ticket;

// Format reservation date and time for display.
$dateDisplay = !empty($reservation['reservation_date'])
    ? date('F d, Y', strtotime($reservation['reservation_date']))
    : 'Not specified';

$timeDisplay = !empty($reservation['reservation_time'])
    ? date('h:i A', strtotime($reservation['reservation_time']))
    : 'Not specified';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lunar | Payment</title>

    <link rel="stylesheet" href="../css/payment.css?v=1">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('services'); ?>

<main class="payment-page">

    <section class="page-heading">
        <p class="eyebrow">ALMOST THERE</p>
        <h1>Complete Your <span>Payment</span></h1>
        <p>Review your reservation and select your preferred payment method.</p>
    </section>

    <?php if ($paymentSuccess): ?>

        <section class="payment-success">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>

            <p class="eyebrow">PAYMENT CONFIRMATION</p>
            <h2>Thank You!</h2>

            <p class="success-description">
                Your payment has been completed successfully.
                Thank you for choosing Lunar!
            </p>

            <div class="success-details">
                <p>
                    <strong>Payment Method:</strong>
                    <?= e(ucfirst($_SESSION['payment_details']['payment_method'])) ?>
                </p>

                <p>
                    <strong>Payment Status:</strong>
                    <span class="success-text">Payment Successful</span>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($_SESSION['payment_details']['payment_date']) ?>
                </p>
            </div>

    <a href="homepage.php" class="secondary-button">
        <i class="fas fa-house"></i>
        BACK TO HOME
    </a>
</div>
        </section>

    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="payment-layout">

            <!-- RESERVATION SUMMARY -->
            <section class="summary-card">
                <p class="eyebrow">YOUR DETAILS</p>
                <h2>Reservation Summary</h2>

                <div class="summary-item">
                    <span>Customer Name</span>
                    <strong><?= e($contact['customer_name'] ?? 'Not provided') ?></strong>
                </div>

                <div class="summary-item">
                    <span>Email Address</span>
                    <strong><?= e($contact['email'] ?? 'Not provided') ?></strong>
                </div>

                <div class="summary-item">
                    <span>Contact Number</span>
                    <strong><?= e($contact['phone'] ?? 'Not provided') ?></strong>
                </div>

                <div class="summary-item">
                    <span>Reservation Date</span>
                    <strong><?= e($dateDisplay) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Reservation Time</span>
                    <strong><?= e($timeDisplay) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Table Number</span>
                    <strong>
                        <?= !empty($reservation['table_number'])
                            ? e($reservation['table_number'])
                            : 'No table selected' ?>
                    </strong>
                </div>

                <div class="summary-item">
                    <span>Number of Guests</span>
                    <strong><?= e($reservation['guests'] ?? 'Not specified') ?></strong>
                </div>

                <?php if (!empty($reservation['notes'])): ?>
                    <div class="summary-item">
                        <span>Special Requests</span>
                        <strong><?= e($reservation['notes']) ?></strong>
                    </div>
                <?php endif; ?>

                <?php if (!empty($ticket)): ?>
                    <div class="summary-item">
                        <span>Event Tickets</span>
                        <strong>
                            <?= e($ticket['event_name']) ?> × <?= e($ticket['quantity']) ?>
                            (₱<?= number_format((float)$ticket['total'], 2) ?>)
                        </strong>
                    </div>
                <?php endif; ?>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span>
                        Total
                    </span>
                    <strong>₱<?= number_format($total, 2) ?></strong>
                </div>

                <?php if (empty($order) && empty($ticket)): ?>
                    <p class="summary-note">
                        No food pre-order was added. You can order when you arrive.
                    </p>
                <?php endif; ?>
            </section>

            <!-- PAYMENT OPTIONS -->
            <section class="payment-card">
                <p class="eyebrow">PAYMENT METHOD</p>
                <h2>Choose How to Pay</h2>

                <p class="payment-description">
                    Select your preferred payment method below.
                </p>

                <form method="POST" action="payment.php" id="paymentForm">

                    <div class="payment-options">

                        <label class="payment-option">
                            <input type="radio"
                                   name="payment_method"
                                   value="gcash"
                                   required>

                            <span class="payment-icon gcash">
                                <i class="fas fa-wallet"></i>
                            </span>

                            <span class="payment-info">
                                <strong>GCash</strong>
                                <small>Pay using GCash</small>
                            </span>

                            <i class="fas fa-chevron-right option-arrow"></i>
                        </label>

                        <label class="payment-option">
                            <input type="radio"
                                   name="payment_method"
                                   value="maya">

                            <span class="payment-icon maya">
                                <i class="fas fa-mobile-screen-button"></i>
                            </span>

                            <span class="payment-info">
                                <strong>Maya</strong>
                                <small>Pay using Maya</small>
                            </span>

                            <i class="fas fa-chevron-right option-arrow"></i>
                        </label>

                        <label class="payment-option">
                            <input type="radio"
                                   name="payment_method"
                                   value="card">

                            <span class="payment-icon card">
                                <i class="fas fa-credit-card"></i>
                            </span>

                            <span class="payment-info">
                                <strong>Credit / Debit Card</strong>
                                <small>Card payment</small>
                            </span>

                            <i class="fas fa-chevron-right option-arrow"></i>
                        </label>

                    </div>

                    <button type="submit"
                            name="complete_payment"
                            class="pay-button">
                        COMPLETE PAYMENT
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <p class="secure-note">
                        <i class="fas fa-lock"></i>
                        <?= onlineReady()
                            ? 'You will pay on PayMongo\'s secure page.'
                            : 'Staff will confirm your payment. No money is charged on this page.' ?>
                    </p>

                </form>
            </section>

        </div>

    <?php endif; ?>

</main>

<footer>
    <p>© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</p>
    <p><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></p>
</footer>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

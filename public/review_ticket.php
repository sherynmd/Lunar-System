<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
requireCustomer();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function peso($amount) {
    return '₱' . number_format((float)$amount, 2);
}

$error = '';
$order = $_SESSION['ticket_order'] ?? null;

// Process ticket order confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_ticket_order'])) {

    if (empty($_SESSION['ticket_order'])) {
        $error = 'Your ticket booking has expired. Please book your tickets again.';
    } else {

        // Save the confirmed ticket order separately from restaurant orders
        $_SESSION['confirmed_ticket_order'] = $_SESSION['ticket_order'];

        // Tickets only: clear any older reservation or food order
        unset($_SESSION['pending_order'], $_SESSION['confirmed_order'], $_SESSION['reservation_details']);

        // Redirect to payment
        header('Location: payment.php');
        exit;
    }
}

// If there is no ticket order, return to booking page
if (!$order && !$error) {
    header('Location: events.php');
    exit;
}

$eventName = $order['event_name'] ?? '';
$customerName = $order['customer_name'] ?? '';
$email = $order['email'] ?? '';
$phone = $order['phone'] ?? '';
$quantity = (int)($order['quantity'] ?? 0);
$ticketPrice = (float)($order['ticket_price'] ?? 0);
$total = (float)($order['total'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lunar | Review Ticket Order</title>

    <link rel="stylesheet" href="../css/review_ticket.css?v=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('events', ['cta' => ['BACK TO EVENTS','events.php']]); ?>

<main>

    <section class="page-hero">
        <p class="eyebrow">ALMOST READY FOR YOUR NIGHT</p>
        <h1>REVIEW YOUR <span>TICKET ORDER.</span></h1>
        <p>Check your booking information before proceeding to payment.</p>
    </section>

    <section class="review-section">

        <?php if ($error): ?>

            <div class="error-message">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($error) ?>
                <a href="ticket_booking.php">BOOK TICKETS AGAIN</a>
            </div>

        <?php else: ?>

            <div class="review-heading">
                <div>
                    <p class="eyebrow">TICKET BOOKING SUMMARY</p>
                    <h2>Check Your Details</h2>
                    <p>Please make sure your information is correct.</p>
                </div>

                <span class="step-label">
                    <i class="fa-solid fa-ticket"></i> FINAL REVIEW
                </span>
            </div>

            <!-- EVENT DETAILS -->
            <section class="review-card event-card">

                <div class="card-heading">
                    <span class="heading-icon">
                        <i class="fa-solid fa-calendar-star"></i>
                    </span>

                    <div>
                        <p class="eyebrow">SELECTED EVENT</p>
                        <h3><?= e($eventName) ?></h3>
                    </div>
                </div>

                <div class="event-detail">
                    <div>
                        <span>Event Name</span>
                        <strong><?= e($eventName) ?></strong>
                    </div>

                    <div>
                        <span>Ticket Type</span>
                        <strong>General Admission</strong>
                    </div>
                </div>

            </section>

            <!-- CUSTOMER DETAILS -->
            <section class="review-card">

                <div class="card-title">
                    <i class="fa-solid fa-user"></i>
                    <h3>Customer Information</h3>
                </div>

                <div class="details-grid">

                    <div class="detail-item">
                        <span>Full Name</span>
                        <strong><?= e($customerName) ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Email Address</span>
                        <strong><?= e($email) ?></strong>
                    </div>

                    <div class="detail-item">
                        <span>Contact Number</span>
                        <strong><?= e($phone) ?></strong>
                    </div>

                </div>

            </section>

            <!-- TICKET SUMMARY -->
            <section class="review-card">

                <div class="card-title">
                    <i class="fa-solid fa-ticket"></i>
                    <h3>Ticket Summary</h3>
                </div>

                <div class="ticket-table">

                    <div class="table-header">
                        <span>DESCRIPTION</span>
                        <span>PRICE</span>
                        <span>QUANTITY</span>
                        <span>SUBTOTAL</span>
                    </div>

                    <div class="table-row">
                        <span><?= e($eventName) ?></span>
                        <span><?= peso($ticketPrice) ?></span>
                        <span><?= e($quantity) ?></span>
                        <strong><?= peso($total) ?></strong>
                    </div>

                </div>

                <div class="total-summary">

                    <div>
                        <span>Total Tickets</span>
                        <strong><?= e($quantity) ?></strong>
                    </div>

                    <div>
                        <span>Price per Ticket</span>
                        <strong><?= peso($ticketPrice) ?></strong>
                    </div>

                    <div class="grand-total">
                        <span>Total Amount</span>
                        <strong><?= peso($total) ?></strong>
                    </div>

                </div>

            </section>

            <!-- NOTICE -->
            <div class="notice">
                <i class="fa-solid fa-circle-info"></i>

                <p>
                    <strong>Important:</strong>
                    Please review your ticket details carefully.
                    Your ticket booking will proceed to the payment page
                    after confirmation. Tickets are not yet issued at this stage.
                </p>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="review-actions">

                <a href="ticket_booking.php?event=<?= e($order['event_key'] ?? '') ?>"
                   class="secondary-button">
                    <i class="fa-solid fa-arrow-left"></i>
                    EDIT BOOKING
                </a>

                <form action="review_ticket.php" method="POST">
                    <button type="submit"
                            name="confirm_ticket_order"
                            value="1"
                            class="primary-button">
                        CONFIRM TICKET ORDER
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer class="site-footer">
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> LUNAR. ALL RIGHTS RESERVED.</span>
        <span><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></span><span>MADE FOR THE NIGHTS THAT MATTER.</span>
    </div>
</footer>

<script>
const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav-links');

if (menuButton && nav) {
    menuButton.addEventListener('click', () => {
        nav.classList.toggle('active');

        const icon = menuButton.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-xmark');
    });
}
</script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

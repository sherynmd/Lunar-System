<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
requireCustomer();

$menu = loadMenu();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function peso($amount) {
    return '₱' . number_format($amount, 2);
}

$error = '';
$confirmed = false;

// Receive order information from order.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

// Customer clicked Confirm Order
if (isset($_POST['confirm_order'])) {

    if (!isset($_SESSION['pending_order'])) {
        $error = 'Your order information has expired. Please create your order again.';
    } else {

        // Save the confirmed order
        $_SESSION['confirmed_order'] = $_SESSION['pending_order'];

        // Transfer reservation details to the payment session
        $_SESSION['reservation_details'] = [
            'customer_name' => $_SESSION['pending_order']['customer_name'],
            'email' => $_SESSION['pending_order']['email'],
            'phone' => $_SESSION['pending_order']['phone'],
            'reservation_date' => $_SESSION['pending_order']['reservation_date'],
            'reservation_time' => $_SESSION['pending_order']['reservation_time'],
            'table_number' => $_SESSION['pending_order']['table_number'],
            'guests' => $_SESSION['pending_order']['guests'],
            'notes' => $_SESSION['pending_order']['notes']
        ];

        // Go to payment page
        header('Location: payment.php');
        exit;
    }

    } else {
        $name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $date = $_POST['reservation_date'] ?? '';
        $time = $_POST['reservation_time'] ?? '';
        $table = trim($_POST['table_number'] ?? '');
        $guests = (int)($_POST['guests'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if (
            $name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $phone === '' ||
            $date === '' ||
            $time === '' ||
            $guests < 1
        ) {
            $error = 'Some reservation information is missing or invalid.';
        } else {
            try {
                checkReservation($table, $date, $time, $guests);
            } catch (BookingError $problem) {
                $error = $problem->getMessage();
            }

            $items = [];
            $total = 0;
            $itemCount = 0;

            foreach ($menu as $id => $product) {
                $quantity = max(0, min(50, (int)($_POST['quantity'][$id] ?? 0)));

                if ($quantity > 0) {
                    $subtotal = $product['price'] * $quantity;

                    $items[] = [
                        'id' => $id,
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'quantity' => $quantity,
                        'subtotal' => $subtotal
                    ];

                    $total += $subtotal;
                    $itemCount += $quantity;
                }
            }

            if ($error !== '') {
                unset($_SESSION['pending_order']);
            } elseif (empty($items)) {
                unset($_SESSION['pending_order']);
                $error = 'Your order is empty. Please select at least one item.';
            } else {
                $_SESSION['pending_order'] = [
                    'customer_name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'reservation_date' => $date,
                    'reservation_time' => $time,
                    'table_number' => $table,
                    'guests' => $guests,
                    'notes' => $notes,
                    'items' => $items,
                    'total' => $total,
                    'item_count' => $itemCount
                ];
            }
        }
    }
}

$order = $_SESSION['pending_order'] ?? null;

if (!$confirmed && !$order && !$error) {
    header('Location: order.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lunar | Review Your Order</title>

    <link rel="stylesheet" href="../css/revieworder.css?v=1">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('services'); ?>

<main>

    <section class="page-banner">
        <p class="eyebrow">SERVICE NO. 02</p>
        <h1>Review Your <span>Order</span></h1>
        <p>Make sure all your reservation and order details are correct.</p>
    </section>

    <?php if ($error): ?>

        <section class="review-container">
            <div class="alert"><?= e($error) ?></div>
            <a href="order.php?back=1" class="primary-button">BACK TO ORDER</a>
        </section>

    <?php else: ?>

        <section class="review-container">

            <div class="review-heading">
                <div>
                    <p class="eyebrow">ORDER SUMMARY</p>
                    <h2>Check Your Details</h2>
                    <p>Review your information before confirming.</p>
                </div>

                <span class="step-label">FINAL REVIEW</span>
            </div>

            <div class="review-card">
                <h3>Customer Information</h3>

                <div class="details-grid">
                    <div>
                        <span>Full Name</span>
                        <strong><?= e($order['customer_name']) ?></strong>
                    </div>

                    <div>
                        <span>Email Address</span>
                        <strong><?= e($order['email']) ?></strong>
                    </div>

                    <div>
                        <span>Contact Number</span>
                        <strong><?= e($order['phone']) ?></strong>
                    </div>
                </div>
            </div>

            <div class="review-card">
                <h3>Reservation Information</h3>

                <div class="details-grid">
                    <div>
                        <span>Reservation Date</span>
                        <strong><?= e($order['reservation_date']) ?></strong>
                    </div>

                    <div>
                        <span>Reservation Time</span>
                        <strong><?= e($order['reservation_time']) ?></strong>
                    </div>

                    <div>
                        <span>Table Number</span>
                        <strong><?= e($order['table_number'] ?: 'To be assigned') ?></strong>
                    </div>

                    <div>
                        <span>Number of Guests</span>
                        <strong><?= e($order['guests']) ?></strong>
                    </div>
                </div>
            </div>

            <div class="review-card">
                <h3>Food and Beverage Order</h3>

                <div class="order-table">
                    <div class="table-header">
                        <span>ITEM</span>
                        <span>PRICE</span>
                        <span>QTY.</span>
                        <span>SUBTOTAL</span>
                    </div>

                    <?php foreach ($order['items'] as $item): ?>
                        <div class="table-row">
                            <span><?= e($item['name']) ?></span>
                            <span><?= peso($item['price']) ?></span>
                            <span><?= e($item['quantity']) ?></span>
                            <strong><?= peso($item['subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-section">
                    <div>
                        <span>Total Items</span>
                        <strong><?= e($order['item_count']) ?></strong>
                    </div>

                    <div class="grand-total">
                        <span>Total Amount</span>
                        <strong><?= peso($order['total']) ?></strong>
                    </div>
                </div>
            </div>

            <?php if (!empty($order['notes'])): ?>
                <div class="review-card">
                    <h3>Special Requests</h3>
                    <p class="notes"><?= nl2br(e($order['notes'])) ?></p>
                </div>
            <?php endif; ?>

            <div class="notice">
                <strong>Please Note:</strong>
                Review your information carefully. Confirming this page
                does not process payment or guarantee a table reservation.
            </div>

            <div class="review-actions">
                <a href="order.php?back=1" class="secondary-button">
                    EDIT MY ORDER
                </a>

                <form action="revieworder.php" method="POST">
                    <button type="submit" name="confirm_order"
                            value="1" class="primary-button">
                        CONFIRM ORDER
                    </button>
                </form>
            </div>

        </section>

    <?php endif; ?>

</main>

<footer>
    <p>© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</p>
    <p><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></p>
</footer>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

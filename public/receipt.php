<?php
require_once dirname(__DIR__) . '/includes/payments.php';
requireCustomer();

$receipt = $_SESSION['receipt'] ?? null;

if (!$receipt) {
    header('Location: homepage.php');
    exit;
}

$ids = $receipt['ids'];
$ticket = $receipt['ticket'];
$order = $receipt['order'];
$reservation = $receipt['reservation'];
$contact = $reservation ?: $ticket;

$customerName = $contact['customer_name'] ?? 'Not provided';
$email = $contact['email'] ?? 'Not provided';
$phone = $contact['phone'] ?? 'Not provided';
$date = $reservation['reservation_date'] ?? 'Not booked';
$time = $reservation['reservation_time'] ?? 'Not booked';
$table = $reservation['table_number'] ?? '';
$guests = $reservation['guests'] ?? 'Not booked';
$notes = $reservation['notes'] ?? '';

$methodNames = [
    'gcash' => 'GCash',
    'maya' => 'Maya',
    'card' => 'Credit / Debit Card',
    'cash' => 'Pay at Restaurant'
];

$total = $receipt['total'];
$paymentMethod = $methodNames[$receipt['payment_method']] ?? 'Not specified';

// Read the current payment state from the database
$qrCodes = [];
$statuses = [];

foreach (['food' => 'food_order_id', 'ticket' => 'ticket_order_id'] as $type => $column) {
    if (empty($ids[$type])) continue;

    $payment = orderPayment($column, $ids[$type]);
    if ($payment) $statuses[] = $payment['status'];

    $row = qrRecord($type, $ids[$type]);
    if ($row && $row['qr_status'] === 'unused') {
        $qrCodes[] = ['type' => $type, 'id' => $ids[$type], 'code' => $row['code']];
    }
}

$canPayOnline = false;

if ($total <= 0) {
    $paymentStatus = 'No payment due';
} elseif (in_array('failed', $statuses, true)) {
    $paymentStatus = 'Cancelled';
} elseif (in_array('pending', $statuses, true)) {
    $canPayOnline = $receipt['payment_method'] !== 'cash' && onlineReady() && !empty($ids['ref']);
    $paymentStatus = $canPayOnline ? 'Waiting for online payment' : 'Pending staff confirmation';
} else {
    $paymentStatus = 'Paid';
}

$notice = $_SESSION['payment_notice'] ?? '';
unset($_SESSION['payment_notice']);
$items = $order['items'] ?? [];

$codes = [];
foreach (['reservation' => 'RES', 'food' => 'ORD', 'ticket' => 'TKT'] as $key => $prefix) {
    if ($ids[$key]) {
        $codes[] = makeCode($prefix, $ids[$key]);
    }
}
$receiptNumber = implode(' / ', $codes);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt | Lunar</title>

    <link rel="stylesheet" href="../css/receipt.css?v=1">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
</head>

<body>

<div class="receipt-container">

    <div class="receipt-header">
        <h1>LUNAR</h1>
        <p>RESTO, CAFÉ AND BAR</p>
        <span class="header-line"></span>
        <h2>OFFICIAL RECEIPT</h2>
        <p class="receipt-subtitle">Thank you for choosing Lunar!</p>
    </div>

    <div class="success-message">
        <i class="fa-solid fa-circle-check"></i>
        <div>
            <h3>Booking Details Received</h3>
            <p>This is your reservation and payment summary.</p>
        </div>
    </div>

    <?php if ($notice): ?>
        <p class="payment-notice" role="alert"><?= htmlspecialchars($notice) ?></p>
    <?php endif; ?>

    <div class="receipt-number">
        <span>Receipt No.</span>
        <strong><?php echo htmlspecialchars($receiptNumber); ?></strong>
    </div>

    <div class="section">
        <h3>Customer Information</h3>

        <div class="detail-row">
            <span>Full Name</span>
            <strong><?php echo htmlspecialchars($customerName); ?></strong>
        </div>

        <div class="detail-row">
            <span>Email Address</span>
            <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>

        <div class="detail-row">
            <span>Phone Number</span>
            <strong><?php echo htmlspecialchars($phone); ?></strong>
        </div>
    </div>

    <div class="section">
        <h3>Reservation Details</h3>

        <div class="detail-row">
            <span>Reservation Date</span>
            <strong><?php echo htmlspecialchars($date); ?></strong>
        </div>

        <div class="detail-row">
            <span>Reservation Time</span>
            <strong><?php echo htmlspecialchars($time); ?></strong>
        </div>

        <div class="detail-row">
            <span>Number of Guests</span>
            <strong><?php echo htmlspecialchars((string)$guests); ?></strong>
        </div>

        <div class="detail-row">
            <span>Table Number</span>
            <strong>
                <?php echo $table !== '' ? htmlspecialchars((string)$table) : 'Not selected'; ?>
            </strong>
        </div>

        <?php if (!empty($notes)): ?>
            <div class="detail-row">
                <span>Special Requests</span>
                <strong><?php echo htmlspecialchars($notes); ?></strong>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($items)): ?>
    <div class="section">
        <h3>Pre-Ordered Items</h3>

        <?php foreach ($items as $item): ?>
            <?php
                $itemName = $item['name'] ?? $item['item_name'] ?? 'Item';
                $quantity = $item['quantity'] ?? 1;
                $price = $item['price'] ?? 0;
                $subtotal = $item['subtotal'] ?? ($price * $quantity);
            ?>

            <div class="detail-row">
                <span>
                    <?php echo htmlspecialchars($itemName); ?>
                    × <?php echo htmlspecialchars((string)$quantity); ?>
                </span>
                <strong>₱<?php echo number_format((float)$subtotal, 2); ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($ticket)): ?>
    <div class="section">
        <h3>Event Tickets</h3>

        <div class="detail-row">
            <span><?php echo htmlspecialchars($ticket['event_name']); ?>
                × <?php echo (int)$ticket['quantity']; ?></span>
            <strong>₱<?php echo number_format((float)$ticket['total'], 2); ?></strong>
        </div>

        <div class="detail-row">
            <span>Ticket Code</span>
            <strong><?php echo htmlspecialchars(makeCode('TKT', $ids['ticket'])); ?></strong>
        </div>
    </div>
    <?php endif; ?>

    <div class="payment-section">
        <h3>Payment Summary</h3>

        <div class="detail-row">
            <span>Payment Method</span>
            <strong><?php echo htmlspecialchars($paymentMethod); ?></strong>
        </div>

        <div class="detail-row">
            <span>Payment Status</span>
            <strong class="payment-status">
                <?php echo htmlspecialchars($paymentStatus); ?>
            </strong>
        </div>

        <div class="total-row">
            <span>Total Amount</span>
            <strong>₱<?php echo number_format((float)$total, 2); ?></strong>
        </div>
    </div>

    <?php if ($canPayOnline): ?>
        <div class="online-pay">
            <form method="POST" action="payment_return.php">
                <input type="hidden" name="ref" value="<?= htmlspecialchars($ids['ref']) ?>">
                <button type="submit" name="pay_now" class="print-btn">Pay Online Now</button>
            </form>
            <a href="payment_return.php?ref=<?= htmlspecialchars($ids['ref']) ?>">I already paid: check payment</a>
        </div>
    <?php endif; ?>

    <?php foreach ($qrCodes as $qr): ?>
        <div class="qr-box">
            <h3>Your QR Code: <?= htmlspecialchars($qr['code']) ?></h3>
            <img src="qr.php?type=<?= $qr['type'] ?>&amp;id=<?= (int)$qr['id'] ?>"
                 width="240" height="240" alt="QR code for <?= htmlspecialchars($qr['code']) ?>">
            <p>Show this to our staff. It works only once.</p>
        </div>
    <?php endforeach; ?>

    <div class="receipt-footer">
        <h3>We look forward to seeing you!</h3>
        <p>Thank you for dining with Lunar.</p>
        <p class="footer-note">Please present this receipt when you arrive.</p>
    </div>

    <div class="receipt-actions">
        <button onclick="window.print()" class="print-btn">
            <i class="fa-solid fa-print"></i> Print Receipt
        </button>

        <a href="homepage.php" class="home-btn">
            <i class="fa-solid fa-house"></i> Back to Home
        </a>
    </div>

</div>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

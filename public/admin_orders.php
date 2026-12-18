<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$message = '';
$messageType = '';

// Check an online payment, or record a refund
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['check_online']) || isset($_POST['mark_refunded']))) {
    $orderId = codeToId('ORD', $_POST['order_id'] ?? '');
    $messageType = 'success';

    if (isset($_POST['mark_refunded'])) {
        $changed = query(
            "UPDATE payments SET status = 'refunded'
             WHERE food_order_id = :id AND status = 'confirmed'
               AND EXISTS (SELECT 1 FROM food_orders f
                           WHERE f.food_order_id = payments.food_order_id AND f.status = 'cancelled')",
            ['id' => $orderId]
        )->rowCount();
        $message = $changed ? 'Refund recorded.' : 'There is nothing to refund.';
    } else {
        try {
            $results = [
                'paid' => 'PayMongo shows this order as paid.',
                'unpaid' => 'PayMongo has not received the payment yet.',
                'review' => 'Money was received but needs checking in your PayMongo dashboard.',
                'none' => 'There is no online payment to check.'
            ];
            $message = $results[syncPayment('food_order_id', $orderId)];
        } catch (BookingError $e) {
            $message = 'PayMongo could not be reached. Try again later.';
            $messageType = 'error';
        }
    }

    $_SESSION['order_message'] = $message;
    $_SESSION['order_message_type'] = $messageType;

    header('Location: admin_orders.php');
    exit;
}

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $orderId = codeToId('ORD', $_POST['order_id'] ?? '');
    $newStatus = trim($_POST['new_status'] ?? '');
    $messageType = 'error';

    if (!in_array($newStatus, ['Preparing', 'Ready', 'Completed', 'Cancelled'], true)) {
        $message = 'Invalid order status.';
    } else {
        try {
            if ($newStatus === 'Cancelled') {
                // Record any online payment first, so a refund is not missed
                try {
                    syncPayment('food_order_id', $orderId);
                } catch (BookingError $e) {
                    error_log($e->getMessage());
                }
            }

            $before = orderPayment('food_order_id', $orderId);

            transaction(function () use ($orderId, $newStatus) {
                $current = query(
                    'SELECT status FROM food_orders WHERE food_order_id = :id FOR UPDATE',
                    ['id' => $orderId]
                )->fetchColumn();

                if ($current === false) {
                    throw new BookingError('Order not found.');
                }
                if (in_array($current, ['completed', 'cancelled'], true)) {
                    throw new BookingError('Completed or cancelled orders cannot be updated.');
                }

                if ($newStatus === 'Cancelled') {
                    query(
                        "UPDATE payments SET status = 'failed'
                         WHERE food_order_id = :id AND status = 'pending'",
                        ['id' => $orderId]
                    );
                    query(
                        "UPDATE qr_codes SET status = 'cancelled' WHERE food_order_id = :id",
                        ['id' => $orderId]
                    );
                } else {
                    // Moving an order forward means staff received the payment
                    confirmPayment('food_order_id', $orderId);
                }

                if ($newStatus === 'Completed') {
                    deductStock($orderId);
                    query(
                        "UPDATE qr_codes SET status = 'used', scanned_at = NOW(), scanned_by = :user_id
                         WHERE food_order_id = :id AND status = 'unused'",
                        ['user_id' => $_SESSION['user_id'], 'id' => $orderId]
                    );
                }

                query(
                    'UPDATE food_orders SET status = :status WHERE food_order_id = :id',
                    ['status' => strtolower($newStatus), 'id' => $orderId]
                );
            });

            notifyBooking('food', $orderId, strtolower($newStatus));
            $message = 'Order status updated successfully.';
            $messageType = 'success';

            if ($newStatus === 'Cancelled') {
                closeCheckout('food_order_id', $orderId);
            } elseif ($newStatus !== 'Completed') {
                if ($before && $before['status'] === 'pending') {
                    // Paid at the restaurant: do not let it be paid again online
                    closeCheckout('food_order_id', $orderId);
                }

                $row = qrRecord('food', $orderId);
                if ($row && !$row['emailed_at']) {
                    $message .= emailNote(emailQr('food', $orderId));
                }
            }
        } catch (BookingError $e) {
            $message = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'The change could not be saved.';
        }
    }

    $_SESSION['order_message'] = $message;
    $_SESSION['order_message_type'] = $messageType;

    header('Location: admin_orders.php');
    exit;
}

$orders = [];

foreach (query('SELECT * FROM food_orders ORDER BY food_order_id DESC')->fetchAll() as $row) {
    $items = query(
        'SELECT m.item_name AS name, o.quantity, o.unit_price AS price
         FROM food_order_items o
         JOIN menu_items m ON m.menu_item_id = o.menu_item_id
         WHERE o.food_order_id = :id',
        ['id' => $row['food_order_id']]
    )->fetchAll();

    $total = 0;
    foreach ($items as $item) {
        $total += $item['quantity'] * $item['price'];
    }

    $payment = orderPayment('food_order_id', $row['food_order_id']);
    $paid = $payment && $payment['status'] === 'confirmed';

    if ($paid && $row['status'] === 'cancelled') {
        $paymentLabel = 'Refund needed';
    } elseif ($payment && $payment['payment_method'] === 'later' && $payment['status'] === 'pending') {
        $paymentLabel = 'On tab (unpaid)';
    } elseif ($paid) {
        $paymentLabel = $payment['gateway_session'] ? 'Paid online' : 'Paid';
    } elseif ($payment && $payment['status'] === 'refunded') {
        $paymentLabel = 'Refunded';
    } else {
        $paymentLabel = 'Not paid';
    }

    $orders[] = [
        'payment_label' => $paymentLabel,
        'can_check' => $payment && $payment['status'] === 'pending' && $payment['gateway_session'],
        'id' => makeCode('ORD', $row['food_order_id']),
        'fullname' => $row['contact_name'],
        'email' => $row['contact_email'],
        'order_type' => ($row['source'] ?? 'online') === 'pos' ? 'POS Sale' : ($row['reservation_id'] ? 'Reservation Pre-order' : 'Regular Pre-order'),
        'event_name' => $row['pickup_at'] ? date('M d, Y h:i A', strtotime($row['pickup_at'])) : 'N/A',
        'items' => $items,
        'total' => $total,
        'status' => ucfirst($row['status']),
        'created_at' => $row['created_at']
    ];
}

// Display message after redirect
if (isset($_SESSION['order_message'])) {
    $message = $_SESSION['order_message'];
    $messageType = $_SESSION['order_message_type'] ?? 'success';

    unset($_SESSION['order_message'], $_SESSION['order_message_type']);
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$filteredOrders = array_filter($orders, function ($order) use ($search, $statusFilter) {
    $matchesSearch =
        $search === '' ||
        stripos($order['id'], $search) !== false ||
        stripos($order['fullname'], $search) !== false ||
        stripos($order['email'], $search) !== false ||
        stripos($order['event_name'], $search) !== false;

    $matchesStatus =
        $statusFilter === 'all' ||
        strtolower($order['status']) === strtolower($statusFilter);

    return $matchesSearch && $matchesStatus;
});

// Summary counts
$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Pending'));
$preparingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Preparing'));
$completedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Completed'));

function getOrderItemsText($items)
{
    $result = [];

    foreach ($items as $item) {
        $result[] = $item['name'] . ' x' . $item['quantity'];
    }

    return implode(', ', $result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management | Lunar Admin</title>

    <link rel="stylesheet" href="../css/admin/admin_orders.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <h2><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:80px;width:auto;display:block;margin:0 auto"></h2>
            <span>ADMIN PANEL</span>
        </div>

        <?php include dirname(__DIR__) . '/includes/admin_nav.php'; ?>

        <div class="sidebar-bottom">
            <a href="admin_logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <h2>Order Management</h2>
                <p>Manage customer food and beverage pre-orders.</p>
            </div>

            <div class="admin-profile">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($_SESSION['fullname'] ?? 'Administrator') ?></span>
            </div>

        </header>

        <section class="page-content">

            <div class="page-heading">
                <div>
                    <h1>Customer Orders</h1>
                    <p>View orders and monitor their preparation and fulfillment.</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- STATISTICS -->
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </div>
                    <div>
                        <p>Total Orders</p>
                        <h2><?= $totalOrders ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <p>Pending Orders</p>
                        <h2><?= $pendingOrders ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-kitchen-set"></i>
                    </div>
                    <div>
                        <p>Preparing Orders</p>
                        <h2><?= $preparingOrders ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <p>Completed Orders</p>
                        <h2><?= $completedOrders ?></h2>
                    </div>
                </div>

            </div>

            <!-- ORDER STATUS GUIDE -->
            <section class="status-guide">

                <div class="guide-heading">
                    <i class="fa-solid fa-list-check"></i>
                    <div>
                        <h2>Order Status Guide</h2>
                        <p>Use these statuses to track each customer's order.</p>
                    </div>
                </div>

                <div class="guide-items">
                    <div>
                        <span class="status-badge pending">Pending</span>
                        <small>Waiting to be processed</small>
                    </div>

                    <div>
                        <span class="status-badge preparing">Preparing</span>
                        <small>Being prepared by staff</small>
                    </div>

                    <div>
                        <span class="status-badge ready">Ready</span>
                        <small>Ready for customer pickup or service</small>
                    </div>

                    <div>
                        <span class="status-badge completed">Completed</span>
                        <small>Order has been fulfilled</small>
                    </div>

                </div>

            </section>

            <!-- ORDER RECORDS -->
            <section class="order-section">

                <div class="section-header">
                    <div>
                        <h2>Order Records</h2>
                        <p>List of customer food and beverage orders.</p>
                    </div>
                </div>

                <form method="GET" class="filter-form">

                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search customer, event, or order code..."
                            value="<?= htmlspecialchars($search) ?>"
                        >
                    </div>

                    <select name="status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Preparing" <?= $statusFilter === 'Preparing' ? 'selected' : '' ?>>Preparing</option>
                        <option value="Ready" <?= $statusFilter === 'Ready' ? 'selected' : '' ?>>Ready</option>
                        <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>

                    <button type="submit" class="filter-btn">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>

                </form>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Order Code</th>
                                <th>Customer</th>
                                <th>Order Type</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Update Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($filteredOrders)): ?>

                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fa-solid fa-bag-shopping"></i>
                                        <p>No order records found.</p>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredOrders as $order): ?>

                                    <tr>
                                        <td class="order-code">
                                            <?= htmlspecialchars($order['id']) ?>
                                        </td>

                                        <td>
                                            <strong><?= htmlspecialchars($order['fullname']) ?></strong>
                                            <small><?= htmlspecialchars($order['email']) ?></small>
                                        </td>

                                        <td>
                                            <strong><?= htmlspecialchars($order['order_type']) ?></strong>
                                            <small><?= htmlspecialchars($order['event_name']) ?></small>
                                        </td>

                                        <td class="items-cell">
                                            <?= htmlspecialchars(getOrderItemsText($order['items'])) ?>
                                        </td>

                                        <td class="order-total">
                                            ₱<?= number_format((float)$order['total'], 2) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= strtolower($order['status']) ?>">
                                                <?= htmlspecialchars($order['status']) ?>
                                            </span>
                                            <small class="payment-label"><?= htmlspecialchars($order['payment_label']) ?></small>
                                            <?php if ($order['can_check'] || $order['payment_label'] === 'Refund needed'): ?>
                                                <form method="POST" class="mini-form">
                                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['id']) ?>">
                                                    <?php if ($order['can_check']): ?>
                                                        <button type="submit" name="check_online">Check PayMongo</button>
                                                    <?php else: ?>
                                                        <button type="submit" name="mark_refunded"
                                                                onclick="return confirm('Have you refunded this customer?');">Mark refunded</button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if (!in_array($order['status'], ['Completed', 'Cancelled'], true)): ?>

                                                <form method="POST" class="update-form">

                                                    <input
                                                        type="hidden"
                                                        name="order_id"
                                                        value="<?= htmlspecialchars($order['id']) ?>"
                                                    >

                                                    <select name="new_status" required>
                                                        <?php if ($order['status'] === 'Pending'): ?>
                                                            <option value="Preparing">Payment received: Prepare</option>
                                                            <option value="Cancelled">Cancel</option>
                                                        <?php elseif ($order['status'] === 'Preparing'): ?>
                                                            <option value="Ready">Ready</option>
                                                            <option value="Cancelled">Cancel</option>
                                                        <?php elseif ($order['status'] === 'Ready'): ?>
                                                            <option value="Completed">Completed</option>
                                                            <option value="Cancelled">Cancel</option>
                                                        <?php endif; ?>
                                                    </select>

                                                    <button type="submit" name="update_order" title="Update order">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span class="final-status">No further action</span>

                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <p class="table-note">
                    Orders are saved in the database. Choose "Payment received" only after you have the payment.
                </p>

            </section>

        </section>

    </main>

</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
}
</script>

<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

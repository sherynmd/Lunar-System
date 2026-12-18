<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$message = '';
$messageType = '';

// Confirm payment, cancel, or verify a ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageType = 'error';

    try {
        if (isset($_POST['check_online'])) {
            $results = [
                'paid' => 'PayMongo shows this booking as paid.',
                'unpaid' => 'PayMongo has not received the payment yet.',
                'review' => 'Money was received but needs checking in your PayMongo dashboard.',
                'none' => 'There is no online payment to check.'
            ];
            $message = $results[syncPayment('ticket_order_id', codeToId('TKT', $_POST['ticket_id'] ?? ''))];
            $messageType = 'success';

        } elseif (isset($_POST['mark_refunded'])) {
            $changed = query(
                "UPDATE payments SET status = 'refunded'
                 WHERE ticket_order_id = :id AND status = 'confirmed'
                   AND EXISTS (SELECT 1 FROM ticket_orders t
                               WHERE t.ticket_order_id = payments.ticket_order_id AND t.status = 'cancelled')",
                ['id' => codeToId('TKT', $_POST['ticket_id'] ?? '')]
            )->rowCount();
            $message = $changed ? 'Refund recorded.' : 'There is nothing to refund.';
            $messageType = 'success';

        } elseif (isset($_POST['confirm_payment']) || isset($_POST['cancel_ticket'])) {
            $orderId = codeToId('TKT', $_POST['ticket_id'] ?? '');
            $confirm = isset($_POST['confirm_payment']);

            if (!$confirm) {
                // Never cancel a booking that was already paid online
                try {
                    syncPayment('ticket_order_id', $orderId);
                } catch (BookingError $e) {
                    error_log($e->getMessage());
                }
            }

            transaction(function () use ($orderId, $confirm) {
                $status = query(
                    'SELECT status FROM ticket_orders WHERE ticket_order_id = :id FOR UPDATE',
                    ['id' => $orderId]
                )->fetchColumn();

                if ($status !== 'pending') {
                    throw new BookingError('Only pending bookings can be changed.');
                }

                if ($confirm) {
                    confirmPayment('ticket_order_id', $orderId);
                } else {
                    query(
                        "UPDATE payments SET status = 'failed'
                         WHERE ticket_order_id = :id AND status = 'pending'",
                        ['id' => $orderId]
                    );
                }

                query(
                    'UPDATE ticket_orders SET status = :status WHERE ticket_order_id = :id',
                    ['status' => $confirm ? 'paid' : 'cancelled', 'id' => $orderId]
                );
            });

            if (!$confirm) {
                notifyBooking('ticket', $orderId, 'cancelled');
            }

            $message = $confirm ? 'Payment confirmed. The ticket is now valid.' : 'Booking cancelled.';
            $messageType = 'success';

            if ($confirm) {
                // Paid at the restaurant: do not let it be paid again online
                closeCheckout('ticket_order_id', $orderId);
                $message .= emailNote(emailQr('ticket', $orderId));
            } else {
                closeCheckout('ticket_order_id', $orderId);
            }

        } elseif (isset($_POST['verify_ticket'])) {
            $orderId = codeToId('TKT', $_POST['ticket_code'] ?? '');
            $row = query(
                'SELECT t.status, e.status AS event_status, q.status AS qr_status
                 FROM ticket_orders t
                 JOIN events e ON e.event_id = t.event_id
                 LEFT JOIN qr_codes q ON q.ticket_order_id = t.ticket_order_id
                 WHERE t.ticket_order_id = :id',
                ['id' => $orderId]
            )->fetch();

            if (!$row) {
                $message = 'Ticket code not found. Please check the reference code.';
            } elseif ($row['status'] === 'cancelled' || $row['event_status'] === 'cancelled') {
                $message = 'This ticket is not valid for entry.';
            } elseif ($row['qr_status'] === null) {
                $message = 'This ticket cannot be verified because payment is not complete.';
            } else {
                // Only one request can change "unused" to "used"
                $used = query(
                    "UPDATE qr_codes SET status = 'used', scanned_at = NOW(), scanned_by = :user_id
                     WHERE ticket_order_id = :id AND status = 'unused'",
                    ['user_id' => $_SESSION['user_id'], 'id' => $orderId]
                )->rowCount();

                if ($used) {
                    query(
                        "UPDATE ticket_orders SET status = 'fulfilled' WHERE ticket_order_id = :id",
                        ['id' => $orderId]
                    );
                    notifyBooking('ticket', $orderId, 'fulfilled');
                    $message = 'Ticket verified successfully. The ticket is now marked as used.';
                    $messageType = 'success';
                } else {
                    $message = 'This ticket has already been used.';
                }
            }
        }
    } catch (BookingError $e) {
        $message = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $message = 'The change could not be saved.';
    }

    $_SESSION['ticket_message'] = $message;
    $_SESSION['ticket_message_type'] = $messageType;

    header('Location: admin_tickets.php');
    exit;
}

$tickets = [];
$rows = query(
    'SELECT t.*, e.event_name, q.status AS qr_status, p.status AS payment_status, p.gateway_session
     FROM ticket_orders t
     JOIN events e ON e.event_id = t.event_id
     LEFT JOIN qr_codes q ON q.ticket_order_id = t.ticket_order_id
     LEFT JOIN payments p ON p.ticket_order_id = t.ticket_order_id
     ORDER BY t.ticket_order_id DESC'
);

foreach ($rows as $row) {
    if ($row['status'] === 'cancelled') {
        $status = 'Cancelled';
    } elseif ($row['qr_status'] === 'used') {
        $status = 'Used';
    } elseif ($row['qr_status'] === 'unused') {
        $status = 'Valid';
    } else {
        $status = 'Pending';
    }

    $tickets[] = [
        'id' => makeCode('TKT', $row['ticket_order_id']),
        'fullname' => $row['contact_name'],
        'email' => $row['contact_email'],
        'event_name' => $row['event_name'],
        'ticket_type' => 'General Admission',
        'quantity' => $row['quantity'],
        'amount' => $row['quantity'] * $row['unit_price'],
        'payment_status' => $row['payment_status'] === 'confirmed' ? 'Paid' : ucfirst($row['payment_status'] ?? 'pending'),
        'online' => (bool)$row['gateway_session'],
        'refund_due' => $row['status'] === 'cancelled' && $row['payment_status'] === 'confirmed',
        'status' => $status,
        'created_at' => $row['created_at']
    ];
}

// Display message after redirect
if (isset($_SESSION['ticket_message'])) {
    $message = $_SESSION['ticket_message'];
    $messageType = $_SESSION['ticket_message_type'] ?? 'success';

    unset($_SESSION['ticket_message'], $_SESSION['ticket_message_type']);
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$filteredTickets = array_filter($tickets, function ($ticket) use ($search, $statusFilter) {
    $matchesSearch =
        $search === '' ||
        stripos($ticket['id'], $search) !== false ||
        stripos($ticket['fullname'], $search) !== false ||
        stripos($ticket['email'], $search) !== false ||
        stripos($ticket['event_name'], $search) !== false;

    $matchesStatus =
        $statusFilter === 'all' ||
        strtolower($ticket['status']) === strtolower($statusFilter);

    return $matchesSearch && $matchesStatus;
});

// Summary counts
$totalTickets = count($tickets);
$validTickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Valid'));
$usedTickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Used'));
$pendingTickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Pending'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Management | Lunar Admin</title>
    <link rel="stylesheet" href="../css/admin/admin_tickets.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>

<div class="admin-layout">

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

    <main class="main-content">

        <header class="topbar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <h2>Ticket Management</h2>
                <p>Manage event tickets and verify customer entry.</p>
            </div>

            <div class="admin-profile">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($_SESSION['fullname'] ?? 'Administrator') ?></span>
            </div>
        </header>

        <section class="page-content">

            <div class="page-heading">
                <div>
                    <h1>Event Tickets</h1>
                    <p>View ticket bookings and check their verification status.</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                    <div>
                        <p>Total Tickets</p>
                        <h2><?= $totalTickets ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <p>Valid Tickets</p>
                        <h2><?= $validTickets ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-door-open"></i>
                    </div>
                    <div>
                        <p>Used Tickets</p>
                        <h2><?= $usedTickets ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <p>Pending Tickets</p>
                        <h2><?= $pendingTickets ?></h2>
                    </div>
                </div>
            </div>

            <section class="verification-panel">
                <div class="verification-icon">
                    <i class="fa-solid fa-qrcode"></i>
                </div>

                <div class="verification-info">
                    <h2>Verify Customer Ticket</h2>
                    <p>Enter the ticket reference code to check whether it is valid for entry.</p>

                    <form method="POST" class="verify-form">
                        <input
                            type="text"
                            name="ticket_code"
                            placeholder="Enter ticket code (e.g. TKT-1001)"
                            required
                        >
                        <button type="submit" name="verify_ticket">
                            <i class="fa-solid fa-check"></i> Verify Ticket
                        </button>
                    </form>
                </div>
            </section>

            <section class="ticket-section">
                <div class="section-header">
                    <div>
                        <h2>Ticket Records</h2>
                        <p>List of customer event ticket bookings.</p>
                    </div>
                </div>

                <form method="GET" class="filter-form">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search customer, event, or ticket code..."
                            value="<?= htmlspecialchars($search) ?>"
                        >
                    </div>

                    <select name="status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Valid" <?= $statusFilter === 'Valid' ? 'selected' : '' ?>>Valid</option>
                        <option value="Used" <?= $statusFilter === 'Used' ? 'selected' : '' ?>>Used</option>
                        <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    </select>

                    <button type="submit" class="filter-btn">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Ticket Code</th>
                                <th>Customer</th>
                                <th>Event</th>
                                <th>Ticket Type</th>
                                <th>Qty.</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($filteredTickets)): ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fa-solid fa-ticket"></i>
                                        <p>No ticket records found.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($filteredTickets as $ticket): ?>
                                    <tr>
                                        <td class="ticket-code">
                                            <?= htmlspecialchars($ticket['id']) ?>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($ticket['fullname']) ?></strong>
                                            <small><?= htmlspecialchars($ticket['email']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($ticket['event_name']) ?></td>
                                        <td><?= htmlspecialchars($ticket['ticket_type']) ?></td>
                                        <td><?= (int)$ticket['quantity'] ?></td>
                                        <td>₱<?= number_format((float)$ticket['amount'], 2) ?></td>
                                        <td>
                                            <span class="status-badge <?= strtolower($ticket['payment_status']) ?>">
                                                <?= htmlspecialchars($ticket['payment_status']) ?>
                                            </span>
                                            <?php if ($ticket['online'] && $ticket['payment_status'] === 'Paid'): ?>
                                                <small>Paid online</small>
                                            <?php endif; ?>
                                            <?php if ($ticket['refund_due']): ?>
                                                <form method="POST" class="mini-form">
                                                    <small>Refund needed</small>
                                                    <input type="hidden" name="ticket_id" value="<?= htmlspecialchars($ticket['id']) ?>">
                                                    <button type="submit" name="mark_refunded"
                                                            onclick="return confirm('Have you refunded this customer?');">Mark refunded</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($ticket['status'] === 'Pending'): ?>
                                                <form method="POST" class="mini-form">
                                                    <?php if ($ticket['online']): ?>
                                                        <button type="submit" name="check_online">Check PayMongo</button>
                                                    <?php endif; ?>
                                                    <input type="hidden" name="ticket_id" value="<?= htmlspecialchars($ticket['id']) ?>">
                                                    <button type="submit" name="confirm_payment"
                                                            onclick="return confirm('Have you received this payment?');">Confirm payment</button>
                                                    <button type="submit" name="cancel_ticket"
                                                            onclick="return confirm('Cancel this booking?');">Cancel</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= strtolower($ticket['status']) ?>">
                                                <?= htmlspecialchars($ticket['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <p class="table-note">
                    Tickets are saved in the database. One code covers all tickets in a booking.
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

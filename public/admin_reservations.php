<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/orders.php';

/*
|--------------------------------------------------------------------------
| LUNAR RESERVATION MANAGEMENT
|--------------------------------------------------------------------------
| Storage: MySQL (lunar_db).
|
| Expected reservation fields:
| id, fullname, email, phone, reservation_date, reservation_time,
| guests, table_number, special_requests, status, created_at
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Handle reservation status changes.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = (int)($_POST['reservation_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';

    if (in_array($newStatus, ['confirmed', 'cancelled'], true)) {
        $changed = query(
            "UPDATE reservations SET status = :status
             WHERE reservation_id = :id AND status = 'pending'",
            ['status' => $newStatus, 'id' => $reservationId]
        )->rowCount();

        if ($changed) {
            notifyBooking('reservation', $reservationId, $newStatus);
            $_SESSION['reservation_message'] = 'Reservation status updated successfully.';

            if ($newStatus === 'confirmed') {
                $_SESSION['reservation_message'] .= emailNote(emailReservation($reservationId));
            }
        }
    } elseif ($newStatus === 'completed') {
        // Guests have left: the table can be booked again
        $changed = query(
            "UPDATE reservations SET status = 'completed'
             WHERE reservation_id = :id AND status = 'confirmed'
               AND reservation_date <= :today",
            ['id' => $reservationId, 'today' => date('Y-m-d')]
        )->rowCount();

        if ($changed) {
            notifyBooking('reservation', $reservationId, 'completed');
            $_SESSION['reservation_message'] = 'Guests marked as left. The table is free again.';
        }
    }

    header('Location: admin_reservations.php');
    exit;
}

$reservations = query(
    'SELECT r.reservation_id AS id, r.contact_name AS fullname,
            r.contact_email AS email, r.contact_phone AS phone,
            r.reservation_date, r.start_time AS reservation_time,
            r.guest_count AS guests, t.table_number,
            r.notes AS special_requests, r.status, r.created_at
     FROM reservations r
     LEFT JOIN restaurant_tables t ON t.table_id = r.table_id'
)->fetchAll();

// Display one-time message.
$message = $_SESSION['reservation_message'] ?? '';
unset($_SESSION['reservation_message']);

// Search and status filter.
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$allowedFilters = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

// Calculate overview counts.
$totalReservations = count($reservations);
$pendingCount = 0;
$confirmedCount = 0;
$cancelledCount = 0;

foreach ($reservations as $reservation) {
    $status = $reservation['status'] ?? 'pending';

    if ($status === 'pending') {
        $pendingCount++;
    } elseif ($status === 'confirmed') {
        $confirmedCount++;
    } elseif ($status === 'cancelled') {
        $cancelledCount++;
    }
}

// Apply search and filter.
$filteredReservations = [];

foreach ($reservations as $reservation) {
    $status = $reservation['status'] ?? 'pending';

    $customerName = $reservation['fullname']
        ?? $reservation['customer_name']
        ?? '';

    $email = $reservation['email'] ?? '';

    $matchesSearch = (
        $search === '' ||
        stripos($customerName, $search) !== false ||
        stripos($email, $search) !== false
    );

    $matchesStatus = (
        $statusFilter === 'all' ||
        $status === $statusFilter
    );

    if ($matchesSearch && $matchesStatus) {
        $filteredReservations[] = $reservation;
    }
}

// Newest reservations first, when created_at is available.
usort($filteredReservations, function ($a, $b) {
    return strcmp(
        (string)($b['created_at'] ?? ''),
        (string)($a['created_at'] ?? '')
    );
});

$adminName = $_SESSION['fullname'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservations | Lunar Admin</title>

    <link rel="stylesheet" href="../css/admin/admin_reservations.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <h2><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:80px;width:auto;display:block;margin:0 auto"></h2>
            <span>ADMIN PANEL</span>
        </div>

        <div class="sidebar-divider"></div>

        <p class="sidebar-label">MAIN MENU</p>

        <?php include dirname(__DIR__) . '/includes/admin_nav.php'; ?>

        <div class="sidebar-bottom">
            <div class="sidebar-divider"></div>

            <a href="admin_logout.php" class="nav-link logout-link"
               onclick="return confirm('Are you sure you want to log out?');">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" aria-label="Toggle sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div>
                    <p class="topbar-subtitle">LUNAR MANAGEMENT SYSTEM</p>
                    <h1>Reservations</h1>
                </div>
            </div>

            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="admin-info">
                    <strong><?= e($adminName) ?></strong>
                    <span>Administrator</span>
                </div>
            </div>

        </header>


        <!-- PAGE CONTENT -->
        <section class="page-content">

            <div class="page-intro">
                <div>
                    <p class="welcome-label">BOOKING MANAGEMENT</p>
                    <h2>Customer Reservations</h2>
                    <p>View and manage table reservations submitted by customers.</p>
                </div>
            </div>


            <?php if ($message !== ''): ?>
                <div class="alert-message">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= e($message) ?>
                </div>
            <?php endif; ?>


            <!-- SUMMARY CARDS -->
            <div class="summary-grid">

                <div class="summary-card">
                    <div class="summary-icon cyan">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div>
                        <span>Total Reservations</span>
                        <h3><?= $totalReservations ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon orange">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <span>Pending</span>
                        <h3><?= $pendingCount ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon green">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <span>Confirmed</span>
                        <h3><?= $confirmedCount ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon pink">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div>
                        <span>Cancelled</span>
                        <h3><?= $cancelledCount ?></h3>
                    </div>
                </div>

            </div>


            <!-- RESERVATION TABLE -->
            <div class="reservation-panel">

                <div class="panel-heading">
                    <div>
                        <h2>Reservation List</h2>
                        <p>Review customer booking information and status.</p>
                    </div>

                    <span class="record-count">
                        <?= count($filteredReservations) ?> records
                    </span>
                </div>


                <!-- SEARCH AND FILTER -->
                <form action="admin_reservations.php" method="GET" class="filter-form">

                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>

                        <input
                            type="text"
                            name="search"
                            placeholder="Search name or email..."
                            value="<?= e($search) ?>"
                        >
                    </div>

                    <select name="status" aria-label="Filter by status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                            All Status
                        </option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>
                            Pending
                        </option>
                        <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>
                            Confirmed
                        </option>
                        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>
                            Completed
                        </option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>
                            Cancelled
                        </option>
                    </select>

                    <button type="submit" class="filter-button">
                        <i class="fa-solid fa-filter"></i>
                        Filter
                    </button>

                    <a href="admin_reservations.php" class="reset-button">
                        Reset
                    </a>

                </form>


                <!-- TABLE -->
                <div class="table-wrapper">

                    <table class="reservation-table">

                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Reservation Date</th>
                                <th>Time</th>
                                <th>Guests</th>
                                <th>Table</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($filteredReservations)): ?>

                            <tr>
                                <td colspan="7" class="empty-state">
                                    <div class="empty-icon">
                                        <i class="fa-regular fa-calendar-xmark"></i>
                                    </div>

                                    <h3>No reservations found</h3>

                                    <p>
                                        Reservations will appear here once they are
                                        saved by the customer booking process.
                                    </p>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($filteredReservations as $reservation): ?>

                                <?php
                                    $id = $reservation['id'] ?? '';
                                    $name = $reservation['fullname']
                                        ?? $reservation['customer_name']
                                        ?? 'Unnamed Customer';

                                    $email = $reservation['email'] ?? '';
                                    $date = $reservation['reservation_date'] ?? '';
                                    $time = $reservation['reservation_time'] ?? '';
                                    $guests = $reservation['guests'] ?? 0;
                                    $table = $reservation['table_number'] ?? 'Not selected';
                                    $status = $reservation['status'] ?? 'pending';

                                    $validStatuses = ['pending', 'confirmed', 'cancelled'];
                                    if (!in_array($status, $validStatuses, true)) {
                                        $status = 'pending';
                                    }

                                    $formattedDate = $date !== ''
                                        ? date('M d, Y', strtotime($date))
                                        : 'Not provided';
                                ?>

                                <tr>

                                    <td>
                                        <div class="customer-cell">
                                            <strong><?= e($name) ?></strong>
                                            <span><?= e($email) ?></span>
                                        </div>
                                    </td>

                                    <td><?= e($formattedDate) ?></td>

                                    <td><?= e($time !== '' ? $time : 'Not provided') ?></td>

                                    <td>
                                        <span class="guest-count">
                                            <i class="fa-solid fa-user-group"></i>
                                            <?= e($guests) ?>
                                        </span>
                                    </td>

                                    <td><?= e($table) ?></td>

                                    <td>
                                        <span class="status-badge <?= e($status) ?>">
                                            <?= e(ucfirst($status)) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="action-buttons">

                                            <button
                                                type="button"
                                                class="action-button view-button"
                                                onclick='showDetails(<?= json_encode([
                                                    'name' => $name,
                                                    'email' => $email,
                                                    'phone' => $reservation['phone'] ?? '',
                                                    'date' => $formattedDate,
                                                    'time' => $time,
                                                    'guests' => $guests,
                                                    'table' => $table,
                                                    'requests' => $reservation['special_requests'] ?? '',
                                                    'status' => ucfirst($status)
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                                                title="View details"
                                            >
                                                <i class="fa-solid fa-eye"></i>
                                            </button>

                                            <?php if ($status === 'confirmed' && ($reservation['reservation_date'] ?? '') <= date('Y-m-d')): ?>
                                                <form method="POST" action="admin_reservations.php"
                                                      onsubmit="return confirm('Have these guests left? This frees the table.');">
                                                    <input type="hidden" name="reservation_id" value="<?= e($id) ?>">
                                                    <input type="hidden" name="new_status" value="completed">

                                                    <button type="submit" class="action-button confirm-button"
                                                            title="Guests left"
                                                            style="width:auto;padding:0 10px;">
                                                        Guests left
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($status === 'pending'): ?>

                                                <form method="POST" action="admin_reservations.php"
                                                      onsubmit="return confirm('Confirm this reservation?');">
                                                    <input type="hidden" name="reservation_id" value="<?= e($id) ?>">
                                                    <input type="hidden" name="new_status" value="confirmed">

                                                    <button type="submit" class="action-button confirm-button"
                                                            title="Confirm reservation">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>
                                                </form>

                                                <form method="POST" action="admin_reservations.php"
                                                      onsubmit="return confirm('Cancel this reservation?');">
                                                    <input type="hidden" name="reservation_id" value="<?= e($id) ?>">
                                                    <input type="hidden" name="new_status" value="cancelled">

                                                    <button type="submit" class="action-button cancel-button"
                                                            title="Cancel reservation">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </form>

                                            <?php endif; ?>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <footer class="page-footer">
                <p>© <?= date('Y') ?> Lunar: Resto, Café and Bar. All rights reserved.</p>
                <span>Admin Management Panel</span>
            </footer>

        </section>

    </main>

</div>


<!-- RESERVATION DETAILS MODAL -->
<div class="modal-overlay" id="detailsModal">

    <div class="details-modal">

        <div class="modal-header">
            <div>
                <p>RESERVATION INFORMATION</p>
                <h2>Booking Details</h2>
            </div>

            <button type="button" class="modal-close" onclick="closeDetails()"
                    aria-label="Close details">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="modal-body">

            <div class="detail-row">
                <span>Customer Name</span>
                <strong id="detailName">-</strong>
            </div>

            <div class="detail-row">
                <span>Email Address</span>
                <strong id="detailEmail">-</strong>
            </div>

            <div class="detail-row">
                <span>Contact Number</span>
                <strong id="detailPhone">-</strong>
            </div>

            <div class="detail-row">
                <span>Reservation Date</span>
                <strong id="detailDate">-</strong>
            </div>

            <div class="detail-row">
                <span>Reservation Time</span>
                <strong id="detailTime">-</strong>
            </div>

            <div class="detail-row">
                <span>Number of Guests</span>
                <strong id="detailGuests">-</strong>
            </div>

            <div class="detail-row">
                <span>Table Number</span>
                <strong id="detailTable">-</strong>
            </div>

            <div class="detail-row">
                <span>Status</span>
                <strong id="detailStatus">-</strong>
            </div>

            <div class="request-section">
                <span>Special Requests</span>
                <p id="detailRequests">No special requests.</p>
            </div>

        </div>

        <div class="modal-footer">
            <button type="button" onclick="closeDetails()">Close</button>
        </div>

    </div>

</div>


<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');

    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });

    function showDetails(data) {
        document.getElementById('detailName').textContent = data.name || '-';
        document.getElementById('detailEmail').textContent = data.email || '-';
        document.getElementById('detailPhone').textContent = data.phone || '-';
        document.getElementById('detailDate').textContent = data.date || '-';
        document.getElementById('detailTime').textContent = data.time || '-';
        document.getElementById('detailGuests').textContent = data.guests || '-';
        document.getElementById('detailTable').textContent = data.table || '-';
        document.getElementById('detailStatus').textContent = data.status || '-';
        document.getElementById('detailRequests').textContent =
            data.requests || 'No special requests.';

        document.getElementById('detailsModal').classList.add('show');
    }

    function closeDetails() {
        document.getElementById('detailsModal').classList.remove('show');
    }

    document.getElementById('detailsModal').addEventListener('click', function (event) {
        if (event.target === this) {
            closeDetails();
        }
    });
</script>

<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$adminName = $_SESSION['fullname'] ?? 'Administrator';
$firstName = explode(' ', trim($adminName))[0];

function countOf($sql)
{
    return (string)query($sql)->fetchColumn();
}

$stats = [
    [
        'label' => 'Total Reservations',
        'value' => countOf('SELECT COUNT(*) FROM reservations'),
        'icon' => 'fa-calendar-check',
        'color' => 'cyan'
    ],
    [
        'label' => 'Ticket Bookings',
        'value' => countOf("SELECT COUNT(*) FROM ticket_orders WHERE status <> 'cancelled'"),
        'icon' => 'fa-ticket',
        'color' => 'purple'
    ],
    [
        'label' => 'Pending Orders',
        'value' => countOf("SELECT COUNT(*) FROM food_orders WHERE status = 'pending'"),
        'icon' => 'fa-utensils',
        'color' => 'pink'
    ],
    [
        'label' => 'Low Stock Items',
        'value' => countOf('SELECT COUNT(*) FROM inventory_items WHERE quantity <= reorder_level'),
        'icon' => 'fa-box-open',
        'color' => 'orange'
    ]
];

$recentActivities = [];
$sources = [
    ['reservations', 'New table reservation', 'fa-calendar-plus'],
    ['ticket_orders', 'New ticket booking', 'fa-ticket'],
    ['food_orders', 'Food pre-order received', 'fa-bag-shopping']
];

foreach ($sources as [$table, $title, $icon]) {
    // Table names come from the fixed list above
    $rows = query("SELECT contact_name, created_at FROM $table ORDER BY created_at DESC LIMIT 5");

    foreach ($rows as $row) {
        $recentActivities[] = [
            'title' => $title,
            'description' => 'From ' . $row['contact_name'],
            'time' => date('M d, Y h:i A', strtotime($row['created_at'])),
            'icon' => $icon,
            'sort' => $row['created_at']
        ];
    }
}

usort($recentActivities, fn($a, $b) => strcmp($b['sort'], $a['sort']));
$recentActivities = array_slice($recentActivities, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Lunar</title>

    <link rel="stylesheet" href="../css/admin/admin_dashboard.css">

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
                    <h1>Dashboard</h1>
                </div>
            </div>

            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="admin-info">
                    <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span>Administrator</span>
                </div>
            </div>

        </header>


        <!-- PAGE CONTENT -->
        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-label">WELCOME BACK</p>
                    <h2>Hello, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>!</h2>
                    <p class="welcome-description">
                        Here's an overview of your Lunar Resto, Café and Bar management system.
                    </p>
                </div>

                <div class="welcome-icon">
                    <i class="fa-solid fa-moon"></i>
                </div>
            </div>


            <!-- STATISTICS -->
            <div class="section-heading">
                <div>
                    <h2>Overview</h2>
                    <p>Your business summary at a glance</p>
                </div>
            </div>

            <div class="stats-grid">

                <?php foreach ($stats as $stat): ?>
                    <div class="stat-card">

                        <div class="stat-card-top">
                            <div class="stat-icon <?= htmlspecialchars($stat['color']) ?>">
                                <i class="fa-solid <?= htmlspecialchars($stat['icon']) ?>"></i>
                            </div>

                            <span class="stat-indicator">
                                <i class="fa-solid fa-chart-line"></i>
                            </span>
                        </div>

                        <div class="stat-details">
                            <h3><?= htmlspecialchars($stat['value']) ?></h3>
                            <p><?= htmlspecialchars($stat['label']) ?></p>
                        </div>

                    </div>
                <?php endforeach; ?>

            </div>


            <!-- LOWER DASHBOARD SECTIONS -->
            <div class="dashboard-grid">

                <!-- QUICK ACCESS -->
                <div class="content-card quick-access-card">

                    <div class="card-heading">
                        <div>
                            <h2>Quick Access</h2>
                            <p>Go directly to a management section</p>
                        </div>

                        <i class="fa-solid fa-arrow-up-right-from-square heading-icon"></i>
                    </div>

                    <div class="quick-access-grid">

                        <a href="admin_reservations.php" class="quick-link">
                            <span class="quick-icon cyan">
                                <i class="fa-solid fa-calendar-check"></i>
                            </span>
                            <span>Reservations</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>

                        <a href="admin_tickets.php" class="quick-link">
                            <span class="quick-icon purple">
                                <i class="fa-solid fa-ticket"></i>
                            </span>
                            <span>Tickets & QR</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>

                        <a href="admin_orders.php" class="quick-link">
                            <span class="quick-icon pink">
                                <i class="fa-solid fa-utensils"></i>
                            </span>
                            <span>Orders</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>

                        <a href="admin_inventory.php" class="quick-link">
                            <span class="quick-icon orange">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </span>
                            <span>Inventory</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>

                    </div>

                </div>


                <!-- RECENT ACTIVITY -->
                <div class="content-card activity-card">

                    <div class="card-heading">
                        <div>
                            <h2>Recent Activity</h2>
                            <p>Latest system activity</p>
                        </div>

                        <i class="fa-solid fa-clock-rotate-left heading-icon"></i>
                    </div>

                    <div class="activity-list">

                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="activity-item">

                                <div class="activity-icon">
                                    <i class="fa-solid <?= htmlspecialchars($activity['icon']) ?>"></i>
                                </div>

                                <div class="activity-details">
                                    <strong><?= htmlspecialchars($activity['title']) ?></strong>
                                    <p><?= htmlspecialchars($activity['description']) ?></p>
                                    <span><?= htmlspecialchars($activity['time']) ?></span>
                                </div>

                            </div>
                        <?php endforeach; ?>

                    </div>

                </div>

            </div>


            <!-- FOOTER -->
            <footer class="dashboard-footer">
                <p>© <?= date('Y') ?> Lunar: Resto, Café and Bar. All rights reserved.</p>
                <span>Admin Management Panel</span>
            </footer>

        </section>

    </main>

</div>


<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');

    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
</script>

<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

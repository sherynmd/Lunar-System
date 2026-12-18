<?php
// The admin sidebar links, shared by every admin page
$current = basename($_SERVER['SCRIPT_NAME']);
if ($current === 'admin_stock_item.php') $current = 'admin_inventory.php';

$links = [
    'admin_dashboard.php' => ['fa-house', 'Dashboard'],
    'admin_reservations.php' => ['fa-calendar-check', 'Reservations'],
    'admin_tickets.php' => ['fa-ticket', 'Ticket Management'],
    'admin_orders.php' => ['fa-bag-shopping', 'Order Management'],
    'pos.php' => ['fa-cash-register', 'POS'],
    'pos_tabs.php' => ['fa-hand-holding-dollar', 'Customer Tabs'],
    'pos_sales.php' => ['fa-receipt', 'POS Sales'],
    'admin_scan.php' => ['fa-qrcode', 'Scan QR'],
    'admin_menu.php' => ['fa-utensils', 'Menu'],
    'admin_inventory.php' => ['fa-boxes-stacked', 'Inventory'],
    'admin_events.php' => ['fa-calendar-days', 'Events'],
    'admin_floorplan.php' => ['fa-map', 'Floor Plan'],
    'admin_messages.php' => ['fa-envelope', 'Messages']
];

// A cashier (staff) only sees the screens that they may use
if (($_SESSION['role'] ?? '') === 'staff') {
    $allowed = ['pos.php', 'pos_tabs.php', 'pos_sales.php', 'admin_scan.php', 'admin_inventory.php', 'admin_floorplan.php'];
    $links = array_intersect_key($links, array_flip($allowed));
}
?>
<nav class="sidebar-nav">
    <?php foreach ($links as $page => [$icon, $label]): ?>
        <a href="<?= $page ?>" class="nav-link<?= $page === $current ? ' active' : '' ?>">
            <i class="fa-solid <?= $icon ?>"></i>
            <span><?= $label ?></span>
        </a>
    <?php endforeach; ?>
</nav>

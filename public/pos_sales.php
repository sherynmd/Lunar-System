<?php
require_once 'admin_auth_staff.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$day = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) $day = date('Y-m-d');

$sales = query(
    "SELECT f.food_order_id, f.created_at, f.contact_name, f.table_label, f.status,
            u.fullname AS cashier, p.payment_method, p.status AS pay_status,
            (SELECT COALESCE(SUM(o.quantity * o.unit_price), 0) FROM food_order_items o
             WHERE o.food_order_id = f.food_order_id) AS total
     FROM food_orders f
     JOIN users u ON u.user_id = f.user_id
     LEFT JOIN payments p ON p.food_order_id = f.food_order_id
     WHERE f.source = 'pos' AND DATE(f.created_at) = :day
     ORDER BY f.food_order_id DESC",
    ['day' => $day]
)->fetchAll();

$totals = [];
$grand = 0;
$onTab = 0;
foreach ($sales as $s) {
    if ($s['payment_method'] === 'later' && $s['pay_status'] === 'pending' && $s['status'] !== 'cancelled') $onTab += $s['total'];
    if ($s['status'] === 'cancelled' || $s['pay_status'] !== 'confirmed') continue;
    $totals[$s['payment_method']] = ($totals[$s['payment_method']] ?? 0) + $s['total'];
    $grand += $s['total'];
}
$money = fn($n) => '₱' . number_format((float)$n, 2);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Sales | Lunar</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/pos_sales.css">
</head>
<body>
<div class="wrap">
    <div class="top">
        <h1>POS SALES</h1>
        <form method="GET" style="display:flex;gap:6px">
            <input type="date" name="date" value="<?= e($day) ?>">
            <button type="submit">Show</button>
        </form>
        <span class="sp"></span>
        <a class="btn" href="pos_tabs.php">Tabs</a>
        <a class="btn" href="pos.php">New sale</a>
        <a class="btn" href="admin_inventory.php">Inventory</a>
        <a class="btn" href="admin_scan.php">Scan QR</a>
        <a class="btn" href="admin_floorplan.php">Floor Plan</a>
        <?php if ($isAdmin): ?><a class="btn" href="admin_dashboard.php">Admin</a><?php endif; ?>
    </div>

    <div class="cards">
        <div class="card"><small>Total sales</small><b><?= e($money($grand)) ?></b></div>
        <?php foreach ($totals as $m => $t): ?>
            <div class="card"><small><?= e(ucfirst($m)) ?></small><b><?= e($money($t)) ?></b></div>
        <?php endforeach; ?>
        <?php if ($onTab > 0): ?><div class="card"><small>Unpaid (on tab)</small><b style="color:#ff8a8d"><?= e($money($onTab)) ?></b></div><?php endif; ?>
        <div class="card"><small>Transactions</small><b><?= count($sales) ?></b></div>
    </div>

    <div class="scroll">
        <table>
            <tr><th>Receipt</th><th>Time</th><th>Customer</th><th>Table</th><th>Cashier</th><th>Paid by</th><th>Total</th><th></th></tr>
            <?php foreach ($sales as $s): ?>
                <tr>
                    <td><?= e(makeCode('ORD', $s['food_order_id'])) ?></td>
                    <td><?= e(date('h:i A', strtotime($s['created_at']))) ?></td>
                    <td><?= e($s['contact_name']) ?></td>
                    <td><?= e($s['table_label']) ?></td>
                    <td><?= e($s['cashier']) ?></td>
                    <td><?= $s['payment_method'] === 'later' && $s['pay_status'] === 'pending' ? '<span class="bad">On tab</span>' : e(ucfirst((string)$s['payment_method'])) ?></td>
                    <td><?= e($money($s['total'])) ?><?php if ($s['status'] === 'cancelled'): ?> <span class="bad">cancelled</span><?php endif; ?></td>
                    <td><a class="btn" href="pos_receipt.php?id=<?= (int)$s['food_order_id'] ?>&amp;print=1">Reprint</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$sales): ?><tr><td colspan="8" style="text-align:center;color:#aaa3b5">No POS sales on this date.</td></tr><?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>

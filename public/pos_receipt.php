<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

requireStaff();

$id = (int)($_GET['id'] ?? 0);
$order = query(
    "SELECT f.*, u.fullname AS cashier FROM food_orders f
     JOIN users u ON u.user_id = f.user_id
     WHERE f.food_order_id = :id AND f.source = 'pos'",
    ['id' => $id]
)->fetch();

if (!$order) {
    http_response_code(404);
    exit('Receipt not found.');
}

$items = query(
    'SELECT m.item_name, o.quantity, o.unit_price
     FROM food_order_items o JOIN menu_items m ON m.menu_item_id = o.menu_item_id
     WHERE o.food_order_id = :id ORDER BY m.menu_item_id',
    ['id' => $id]
)->fetchAll();

$payment = query(
    'SELECT * FROM payments WHERE food_order_id = :id ORDER BY payment_id DESC',
    ['id' => $id]
)->fetch();

$total = 0;
foreach ($items as $item) $total += $item['quantity'] * $item['unit_price'];

$methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'card' => 'Card', 'later' => 'Pay later'];
$onTab = ($payment['payment_method'] ?? '') === 'later' && ($payment['status'] ?? '') === 'pending';
$method = $methods[$payment['payment_method'] ?? ''] ?? ucfirst((string)($payment['payment_method'] ?? ''));
$refunded = $order['status'] === 'cancelled' || ($payment['status'] ?? '') === 'refunded';
$money = fn($n) => 'P' . number_format((float)$n, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= e(makeCode('ORD', $id)) ?></title>
    <style>
        body { margin:0; background:linear-gradient(rgba(30,4,39,.88),rgba(30,4,39,.95)),url('../assets/img/bg5.jpg') center/cover fixed; min-height:100vh; font-family:'Courier New',monospace; color:#000; }
        .actions { display:flex; gap:8px; justify-content:center; padding:14px; font-family:sans-serif; }
        .actions a, .actions button { padding:10px 16px; border-radius:8px; border:1px solid rgba(22,230,255,.4); background:rgba(42,16,52,.9); color:#eaf2ff; font:600 14px sans-serif; text-decoration:none; cursor:pointer; }
        .actions .primary { background:#16e6ff; color:#1E0427; border-color:#16e6ff; }
        .slip { width:300px; margin:0 auto 24px; background:#fff; padding:14px 12px; font-size:12px; line-height:1.45; }
        .c { text-align:center; } .b { font-weight:bold; }
        hr { border:0; border-top:1px dashed #000; margin:8px 0; }
        table { width:100%; border-collapse:collapse; }
        td { vertical-align:top; padding:1px 0; }
        td.r { text-align:right; white-space:nowrap; }
        .big { font-size:15px; font-weight:bold; }
        .void { text-align:center; font-weight:bold; border:2px solid #000; padding:4px; margin:6px 0; }
        @media print {
            @page { size:80mm auto; margin:0; }
            body { background:#fff !important; }
            .actions { display:none; }
            .slip { width:72mm; margin:0; padding:4mm; }
        }
    </style>
</head>
<body>
<div class="actions">
    <button class="primary" onclick="window.print()">Print receipt</button>
    <a href="pos.php">New sale</a>
    <a href="pos_sales.php">Sales</a>
</div>

<div class="slip">
    <div class="c b" style="font-size:15px">LUNAR</div>
    <div class="c">Resto, Caf&eacute; and Bar</div>
    <hr>
    <table>
        <tr><td>Receipt</td><td class="r"><?= e(makeCode('ORD', $id)) ?></td></tr>
        <tr><td>Date</td><td class="r"><?= e(date('M d, Y h:i A', strtotime($order['created_at']))) ?></td></tr>
        <tr><td>Cashier</td><td class="r"><?= e($order['cashier']) ?></td></tr>
        <tr><td>Customer</td><td class="r"><?= e($order['contact_name'] ?: 'Walk-in') ?></td></tr>
        <?php if (!empty($order['table_label'])): ?><tr><td>Table</td><td class="r"><?= e($order['table_label']) ?></td></tr><?php endif; ?>
    </table>
    <hr>
    <table>
        <?php foreach ($items as $item): ?>
            <tr><td colspan="2"><?= e($item['item_name']) ?></td></tr>
            <tr>
                <td>&nbsp;&nbsp;<?= (int)$item['quantity'] ?> x <?= e($money($item['unit_price'])) ?></td>
                <td class="r"><?= e($money($item['quantity'] * $item['unit_price'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <table>
        <tr class="big"><td><?= $onTab ? 'AMOUNT DUE' : 'TOTAL' ?></td><td class="r"><?= e($money($total)) ?></td></tr>
        <tr><td>Paid by</td><td class="r"><?= e($method) ?></td></tr>
        <?php if (($payment['payment_method'] ?? '') === 'cash' && $order['cash_tendered'] !== null): ?>
            <tr><td>Cash</td><td class="r"><?= e($money($order['cash_tendered'])) ?></td></tr>
            <tr><td>Change</td><td class="r"><?= e($money(max(0, $order['cash_tendered'] - $total))) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['reference_number'])): ?><tr><td>Ref</td><td class="r"><?= e($payment['reference_number']) ?></td></tr><?php endif; ?>
    </table>
    <?php if ($onTab): ?><div class="void">UNPAID - ON TAB</div><br><br><div>Signature: ____________________</div><?php endif; ?>
    <?php if ($refunded): ?><div class="void">CANCELLED / REFUNDED</div><?php endif; ?>
    <hr>
    <div class="c">Thank you! Please come again.</div>
    <div class="c"><?= $onTab ? 'Not an official receipt until paid.' : 'This serves as your receipt.' ?></div>
</div>

<?php if (isset($_GET['print'])): ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php endif; ?>
</body>
</html>

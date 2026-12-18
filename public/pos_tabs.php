<?php
require_once 'admin_auth_staff.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'card' => 'Card'];
$search = trim((string)($_GET['q'] ?? ''));

// All unpaid "pay later" sales, optionally filtered by customer name
function openTabs($name = '')
{
    $sql = "SELECT f.food_order_id, f.created_at, f.contact_name, f.table_label,
                   p.payment_id, p.amount
            FROM food_orders f
            JOIN payments p ON p.food_order_id = f.food_order_id
                           AND p.payment_method = 'later' AND p.status = 'pending'
            WHERE f.source = 'pos' AND f.status <> 'cancelled'";
    $params = [];
    if ($name !== '') {
        $sql .= ' AND LOWER(TRIM(f.contact_name)) LIKE :name';
        $params['name'] = '%' . strtolower($name) . '%';
    }
    return query($sql . ' ORDER BY f.food_order_id', $params)->fetchAll();
}

function tabKey($name)
{
    return strtolower(trim((string)$name));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = (string)($_POST['customer_key'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);   // 0 = settle the customer's whole tab
    $method = (string)($_POST['method'] ?? 'cash');
    $tendered = trim((string)($_POST['tendered'] ?? ''));
    $back = 'pos_tabs.php' . ($search !== '' || isset($_POST['q']) ? '?q=' . urlencode((string)($_POST['q'] ?? '')) : '');

    $rows = array_values(array_filter(
        openTabs(),
        fn($r) => tabKey($r['contact_name']) === $key && ($orderId === 0 || (int)$r['food_order_id'] === $orderId)
    ));
    $due = array_sum(array_column($rows, 'amount'));

    if (!$rows) {
        $_SESSION['pos_flash'] = ['Nothing to settle (already paid?).', 'bad'];
    } elseif (!isset($methods[$method])) {
        $_SESSION['pos_flash'] = ['Choose a payment method.', 'bad'];
    } elseif ($method === 'cash' && (!is_numeric($tendered) || (float)$tendered < $due)) {
        $_SESSION['pos_flash'] = ['Cash received is less than the amount due.', 'bad'];
    } else {
        transaction(function () use ($rows, $method, $tendered, $orderId) {
            foreach ($rows as $r) {
                query(
                    "UPDATE payments SET status = 'confirmed', payment_method = :method, paid_at = NOW()
                     WHERE payment_id = :id AND status = 'pending'",
                    ['method' => $method, 'id' => $r['payment_id']]
                );
                if ($method === 'cash' && $orderId) {
                    query(
                        'UPDATE food_orders SET cash_tendered = :cash WHERE food_order_id = :id',
                        ['cash' => round((float)$tendered, 2), 'id' => $r['food_order_id']]
                    );
                }
            }
        });
        $change = $method === 'cash' ? ' Change: ₱' . number_format((float)$tendered - $due, 2) . '.' : '';
        $_SESSION['pos_flash'] = ['Paid ₱' . number_format($due, 2) . ' by ' . $methods[$method] . '.' . $change, 'ok'];
        if ($orderId) $_SESSION['pos_flash'][2] = $orderId;
    }

    header('Location: ' . $back);
    exit;
}

[$flash, $flashType, $flashOrder] = ($_SESSION['pos_flash'] ?? ['', 'ok', 0]) + [2 => 0];
unset($_SESSION['pos_flash']);

$customers = [];
foreach (openTabs($search) as $row) {
    $key = tabKey($row['contact_name']);
    $customers[$key]['name'] = $customers[$key]['name'] ?? trim($row['contact_name']);
    $customers[$key]['owed'] = ($customers[$key]['owed'] ?? 0) + $row['amount'];
    $customers[$key]['sales'][] = $row;
}
uasort($customers, fn($a, $b) => $b['owed'] <=> $a['owed']);
$grand = array_sum(array_column($customers, 'owed'));
$money = fn($n) => '₱' . number_format((float)$n, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Tabs | Lunar</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/pos_tabs.css">
</head>
<body>
<div class="wrap">
    <div class="top">
        <h1>CUSTOMER TABS</h1>
        <span class="sp"></span>
        <a class="btn" href="pos.php">POS</a>
        <a class="btn" href="pos_sales.php">Sales</a>
        <a class="btn" href="admin_inventory.php">Inventory</a>
        <a class="btn" href="admin_scan.php">Scan QR</a>
        <a class="btn" href="admin_floorplan.php">Floor Plan</a>
        <?php if ($isAdmin): ?><a class="btn" href="admin_dashboard.php">Admin</a><?php endif; ?>
    </div>

    <?php if ($flash): ?>
        <div class="msg <?= e($flashType) ?>">
            <?= e($flash) ?>
            <?php if ($flashOrder): ?> <a href="pos_receipt.php?id=<?= (int)$flashOrder ?>&amp;print=1" style="color:#16e6ff">Print receipt</a><?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="search" method="GET">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search customer name..." autofocus>
        <button type="submit">Search</button>
        <?php if ($search !== ''): ?><a class="btn" href="pos_tabs.php">Clear</a><?php endif; ?>
    </form>

    <div class="total"><span><?= $search !== '' ? 'Owed by matching customers' : 'Total owed by all customers' ?></span><b><?= e($money($grand)) ?></b></div>

    <?php foreach ($customers as $key => $c): ?>
        <section class="cust">
            <header>
                <div><h2><?= e($c['name']) ?></h2><small style="color:#aaa3b5"><?= count($c['sales']) ?> unpaid sale<?= count($c['sales']) === 1 ? '' : 's' ?></small></div>
                <div class="owe">Owes <?= e($money($c['owed'])) ?></div>
            </header>
            <?php foreach ($c['sales'] as $s): ?>
                <div class="sale">
                    <div class="grow">
                        <b><?= e(makeCode('ORD', $s['food_order_id'])) ?></b> &middot; <?= e($money($s['amount'])) ?><br>
                        <small><?= e(date('M d, h:i A', strtotime($s['created_at']))) ?><?= $s['table_label'] ? ' · Table ' . e($s['table_label']) : '' ?>
                        · <a href="pos_receipt.php?id=<?= (int)$s['food_order_id'] ?>" style="color:#16e6ff">View</a></small>
                    </div>
                    <form class="pay" method="POST" action="pos_tabs.php">
                        <input type="hidden" name="customer_key" value="<?= e($key) ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$s['food_order_id'] ?>">
                        <input type="hidden" name="q" value="<?= e($search) ?>">
                        <select name="method"><?php foreach ($methods as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
                        <input type="number" name="tendered" min="0" step="0.01" placeholder="Cash received" inputmode="decimal">
                        <button class="go" type="submit">Mark paid</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (count($c['sales']) > 1): ?>
                <div class="all">
                    <form class="pay" method="POST" action="pos_tabs.php">
                        <input type="hidden" name="customer_key" value="<?= e($key) ?>">
                        <input type="hidden" name="order_id" value="0">
                        <input type="hidden" name="q" value="<?= e($search) ?>">
                        <b>Pay everything (<?= e($money($c['owed'])) ?>):</b>
                        <select name="method"><?php foreach ($methods as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
                        <input type="number" name="tendered" min="0" step="0.01" placeholder="Cash received" inputmode="decimal">
                        <button class="go" type="submit">Settle all</button>
                    </form>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php if (!$customers): ?>
        <div class="empty"><?= $search !== '' ? 'No unpaid tab found for that name.' : 'No one owes anything right now.' ?></div>
    <?php endif; ?>
</div>
</body>
</html>

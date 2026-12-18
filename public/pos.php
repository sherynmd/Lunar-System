<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/orders.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

requireStaff();

$methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'card' => 'Card', 'later' => 'Pay later (on tab)'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$error = '';

// Menu with how many can still be sold (only for items linked to inventory)
$menu = [];
$sections = [];
$rows = query(
    'SELECT m.menu_item_id, m.item_name, m.category, m.section, m.price,
            MIN(i.quantity / g.quantity_used) AS stock
     FROM menu_items m
     LEFT JOIN menu_item_ingredients g ON g.menu_item_id = m.menu_item_id AND g.quantity_used > 0
     LEFT JOIN inventory_items i ON i.inventory_id = g.inventory_id
     WHERE m.is_available = 1
     GROUP BY m.menu_item_id, m.item_name, m.category, m.section, m.price
     ORDER BY m.menu_item_id'
)->fetchAll();

foreach ($rows as $row) {
    $section = $row['section'] ?: ($row['category'] === 'food' ? 'Food' : 'Drinks');
    $menu[(int)$row['menu_item_id']] = [
        'id' => (int)$row['menu_item_id'],
        'name' => $row['item_name'],
        'section' => $section,
        'price' => (float)$row['price'],
        'stock' => $row['stock'] === null ? null : (int)floor((float)$row['stock'])
    ];
    if (!in_array($section, $sections, true)) $sections[] = $section;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer = trim((string)($_POST['customer'] ?? ''));
    $tableLabel = trim((string)($_POST['table_label'] ?? ''));
    $method = (string)($_POST['method'] ?? 'cash');
    $tendered = trim((string)($_POST['tendered'] ?? ''));

    // Cart arrives as "id:qty,id:qty"; prices always come from the database
    $cart = [];
    foreach (explode(',', (string)($_POST['cart'] ?? '')) as $part) {
        [$id, $qty] = array_pad(explode(':', $part), 2, '');
        $id = (int)$id;
        $qty = (int)$qty;
        if ($id > 0 && $qty > 0 && $qty <= 999 && isset($menu[$id])) {
            $cart[$id] = ($cart[$id] ?? 0) + $qty;
        }
    }

    $total = 0;
    foreach ($cart as $id => $qty) $total += $menu[$id]['price'] * $qty;

    if (!$cart) {
        $error = 'Add at least one item.';
    } elseif (!isset($methods[$method])) {
        $error = 'Choose a payment method.';
    } elseif (strlen($customer) > 120 || strlen($tableLabel) > 20) {
        $error = 'Customer name or table is too long.';
    } elseif ($method === 'later' && $customer === '') {
        $error = 'Enter the customer\'s name to put this on their tab.';
    } elseif ($method === 'cash' && (!is_numeric($tendered) || (float)$tendered < $total)) {
        $error = 'Cash received is less than the total.';
    } else {
        try {
            $orderId = transaction(function () use ($cart, $menu, $customer, $tableLabel, $method, $tendered, $total) {
                query(
                    "INSERT INTO food_orders (user_id, status, contact_name, source, table_label, cash_tendered)
                     VALUES (:user_id, 'completed', :name, 'pos', :tbl, :cash)",
                    [
                        'user_id' => $_SESSION['user_id'],
                        'name' => $customer !== '' ? $customer : 'Walk-in',
                        'tbl' => $tableLabel !== '' ? $tableLabel : null,
                        'cash' => $method === 'cash' ? round((float)$tendered, 2) : null
                    ]
                );
                $orderId = (int)db()->lastInsertId();

                foreach ($cart as $id => $qty) {
                    query(
                        'INSERT INTO food_order_items (food_order_id, menu_item_id, quantity, unit_price)
                         VALUES (:o, :m, :q, :p)',
                        ['o' => $orderId, 'm' => $id, 'q' => $qty, 'p' => $menu[$id]['price']]
                    );
                }

                deductStock($orderId);

                query(
                    $method === 'later'
                    ? "INSERT INTO payments (food_order_id, amount, payment_method, reference_number, status, paid_at)
                       VALUES (:o, :amount, :method, :ref, 'pending', NULL)"
                    : "INSERT INTO payments (food_order_id, amount, payment_method, reference_number, status, paid_at)
                       VALUES (:o, :amount, :method, :ref, 'confirmed', NOW())",
                    [
                        'o' => $orderId,
                        'amount' => $total,
                        'method' => $method,
                        'ref' => ($method === 'later' ? 'TAB-' : 'POS-') . strtoupper(bin2hex(random_bytes(5)))
                    ]
                );

                return $orderId;
            });

            header('Location: pos_receipt.php?id=' . $orderId . '&print=1');
            exit;
        } catch (BookingError $ex) {
            $error = $ex->getMessage();
        }
    }
}

$menuJson = json_encode(array_values($menu), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS | Lunar</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/pos.css">
</head>
<body>
<div class="bar">
    <img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:44px;width:auto;display:block"><h1>POS</h1>
    <span style="color:var(--muted);font-size:.85rem">Cashier: <?= e($_SESSION['fullname'] ?? '') ?></span>
    <span class="sp"></span>
    <a href="pos_tabs.php"><i class="fa-solid fa-hand-holding-dollar"></i> Tabs</a>
    <a href="pos_sales.php"><i class="fa-solid fa-receipt"></i> Sales</a>
    <a href="admin_inventory.php"><i class="fa-solid fa-boxes-stacked"></i> Inventory</a>
    <a href="admin_scan.php"><i class="fa-solid fa-qrcode"></i> Scan QR</a>
    <a href="admin_floorplan.php"><i class="fa-solid fa-map"></i> Floor Plan</a>
    <?php if ($isAdmin): ?><a href="admin_dashboard.php"><i class="fa-solid fa-gauge"></i> Admin</a><?php endif; ?>
    <a href="admin_logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<div class="pos">
    <section class="left">
        <div class="tools">
            <input type="search" id="search" placeholder="Search menu..." autocomplete="off">
            <div class="tabs" id="tabs"></div>
        </div>
        <div class="grid" id="grid"></div>
    </section>

    <form class="right" method="POST" action="pos.php" id="form">
        <div class="cartlist" id="cart"></div>
        <div class="checkout">
            <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
            <div class="two">
                <div><label for="customer">Customer name</label><input id="customer" name="customer" maxlength="120" placeholder="Required for pay later" value="<?= e($_POST['customer'] ?? '') ?>"></div>
                <div><label for="table_label">Table (optional)</label><input id="table_label" name="table_label" maxlength="20" value="<?= e($_POST['table_label'] ?? '') ?>"></div>
            </div>
            <div class="two">
                <div>
                    <label for="method">Payment</label>
                    <select id="method" name="method">
                        <?php foreach ($methods as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= ($_POST['method'] ?? 'cash') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="cashbox">
                    <label for="tendered">Cash received</label>
                    <input id="tendered" name="tendered" type="number" min="0" step="0.01" inputmode="decimal" value="<?= e($_POST['tendered'] ?? '') ?>">
                </div>
            </div>
            <div class="total"><span>Total</span><span id="total">₱0.00</span></div>
            <div class="change" id="changebox"><span>Change</span><b id="change">₱0.00</b></div>
            <input type="hidden" name="cart" id="cartfield">
            <button class="pay" id="pay" type="submit" disabled><i class="fa-solid fa-print"></i> Charge &amp; print receipt</button>
            <button class="clear" type="button" id="clear">Clear order</button>
        </div>
    </form>
</div>

<script>
const MENU = <?= $menuJson ?>;
const SECTIONS = ['All'].concat(<?= json_encode($sections, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
const byId = {}; MENU.forEach(m => byId[m.id] = m);
let cart = {}, section = 'All';
const $ = id => document.getElementById(id);
const peso = n => '₱' + n.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function renderTabs() {
    $('tabs').innerHTML = SECTIONS.map(s => `<button type="button" class="tab${s === section ? ' on' : ''}" data-s="${esc(s)}">${esc(s)}</button>`).join('');
}
function renderGrid() {
    const q = $('search').value.trim().toLowerCase();
    const list = MENU.filter(m => (section === 'All' || m.section === section) && (!q || m.name.toLowerCase().includes(q)));
    $('grid').innerHTML = list.map(m => {
        const out = m.stock !== null && m.stock <= (cart[m.id] || 0);
        return `<button type="button" class="item" data-id="${m.id}"${out ? ' disabled' : ''}><span class="n">${esc(m.name)}</span><span><span class="p">${peso(m.price)}</span></span></button>`;
    }).join('') || '<div class="empty">No items found.</div>';
}
function total() { return Object.entries(cart).reduce((t, [id, q]) => t + byId[id].price * q, 0); }
function renderCart() {
    const ids = Object.keys(cart);
    $('cart').innerHTML = ids.length ? ids.map(id => {
        const m = byId[id], q = cart[id];
        const stk = m.stock === null ? '' : ` <span class="stk${m.stock <= 5 ? ' low' : ''}">${m.stock} in stock</span>`;
        return `<div class="line"><div>${esc(m.name)}${stk}<br><small style="color:var(--muted)">${peso(m.price)}</small></div>
            <div class="q"><button type="button" data-d="-1" data-id="${id}">−</button><b>${q}</b><button type="button" data-d="1" data-id="${id}">+</button></div></div>`;
    }).join('') : '<div class="empty">Tap an item to add it.</div>';
    const t = total();
    $('total').textContent = peso(t);
    $('cartfield').value = ids.map(id => id + ':' + cart[id]).join(',');
    const cash = $('method').value === 'cash';
    $('cashbox').style.display = cash ? '' : 'none';
    $('changebox').style.display = cash ? '' : 'none';
    const got = parseFloat($('tendered').value) || 0;
    $('change').textContent = peso(Math.max(0, got - t));
    const later = $('method').value === 'later';
    $('pay').disabled = !ids.length || (cash && got < t) || (later && !$('customer').value.trim());
    $('pay').innerHTML = later ? '<i class="fa-solid fa-print"></i> Save to tab &amp; print slip' : '<i class="fa-solid fa-print"></i> Charge &amp; print receipt';
    renderGrid();
}
function bump(id, d) {
    const m = byId[id]; const n = (cart[id] || 0) + d;
    if (n <= 0) delete cart[id];
    else if (m.stock === null || n <= m.stock) cart[id] = n;
    renderCart();
}
$('tabs').addEventListener('click', e => { const b = e.target.closest('.tab'); if (b) { section = b.dataset.s; renderTabs(); renderGrid(); } });
$('grid').addEventListener('click', e => { const b = e.target.closest('.item'); if (b && !b.disabled) bump(b.dataset.id, 1); });
$('cart').addEventListener('click', e => { const b = e.target.closest('button[data-d]'); if (b) bump(b.dataset.id, +b.dataset.d); });
$('clear').addEventListener('click', () => { cart = {}; renderCart(); });
$('search').addEventListener('input', renderGrid);
$('method').addEventListener('change', renderCart);
$('tendered').addEventListener('input', renderCart);
$('customer').addEventListener('input', renderCart);
(<?= json_encode((string)($error ? ($_POST['cart'] ?? '') : '')) ?>).split(',').forEach(p => { const [i, q] = p.split(':'); if (byId[i] && +q > 0) cart[i] = +q; });
$('form').addEventListener('submit', () => { $('pay').disabled = true; });
renderTabs(); renderCart();
</script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

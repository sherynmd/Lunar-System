<?php
require_once 'admin_auth_staff.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$message = '';
$messageType = '';

// Update stock quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $itemId = codeToId('INV', $_POST['item_id'] ?? '');
    $newQuantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_FLOAT);
    $messageType = 'error';

    if ($newQuantity === false || $newQuantity === null || $newQuantity < 0) {
        $message = 'Please enter a valid stock quantity (zero or higher).';
    } else {
        try {
            $found = transaction(function () use ($itemId, $newQuantity) {
                $row = query(
                    'SELECT quantity FROM inventory_items WHERE inventory_id = :id FOR UPDATE',
                    ['id' => $itemId]
                )->fetch();

                if (!$row) {
                    return false;
                }

                query(
                    'UPDATE inventory_items SET quantity = :quantity WHERE inventory_id = :id',
                    ['quantity' => $newQuantity, 'id' => $itemId]
                );
                query(
                    "INSERT INTO inventory_logs (inventory_id, user_id, quantity_change, reason)
                     VALUES (:id, :user_id, :amount, 'adjustment')",
                    [
                        'id' => $itemId,
                        'user_id' => $_SESSION['user_id'],
                        'amount' => $newQuantity - $row['quantity']
                    ]
                );

                return true;
            });

            $message = $found ? 'Stock quantity updated successfully.' : 'Inventory item not found.';
            $messageType = $found ? 'success' : 'error';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'The change could not be saved.';
        }
    }

    $_SESSION['inventory_message'] = $message;
    $_SESSION['inventory_message_type'] = $messageType;

    header('Location: admin_inventory.php');
    exit;
}

$inventory = [];
$rows = query(
    'SELECT i.inventory_id, i.item_code, i.item_name, i.quantity, i.unit, i.reorder_level,
            MIN(m.category) AS category, MIN(m.price) AS price
     FROM inventory_items i
     LEFT JOIN menu_item_ingredients g ON g.inventory_id = i.inventory_id
     LEFT JOIN menu_items m ON m.menu_item_id = g.menu_item_id
     GROUP BY i.inventory_id, i.item_code, i.item_name, i.quantity, i.unit, i.reorder_level
     ORDER BY i.inventory_id'
);

foreach ($rows as $row) {
    $inventory[] = [
        'id' => makeCode('INV', $row['inventory_id']),
        'code' => $row['item_code'],
        'name' => $row['item_name'],
        'category' => ucfirst($row['category'] ?? 'other'),
        'quantity' => (float)$row['quantity'],
        'unit' => $row['unit'],
        'reorder_level' => (float)$row['reorder_level'],
        'price' => (float)$row['price']
    ];
}

// Display message after redirect
if (isset($_SESSION['inventory_message'])) {
    $message = $_SESSION['inventory_message'];
    $messageType = $_SESSION['inventory_message_type'] ?? 'success';

    unset($_SESSION['inventory_message'], $_SESSION['inventory_message_type']);
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$categoryFilter = $_GET['category'] ?? 'all';
$stockFilter = $_GET['stock'] ?? 'all';

$filteredInventory = array_filter(
    $inventory,
    function ($item) use ($search, $categoryFilter, $stockFilter) {
        $matchesSearch =
            $search === '' ||
            stripos($item['id'], $search) !== false ||
            stripos((string)$item['code'], $search) !== false ||
            stripos($item['name'], $search) !== false;

        $matchesCategory =
            $categoryFilter === 'all' ||
            strtolower($item['category']) === strtolower($categoryFilter);

        $isLowStock = $item['quantity'] <= $item['reorder_level'];

        $matchesStock =
            $stockFilter === 'all' ||
            ($stockFilter === 'low' && $isLowStock) ||
            ($stockFilter === 'available' && !$isLowStock);

        return $matchesSearch && $matchesCategory && $matchesStock;
    }
);

// Summary counts
$totalItems = count($inventory);
$lowStockItems = count(array_filter(
    $inventory,
    fn($item) => $item['quantity'] <= $item['reorder_level']
));
$outOfStockItems = count(array_filter(
    $inventory,
    fn($item) => $item['quantity'] <= 0
));
$availableItems = count(array_filter(
    $inventory,
    fn($item) => $item['quantity'] > $item['reorder_level']
));

function getStockStatus($item)
{
    if ($item['quantity'] <= 0) {
        return 'Out of Stock';
    }

    if ($item['quantity'] <= $item['reorder_level']) {
        return 'Low Stock';
    }

    return 'In Stock';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management | Lunar Admin</title>

    <link rel="stylesheet" href="../css/admin/admin_inventory.css">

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
                <h2>Inventory Management</h2>
                <p>Monitor food, beverage, and available stock.</p>
            </div>

            <div class="admin-profile">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($_SESSION['fullname'] ?? 'Administrator') ?></span>
            </div>

        </header>

        <section class="page-content">

            <div class="page-heading">
                <div>
                    <h1>Inventory Overview</h1>
                    <p>Track product quantities and monitor items that need restocking.</p>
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
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <p>Total Products</p>
                        <h2><?= $totalItems ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <div>
                        <p>Available Products</p>
                        <h2><?= $availableItems ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <p>Low Stock Items</p>
                        <h2><?= $lowStockItems ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div>
                        <p>Out of Stock</p>
                        <h2><?= $outOfStockItems ?></h2>
                    </div>
                </div>

            </div>

            <!-- LOW STOCK NOTICE -->
            <?php if ($lowStockItems > 0): ?>
                <section class="stock-alert">
                    <div class="stock-alert-icon">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>

                    <div>
                        <h3>Stock Attention Needed</h3>
                        <p>
                            <?= $lowStockItems ?> item(s) have reached or fallen below their reorder level.
                            Check the inventory list and update their quantities when restocked.
                        </p>
                    </div>
                </section>
            <?php endif; ?>

            <!-- INVENTORY RECORDS -->
            <section class="inventory-section">

                <div class="section-header">
                    <div>
                        <h2>Inventory Records</h2>
                        <p>Manage your food and beverage stock quantities.</p>
                    </div>
                    <a class="add-link" href="admin_stock_item.php">
                        <i class="fa-solid fa-plus"></i> Add Item
                    </a>
                </div>

                <form method="GET" class="filter-form">

                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search product name or item code..."
                            value="<?= htmlspecialchars($search) ?>"
                        >
                    </div>

                    <select name="category">
                        <option value="all" <?= $categoryFilter === 'all' ? 'selected' : '' ?>>All Categories</option>
                        <option value="Food" <?= $categoryFilter === 'Food' ? 'selected' : '' ?>>Food</option>
                        <option value="Beverage" <?= $categoryFilter === 'Beverage' ? 'selected' : '' ?>>Beverage</option>
                    </select>

                    <select name="stock">
                        <option value="all" <?= $stockFilter === 'all' ? 'selected' : '' ?>>All Stock Levels</option>
                        <option value="available" <?= $stockFilter === 'available' ? 'selected' : '' ?>>In Stock</option>
                        <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low / Out of Stock</option>
                    </select>

                    <button type="submit" class="filter-btn">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>

                </form>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Reorder Level</th>
                                <th>Unit Price</th>
                                <th>Stock Status</th>
                                <th>Update Stock</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($filteredInventory)): ?>

                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fa-solid fa-box-open"></i>
                                        <p>No inventory items found.</p>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredInventory as $item): ?>
                                    <?php $stockStatus = getStockStatus($item); ?>

                                    <tr>
                                        <td class="item-code">
                                            <?= htmlspecialchars($item['id']) ?>
                                        </td>

                                        <td>
                                            <strong><?= htmlspecialchars($item['name']) ?></strong>
                                            <?php if ($item['code']): ?><small>#<?= htmlspecialchars($item['code']) ?></small><?php endif; ?>
                                            <a class="edit-link" href="admin_stock_item.php?edit=<?= codeToId('INV', $item['id']) ?>">Edit</a>
                                        </td>

                                        <td>
                                            <span class="category-badge <?= strtolower($item['category']) ?>">
                                                <?= htmlspecialchars($item['category']) ?>
                                            </span>
                                        </td>

                                        <td class="quantity-cell">
                                            <?= $item['quantity'] ?>
                                            <small><?= htmlspecialchars($item['unit']) ?></small>
                                        </td>

                                        <td><?= $item['reorder_level'] ?></td>

                                        <td class="price-cell">
                                            ₱<?= number_format((float)$item['price'], 2) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= strtolower(str_replace(' ', '-', $stockStatus)) ?>">
                                                <?= htmlspecialchars($stockStatus) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <form method="POST" class="stock-update-form">

                                                <input
                                                    type="hidden"
                                                    name="item_id"
                                                    value="<?= htmlspecialchars($item['id']) ?>"
                                                >

                                                <input
                                                    type="number"
                                                    name="quantity"
                                                    min="0"
                                                    step="0.01"
                                                    value="<?= $item['quantity'] ?>"
                                                    required
                                                    aria-label="New quantity for <?= htmlspecialchars($item['name']) ?>"
                                                >

                                                <button type="submit" name="update_stock" title="Save stock quantity">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>

                                            </form>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <p class="table-note">
                    Stock is saved in the database and deducted when an order is marked Completed.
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

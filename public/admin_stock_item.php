<?php
// Add a new inventory item, or edit its name, unit and warning level
require_once 'admin_auth_staff.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$editId = (int)($_GET['edit'] ?? $_POST['id'] ?? 0);
$errors = [];
$form = ['item_code' => '', 'item_name' => '', 'unit' => '', 'quantity' => '0', 'reorder_level' => '10'];

if ($editId) {
    $row = query('SELECT * FROM inventory_items WHERE inventory_id = :id', ['id' => $editId])->fetch();

    if (!$row) {
        $_SESSION['inventory_message'] = 'Inventory item not found.';
        $_SESSION['inventory_message_type'] = 'error';
        header('Location: admin_inventory.php');
        exit;
    }

    $row['reorder_level'] = (float)$row['reorder_level'];
    $form = array_replace($form, $row);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['item_code', 'item_name', 'unit', 'quantity', 'reorder_level'] as $field) {
        if (isset($_POST[$field])) $form[$field] = trim((string)$_POST[$field]);
    }

    $number = fn($v) => is_numeric($v) && $v >= 0 && $v <= 999999;

    if ($form['item_name'] === '' || strlen($form['item_name']) > 120) {
        $errors[] = 'Please enter an item name.';
    }
    if ($form['unit'] === '' || strlen($form['unit']) > 20) {
        $errors[] = 'Please enter a unit, such as pcs, kg or bottles (up to 20 characters).';
    }
    if (!$number($form['reorder_level']) || (!$editId && !$number($form['quantity']))) {
        $errors[] = 'Quantities must be zero or higher.';
    }
    if ($form['item_code'] !== '' && !preg_match('/^[A-Za-z0-9-]{1,10}$/', $form['item_code'])) {
        $errors[] = 'Item code may use letters, numbers and dashes only (max 10).';
    } elseif ($form['item_code'] !== '' && query(
        'SELECT 1 FROM inventory_items WHERE item_code = :code AND inventory_id <> :id',
        ['code' => $form['item_code'], 'id' => $editId]
    )->fetch()) {
        $errors[] = 'Another item already uses that code.';
    }
    if (query(
        'SELECT 1 FROM inventory_items WHERE LOWER(item_name) = LOWER(:name) AND inventory_id <> :id',
        ['name' => $form['item_name'], 'id' => $editId]
    )->fetch()) {
        $errors[] = 'Another inventory item already has that name.';
    }

    if (!$errors) {
        try {
            transaction(function () use ($editId, $form) {
                $values = [
                    'code' => $form['item_code'] === '' ? null : $form['item_code'],
                    'name' => $form['item_name'],
                    'unit' => $form['unit'],
                    'reorder' => round((float)$form['reorder_level'], 2)
                ];

                if ($editId) {
                    query(
                        'UPDATE inventory_items SET item_code = :code, item_name = :name, unit = :unit, reorder_level = :reorder
                         WHERE inventory_id = :id',
                        $values + ['id' => $editId]
                    );
                    return;
                }

                $quantity = round((float)$form['quantity'], 2);
                query(
                    'INSERT INTO inventory_items (item_code, item_name, unit, reorder_level, quantity)
                     VALUES (:code, :name, :unit, :reorder, :quantity)',
                    $values + ['quantity' => $quantity]
                );

                if ($quantity > 0) {
                    query(
                        "INSERT INTO inventory_logs (inventory_id, user_id, quantity_change, reason)
                         VALUES (:id, :user_id, :amount, 'restock')",
                        [
                            'id' => (int)db()->lastInsertId(),
                            'user_id' => $_SESSION['user_id'],
                            'amount' => $quantity
                        ]
                    );
                }
            });

            $_SESSION['inventory_message'] = 'Inventory item saved.';
            $_SESSION['inventory_message_type'] = 'success';
            header('Location: admin_inventory.php');
            exit;
        } catch (PDOException $problem) {
            error_log($problem->getMessage());
            $errors[] = 'The item could not be saved.';
        }
    }
}

adminHeader($editId ? 'Edit Inventory Item' : 'Add Inventory Item', 'Ingredients and supplies');
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="panel">
    <h2><?= $editId ? e(makeCode('INV', $editId)) : 'New item' ?></h2>
    <p><?= $editId ? 'To change the quantity, use "Update Stock" on the inventory list.' : 'To use it in a dish, add it as an ingredient on the Menu screen.' ?></p>

    <form method="POST" action="admin_stock_item.php" class="form-grid">
        <input type="hidden" name="id" value="<?= $editId ?>">

        <div class="field">
            <label for="item_code">Item code (optional)</label>
            <input id="item_code" name="item_code" maxlength="10" placeholder="e.g. 10501" value="<?= e($form['item_code']) ?>">
        </div>

        <div class="field">
            <label for="item_name">Item name</label>
            <input id="item_name" name="item_name" maxlength="120" required value="<?= e($form['item_name']) ?>">
        </div>
        <div class="field">
            <label for="unit">Unit</label>
            <input id="unit" name="unit" maxlength="20" required placeholder="pcs, kg, bottles" value="<?= e($form['unit']) ?>">
        </div>
        <?php if (!$editId): ?>
            <div class="field">
                <label for="quantity">Quantity now</label>
                <input type="number" id="quantity" name="quantity" min="0" step="0.01" required value="<?= e($form['quantity']) ?>">
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="reorder_level">Warn when it reaches</label>
            <input type="number" id="reorder_level" name="reorder_level" min="0" step="0.01" required value="<?= e($form['reorder_level']) ?>">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Save item</button>
            <a href="admin_inventory.php" class="btn light">Back to inventory</a>
        </div>
    </form>
</section>
<?php adminFooter(); ?>

<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

// A number from 0 to 999999, or null if it is not one
function amount($value)
{
    $value = trim((string)$value);

    if ($value === '') return 0.0;

    return is_numeric($value) && $value >= 0 && $value <= 999999 ? round((float)$value, 2) : null;
}

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {
    query(
        'UPDATE menu_items SET is_available = 1 - is_available WHERE menu_item_id = :id',
        ['id' => (int)($_POST['id'] ?? 0)]
    );
    flashAndGo('admin_menu.php', 'Availability updated.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_item'])) {
    $editId = (int)($_POST['id'] ?? 0);
    $form = [
        'item_name' => trim($_POST['item_name'] ?? ''),
        'category' => $_POST['category'] ?? '',
        'section' => trim($_POST['section'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'is_available' => isset($_POST['is_available']) ? 1 : 0,
        'ingredients' => is_array($_POST['ingredients'] ?? null) ? $_POST['ingredients'] : [],
        'create_stock' => isset($_POST['create_stock']),
        'stock_unit' => trim($_POST['stock_unit'] ?? 'servings'),
        'stock_quantity' => trim($_POST['stock_quantity'] ?? '0'),
        'stock_reorder' => trim($_POST['stock_reorder'] ?? '10')
    ];

    $price = amount($form['price']);

    if ($form['item_name'] === '' || strlen($form['item_name']) > 120) {
        $errors[] = 'Please enter an item name (up to 120 characters).';
    }
    if (strlen($form['section']) > 60) {
        $errors[] = 'The section name is too long.';
    }
    if (!in_array($form['category'], ['food', 'beverage'], true)) {
        $errors[] = 'Please choose a category.';
    }
    if (!$price) {
        $errors[] = 'Please enter a price greater than zero.';
    }
    if (strlen($form['description']) > 1000) {
        $errors[] = 'The description is too long.';
    }
    if (query(
        'SELECT 1 FROM menu_items WHERE LOWER(item_name) = LOWER(:name) AND menu_item_id <> :id',
        ['name' => $form['item_name'], 'id' => $editId]
    )->fetch()) {
        $errors[] = 'Another menu item already has that name.';
    }

    $used = [];
    foreach ($form['ingredients'] as $inventoryId => $value) {
        $quantity = amount(is_string($value) ? $value : 'x');

        if ($quantity === null) {
            $errors[] = 'Ingredient amounts must be zero or higher.';
            break;
        }
        if ($quantity > 0) $used[(int)$inventoryId] = $quantity;
    }

    $stockQuantity = amount($form['stock_quantity']);
    $stockReorder = amount($form['stock_reorder']);

    if ($form['create_stock']) {
        if ($form['stock_unit'] === '' || strlen($form['stock_unit']) > 20
            || $stockQuantity === null || $stockReorder === null) {
            $errors[] = 'Please complete the new stock record.';
        }
        if (query(
            'SELECT 1 FROM inventory_items WHERE LOWER(item_name) = LOWER(:name)',
            ['name' => $form['item_name']]
        )->fetch()) {
            $errors[] = 'A stock item with this name already exists. Enter its amount under ingredients instead.';
        }
    }

    if (!$errors) {
        try {
            transaction(function () use ($editId, $form, $price, $used, $stockQuantity, $stockReorder) {
                $values = [
                    'name' => $form['item_name'],
                    'category' => $form['category'],
                    'section' => $form['section'] === '' ? null : $form['section'],
                    'description' => $form['description'],
                    'price' => $price,
                    'available' => $form['is_available']
                ];

                if ($editId) {
                    if (!query('SELECT 1 FROM menu_items WHERE menu_item_id = :id', ['id' => $editId])->fetch()) {
                        throw new BookingError('That menu item no longer exists.');
                    }
                    query(
                        'UPDATE menu_items SET item_name = :name, category = :category, section = :section,
                         description = :description, price = :price, is_available = :available
                         WHERE menu_item_id = :id',
                        $values + ['id' => $editId]
                    );
                    $id = $editId;
                } else {
                    query(
                        'INSERT INTO menu_items (item_name, category, section, description, price, is_available)
                         VALUES (:name, :category, :section, :description, :price, :available)',
                        $values
                    );
                    $id = (int)db()->lastInsertId();
                }

                query('DELETE FROM menu_item_ingredients WHERE menu_item_id = :id', ['id' => $id]);

                if ($form['create_stock']) {
                    query(
                        'INSERT INTO inventory_items (item_name, unit, quantity, reorder_level)
                         VALUES (:name, :unit, :quantity, :reorder)',
                        [
                            'name' => $form['item_name'],
                            'unit' => $form['stock_unit'],
                            'quantity' => $stockQuantity,
                            'reorder' => $stockReorder
                        ]
                    );
                    $stockId = (int)db()->lastInsertId();
                    $used[$stockId] = 1;    // one unit for each order

                    if ($stockQuantity > 0) {
                        query(
                            "INSERT INTO inventory_logs (inventory_id, user_id, quantity_change, reason)
                             VALUES (:id, :user_id, :amount, 'restock')",
                            ['id' => $stockId, 'user_id' => $_SESSION['user_id'], 'amount' => $stockQuantity]
                        );
                    }
                }

                foreach ($used as $inventoryId => $quantity) {
                    query(
                        'INSERT INTO menu_item_ingredients (menu_item_id, inventory_id, quantity_used)
                         VALUES (:item, :stock, :quantity)',
                        ['item' => $id, 'stock' => $inventoryId, 'quantity' => $quantity]
                    );
                }
            });

            flashAndGo('admin_menu.php', 'Menu item saved.');
        } catch (BookingError $problem) {
            $errors[] = $problem->getMessage();
        } catch (PDOException $problem) {
            error_log($problem->getMessage());
            $errors[] = 'The item could not be saved.';
        }
    }
}

// Fill the form for editing, or start empty
if ($form === null) {
    $form = [
        'item_name' => '', 'category' => 'food', 'section' => '', 'price' => '', 'description' => '',
        'is_available' => 1, 'ingredients' => [], 'create_stock' => false,
        'stock_unit' => 'servings', 'stock_quantity' => '0', 'stock_reorder' => '10'
    ];

    if ($editId) {
        $row = query('SELECT * FROM menu_items WHERE menu_item_id = :id', ['id' => $editId])->fetch();

        if (!$row) {
            flashAndGo('admin_menu.php', 'Menu item not found.', 'error');
        }

        $form = array_replace($form, $row);
        foreach (query(
            'SELECT inventory_id, quantity_used FROM menu_item_ingredients WHERE menu_item_id = :id',
            ['id' => $editId]
        ) as $g) {
            $form['ingredients'][$g['inventory_id']] = (float)$g['quantity_used'];
        }
    }
}

$stock = query('SELECT inventory_id, item_name, unit FROM inventory_items ORDER BY item_name')->fetchAll();
$items = query('SELECT * FROM menu_items ORDER BY category, section, item_name')->fetchAll();

$sectionNames = [];
foreach ($items as $item) {
    $sectionNames[$item['section'] ?: ($item['category'] === 'food' ? 'Food' : 'Drink')] = true;
}
ksort($sectionNames);

$recipes = [];
foreach (query(
    'SELECT g.menu_item_id, g.quantity_used, i.item_name, i.unit
     FROM menu_item_ingredients g
     JOIN inventory_items i ON i.inventory_id = g.inventory_id'
) as $g) {
    $recipes[$g['menu_item_id']][] = (float)$g['quantity_used'] . ' ' . $g['unit'] . ' ' . $g['item_name'];
}

adminHeader('Menu', 'Food and drinks that customers can pre-order');
?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<section class="panel" id="itemForm">
    <h2><?= $editId ? 'Edit menu item' : 'Add a menu item' ?></h2>

    <form method="POST" action="admin_menu.php" class="form-grid">
        <input type="hidden" name="id" value="<?= $editId ?>">

        <div class="field">
            <label for="item_name">Item name</label>
            <input id="item_name" name="item_name" maxlength="120" required value="<?= e($form['item_name']) ?>">
        </div>
        <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="food" <?= $form['category'] === 'food' ? 'selected' : '' ?>>Food</option>
                <option value="beverage" <?= $form['category'] === 'beverage' ? 'selected' : '' ?>>Drink</option>
            </select>
        </div>
        <div class="field">
            <label for="section">Section (for example Rum or Pasta)</label>
            <input id="section" name="section" maxlength="60" list="sections" value="<?= e($form['section']) ?>">
            <datalist id="sections">
                <?php foreach (query('SELECT DISTINCT section FROM menu_items WHERE section IS NOT NULL ORDER BY section') as $s): ?>
                    <option value="<?= e($s['section']) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="field">
            <label for="price">Price (₱)</label>
            <input type="number" id="price" name="price" min="0.01" max="999999" step="0.01" required value="<?= e($form['price']) ?>">
        </div>
        <div class="field">
            <label class="check">
                <input type="checkbox" name="is_available" <?= $form['is_available'] ? 'checked' : '' ?>>
                Available to customers
            </label>
        </div>
        <div class="field wide">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="2" maxlength="1000"><?= e($form['description']) ?></textarea>
        </div>

        <fieldset>
            <legend>Ingredients used for ONE order (leave blank if not used)</legend>
            <p class="hint">Stock is deducted by these amounts when an order is completed.</p>
            <div class="ingredient-list">
                <?php foreach ($stock as $s): ?>
                    <label class="ingredient">
                        <span><?= e($s['item_name']) ?> (<?= e($s['unit']) ?>)</span>
                        <input type="number" name="ingredients[<?= (int)$s['inventory_id'] ?>]" min="0" step="0.01"
                               value="<?= e($form['ingredients'][$s['inventory_id']] ?? '') ?>">
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>New stock record (optional)</legend>
            <label class="check">
                <input type="checkbox" name="create_stock" <?= $form['create_stock'] ? 'checked' : '' ?>>
                Also add this item to the inventory, using 1 unit per order
            </label>
            <div class="form-grid" style="margin-top:14px">
                <div class="field">
                    <label for="stock_unit">Unit</label>
                    <input id="stock_unit" name="stock_unit" maxlength="20" value="<?= e($form['stock_unit']) ?>">
                </div>
                <div class="field">
                    <label for="stock_quantity">Quantity now</label>
                    <input type="number" id="stock_quantity" name="stock_quantity" min="0" step="0.01" value="<?= e($form['stock_quantity']) ?>">
                </div>
                <div class="field">
                    <label for="stock_reorder">Warn when it reaches</label>
                    <input type="number" id="stock_reorder" name="stock_reorder" min="0" step="0.01" value="<?= e($form['stock_reorder']) ?>">
                </div>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" name="save_item" class="btn">Save item</button>
            <?php if ($editId): ?><a href="admin_menu.php" class="btn light">Cancel editing</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Menu items (<?= count($items) ?>)</h2>
    <p>Hidden items stay in past orders but customers cannot order them.</p>

    <div class="item-finder">
        <input type="search" id="itemSearch" placeholder="Search an item..." autocomplete="off" aria-label="Search menu items">
        <select id="itemSection" aria-label="Filter by section">
            <option value="">All sections</option>
            <?php foreach ($sectionNames as $name => $unused): ?>
                <option value="<?= e($name) ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="itemStatus" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Available">Available</option>
            <option value="Hidden">Hidden</option>
        </select>
        <a class="btn light" href="#itemForm">+ Add item</a>
        <span id="itemCount" class="hint"></span>
    </div>

    <div class="table-wrapper menu-scroll">
        <table>
            <thead>
                <tr><th>Item</th><th>Section</th><th>Price</th><th>Uses per order</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $sectionName = $item['section'] ?: ($item['category'] === 'food' ? 'Food' : 'Drink'); ?>
                    <tr class="item-row" data-name="<?= e(strtolower($item['item_name'])) ?>" data-section="<?= e($sectionName) ?>" data-status="<?= $item['is_available'] ? 'Available' : 'Hidden' ?>">
                        <td><strong><?= e($item['item_name']) ?></strong></td>
                        <td><?= e($sectionName) ?></td>
                        <td>₱<?= number_format((float)$item['price'], 2) ?></td>
                        <td><?= e(implode(', ', $recipes[$item['menu_item_id']] ?? ['Not tracked'])) ?></td>
                        <td>
                            <span class="status-badge <?= $item['is_available'] ? 'in-stock' : 'out-of-stock' ?>">
                                <?= $item['is_available'] ? 'Available' : 'Hidden' ?>
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn light" href="admin_menu.php?edit=<?= (int)$item['menu_item_id'] ?>#itemForm">Edit</a>
                                <form method="POST" action="admin_menu.php">
                                    <input type="hidden" name="id" value="<?= (int)$item['menu_item_id'] ?>">
                                    <button type="submit" name="toggle" class="btn light"><?= $item['is_available'] ? 'Hide' : 'Show' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<button type="button" id="toTop" class="to-top" aria-label="Back to top" title="Back to top"><i class="fa-solid fa-arrow-up"></i></button>

<style>
.item-finder { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 14px 0; }
.item-finder input[type=search] { flex: 1 1 220px; min-width: 0; padding: 10px 12px; border: 1px solid #d8cfe0; border-radius: 6px; font: inherit; font-size: 13px; }
.item-finder select { padding: 10px 12px; border: 1px solid #d8cfe0; border-radius: 6px; font: inherit; font-size: 13px; background: #fff; max-width: 100%; }
.item-row[hidden] { display: none; }
.menu-scroll { max-height: 65vh; overflow-y: auto; border: 1px solid #efe8f3; border-radius: 8px; }
.menu-scroll thead th { position: sticky; top: 0; z-index: 2; background: #f7f3fa; }
.to-top { position: fixed; right: 22px; bottom: 22px; z-index: 50; width: 46px; height: 46px; border: 0; border-radius: 50%;
    background: #1E0427; color: #16e6ff; font-size: 17px; cursor: pointer; box-shadow: 0 6px 18px rgba(0,0,0,.3); display: none; }
.to-top.show { display: grid; place-items: center; }
</style>
<script>
(function () {
    var rows = document.querySelectorAll('.item-row'), search = document.getElementById('itemSearch'),
        section = document.getElementById('itemSection'), status = document.getElementById('itemStatus'),
        count = document.getElementById('itemCount');

    function apply() {
        var text = search.value.trim().toLowerCase(), shown = 0;
        rows.forEach(function (row) {
            var ok = (!text || row.dataset.name.indexOf(text) !== -1)
                && (!section.value || row.dataset.section === section.value)
                && (!status.value || row.dataset.status === status.value);
            row.hidden = !ok;
            if (ok) shown++;
        });
        count.textContent = shown + ' of ' + rows.length + ' shown';
    }
    [search, section, status].forEach(function (el) { el.addEventListener('input', apply); });
    apply();

    var top = document.getElementById('toTop'), main = document.querySelector('.main-content');
    function toggle() { top.classList.toggle('show', (window.scrollY || (main && main.scrollTop) || 0) > 400); }
    window.addEventListener('scroll', toggle); if (main) main.addEventListener('scroll', toggle);
    top.addEventListener('click', function () {
        window.scrollTo({top: 0, behavior: 'smooth'}); if (main) main.scrollTo({top: 0, behavior: 'smooth'});
    });
})();
</script>
<?php adminFooter(); ?>

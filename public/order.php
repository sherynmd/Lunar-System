<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
requireCustomer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Arrived from the reservation page: the form below is pre-filled
    unset($_SESSION['pending_order'], $_SESSION['confirmed_order']);
} elseif (!isset($_GET['back'])) {
    unset($_SESSION['ticket_order']);
}

// A fresh visit from a menu link starts without an old reservation
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['back'])) {
    unset($_SESSION['reservation_draft']);
}

// Form values: what was just sent, then the reservation, then the account
$user = currentUser();
$prefill = $_POST + ($_SESSION['reservation_draft'] ?? []) + [
    'customer_name' => $user['fullname'],
    'email' => $user['email'],
    'phone' => $user['phone']
];

$menu = [];

foreach (loadMenu() as $item) {
    $menu[$item['section']][] = $item;
}

$submitted = false;
$error = '';

function peso($amount) {
    return '₱' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lunar | Food and Beverage Pre-Order</title>

    <link rel="stylesheet" href="../css/order.css?v=1">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('services'); ?>

<main>

    <section class="page-banner">
        <p class="eyebrow">SERVICE NO. 02</p>
        <h1>Food & Beverage <span>Pre-Order</span></h1>
        <p>Choose your favorites in advance and have them prepared for your visit.</p>
    </section>

    <?php if ($error): ?>
        <div class="alert error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($submitted): ?>

        <section class="confirmation">
            <div class="success-icon">✓</div>
            <p class="eyebrow">ORDER PREVIEW</p>
            <h2>Your Order Details</h2>
            <p class="confirmation-text">
                Your selections have been received on this page.
                Please review the details below.
            </p>

            <div class="order-details">
                <h3>Customer Information</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($customerName) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($phone) ?></p>

                <h3>Reservation Information</h3>
                <p><strong>Date:</strong> <?= htmlspecialchars($reservationDate) ?></p>
                <p><strong>Time:</strong> <?= htmlspecialchars($reservationTime) ?></p>
                <p><strong>Table:</strong> <?= htmlspecialchars($tableNumber ?: 'To be assigned') ?></p>
                <p><strong>Guests:</strong> <?= htmlspecialchars((string)$guests) ?></p>

                <h3>Selected Items</h3>

                <div class="summary-list">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="summary-item">
                            <span>
                                <?= htmlspecialchars($item['name']) ?>
                                × <?= $item['quantity'] ?>
                            </span>
                            <strong><?= peso($item['subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-row">
                    <span>Total Amount</span>
                    <strong><?= peso($total) ?></strong>
                </div>

                <?php if ($notes !== ''): ?>
                    <p class="notes"><strong>Special Requests:</strong>
                        <?= nl2br(htmlspecialchars($notes)) ?>
                    </p>
                <?php endif; ?>
            </div>

            <p class="preview-notice">
                This is an order preview only. Your order has not yet been
                saved or paid for.
            </p>

            <a href="order.php" class="primary-button">PLACE ANOTHER ORDER</a>
            <a href="services.php" class="back-link">Back to Services</a>
        </section>

    <?php else: ?>

        <form action="revieworder.php" method="POST" id="orderForm">

            <section class="form-section">
                <div class="section-heading">
                    <p class="eyebrow">STEP 01</p>
                    <h2>Reservation Details</h2>
                    <p>Provide the details of your upcoming visit.</p>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label for="customer_name">Full Name *</label>
                        <input type="text" id="customer_name"
                               name="customer_name" required
                               value="<?= htmlspecialchars((string)($prefill['customer_name'] ?? '')) ?>"
                               placeholder="Enter your full name">
                    </div>

                    <div class="input-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email"
                               required
                               value="<?= htmlspecialchars((string)($prefill['email'] ?? '')) ?>"
                               placeholder="Enter your email">
                    </div>

                    <div class="input-group">
                        <label for="phone">Contact Number *</label>
                        <input type="tel" id="phone" name="phone"
                               required
                               value="<?= htmlspecialchars((string)($prefill['phone'] ?? '')) ?>"
                               placeholder="Enter your contact number">
                    </div>

                    <div class="input-group">
                        <label for="reservation_date">Reservation Date *</label>
                        <input type="date" id="reservation_date"
                               name="reservation_date" required
                               min="<?= date('Y-m-d') ?>"
                               value="<?= htmlspecialchars((string)($prefill['reservation_date'] ?? '')) ?>">
                    </div>

                    <div class="input-group">
                        <label for="reservation_time">Reservation Time *</label>
                        <input type="time" id="reservation_time"
                               name="reservation_time" required
                               value="<?= htmlspecialchars((string)($prefill['reservation_time'] ?? '')) ?>">
                    </div>

                    <div class="input-group">
                        <label for="table_number">Table Number</label>
                        <input type="text" id="table_number"
                               name="table_number"
                               value="<?= htmlspecialchars((string)($prefill['table_number'] ?? '')) ?>"
                               placeholder="Enter reserved table number">
                    </div>

                    <div class="input-group">
                        <label for="guests">Number of Guests *</label>
                        <input type="number" id="guests" name="guests"
                               min="1" max="30" required
                               value="<?= htmlspecialchars((string)($prefill['guests'] ?? '2')) ?>">
                    </div>
                </div>
            </section>

            <section class="form-section menu-section">
                <div class="section-heading">
                    <p class="eyebrow">STEP 02</p>
                    <h2>Choose Your Order</h2>
                    <p>Select the food and beverages you want to pre-order.</p>
                </div>

                <div class="menu-finder">
                    <div class="menu-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="menuSearch" placeholder="Search the menu (for example: pasta, mojito)" autocomplete="off" aria-label="Search the menu">
                    </div>
                    <div class="menu-tabs" id="menuTabs" role="tablist">
                        <button type="button" class="menu-tab active" data-cat="all">All</button>
                        <?php foreach ($menu as $category => $items): ?>
                            <button type="button" class="menu-tab" data-cat="<?= htmlspecialchars($category) ?>"><?= htmlspecialchars($category) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <p class="menu-empty" id="menuEmpty" hidden>No menu item matches your search.</p>

                <?php foreach ($menu as $category => $items): ?>

                    <div class="menu-category" data-cat="<?= htmlspecialchars($category) ?>">
                        <h3><?= htmlspecialchars($category) ?></h3>

                        <div class="menu-grid">
                            <?php foreach ($items as $item): ?>

                                <article class="menu-card" data-search="<?= htmlspecialchars(strtolower($item['name'] . ' ' . $item['description'])) ?>">
                                    <div class="menu-card-info">
                                        <h4><?= htmlspecialchars($item['name']) ?></h4>
                                        <?php if ($item['description'] !== ''): ?><p><?= htmlspecialchars($item['description']) ?></p><?php endif; ?>
                                        <strong><?= peso($item['price']) ?></strong>
                                    </div>

                                    <div class="quantity-control">
                                        <label for="<?= $item['id'] ?>">Qty.</label>
                                        <input
                                            type="number"
                                            id="<?= $item['id'] ?>"
                                            name="quantity[<?= $item['id'] ?>]"
                                            class="quantity-input"
                                            min="0"
                                            max="50"
                                            value="<?= htmlspecialchars($_POST['quantity'][$item['id']] ?? '0') ?>"
                                            data-price="<?= $item['price'] ?>"
                                        >
                                    </div>
                                </article>

                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php endforeach; ?>
            </section>

            <section class="form-section">
                <div class="section-heading">
                    <p class="eyebrow">STEP 03</p>
                    <h2>Special Requests</h2>
                    <p>Let us know if you have any additional instructions.</p>
                </div>

                <textarea name="notes" rows="4"
                          placeholder="Optional requests or instructions..."><?= htmlspecialchars((string)($prefill['notes'] ?? '')) ?></textarea>
            </section>

            <section class="order-summary">
                <div>
                    <p class="eyebrow">YOUR ORDER</p>
                    <h2>Order Summary</h2>
                    <p id="itemCount">0 items selected</p>
                </div>

                <div class="summary-total">
                    <span>Estimated Total</span>
                    <strong id="estimatedTotal">₱0.00</strong>
                </div>
            </section>

            <div class="form-actions">
                <a href="services.php" class="secondary-button">CANCEL</a>
                <button type="submit" class="primary-button">
                    REVIEW MY ORDER
                </button>
            </div>

        </form>

    <?php endif; ?>

</main>

<footer>
    <p>© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</p>
    <p><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></p>
</footer>

<script>
const quantityInputs = document.querySelectorAll('.quantity-input');
const estimatedTotal = document.getElementById('estimatedTotal');
const itemCount = document.getElementById('itemCount');

function updateOrderSummary() {
    let total = 0;
    let count = 0;

    quantityInputs.forEach(input => {
        const quantity = Math.max(0, Math.min(50, Number(input.value) || 0));
        const price = Number(input.dataset.price);

        total += quantity * price;
        count += quantity;
    });

    estimatedTotal.textContent = '₱' + total.toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    itemCount.textContent = count + (count === 1 ? ' item selected' : ' items selected');
}

quantityInputs.forEach(input => {
    input.addEventListener('input', updateOrderSummary);
});

updateOrderSummary();

// Pick a category or search the menu, so there is no long scrolling
const menuSearch = document.getElementById('menuSearch');
const menuTabs = document.getElementById('menuTabs');
const menuEmpty = document.getElementById('menuEmpty');
let activeCategory = 'all';

function filterMenu() {
    const text = menuSearch.value.trim().toLowerCase();
    let shown = 0;

    document.querySelectorAll('.menu-category').forEach(block => {
        const inCategory = text !== '' || activeCategory === 'all' || block.dataset.cat === activeCategory;
        let visible = 0;

        block.querySelectorAll('.menu-card').forEach(card => {
            const match = inCategory && (text === '' || card.dataset.search.includes(text));
            card.hidden = !match;
            if (match) visible++;
        });

        block.hidden = visible === 0;
        shown += visible;
    });

    menuEmpty.hidden = shown > 0;
}

menuTabs.addEventListener('click', event => {
    const tab = event.target.closest('.menu-tab');
    if (!tab) return;

    activeCategory = tab.dataset.cat;
    menuSearch.value = '';
    menuTabs.querySelectorAll('.menu-tab').forEach(t => t.classList.toggle('active', t === tab));
    filterMenu();
    document.querySelector('.menu-finder').scrollIntoView({behavior: 'smooth', block: 'start'});
});

menuSearch.addEventListener('input', () => {
    if (menuSearch.value.trim() !== '') {
        activeCategory = 'all';
        menuTabs.querySelectorAll('.menu-tab').forEach(t => t.classList.toggle('active', t.dataset.cat === 'all'));
    }
    filterMenu();
});

// Pressing Enter in the search box must not submit the order form
menuSearch.addEventListener('keydown', event => {
    if (event.key === 'Enter') event.preventDefault();
});
</script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

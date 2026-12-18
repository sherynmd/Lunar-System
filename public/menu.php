<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$groups = [];

try {
    foreach (loadMenu() as $item) {
        $groups[$item['section']][] = $item;
    }
} catch (PDOException $problem) {
    error_log($problem->getMessage());
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/menu.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>

<?php userNav(''); ?>

<main>
    <section class="menu-banner">
        <p class="eyebrow">EAT AND DRINK</p>
        <h1>Our <span>Menu</span></h1>
        <p>Order ahead and have your favorites prepared for your visit.</p>
        <a href="order.php" class="order-button">Pre-order now</a>
    </section>

    <?php if (!$groups): ?>
        <p class="menu-empty">The menu is not available right now. Please check again soon.</p>
    <?php endif; ?>

    <?php foreach ($groups as $category => $items): ?>
        <section class="menu-section">
            <h2><?= e($category) ?></h2>
            <div class="menu-grid">
                <?php foreach ($items as $item): ?>
                    <article class="menu-card">
                        <div class="menu-line">
                            <h3><?= e($item['name']) ?></h3>
                            <strong>₱<?= number_format($item['price'], 2) ?></strong>
                        </div>
                        <?php if ($item['description'] !== ''): ?><p><?= e($item['description']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>

<footer>
    <p>© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</p>
    <p><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></p>
</footer>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

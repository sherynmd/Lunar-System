<?php
// Page frame for the newer admin screens

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Saves a one-time message and reloads the page
function flashAndGo($page, $message, $type = 'success')
{
    $_SESSION['admin_flash'] = [$message, $type];
    header('Location: ' . $page);
    exit;
}

function adminHeader($title, $subtitle)
{
    [$message, $type] = $_SESSION['admin_flash'] ?? ['', 'success'];
    unset($_SESSION['admin_flash']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Lunar Admin</title>
    <link rel="stylesheet" href="../css/admin/admin_inventory.css">
    <link rel="stylesheet" href="../css/admin/admin_modules.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h2><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:80px;width:auto;display:block;margin:0 auto"></h2>
            <span><?= ($_SESSION['role'] ?? '') === 'staff' ? 'CASHIER PANEL' : 'ADMIN PANEL' ?></span>
        </div>
        <?php include __DIR__ . '/admin_nav.php'; ?>
        <div class="sidebar-bottom">
            <a href="admin_logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" aria-label="Open menu"
                    onclick="document.getElementById('sidebar').classList.toggle('show')">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-title">
                <h2><?= e($title) ?></h2>
                <p><?= e($subtitle) ?></p>
            </div>
            <div class="admin-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= e($_SESSION['fullname'] ?? (($_SESSION['role'] ?? '') === 'staff' ? 'Cashier' : 'Administrator')) ?></span>
            </div>
        </header>
        <section class="page-content">
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div>
            <?php endif; ?>
    <?php
}

function adminFooter()
{
    ?>
        </section>
    </main>
</div>
<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>
    <?php
}

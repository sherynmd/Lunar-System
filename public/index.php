<?php
// Sends each visitor to the right starting page (for localhost/Lunar/public/)
require_once dirname(__DIR__) . '/includes/auth.php';

$role = $_SESSION['role'] ?? '';

if (!isset($_SESSION['user_id'])) {
    $page = 'landingpage.php';
} elseif ($role === 'admin') {
    $page = 'admin_dashboard.php';
} elseif ($role === 'staff') {
    $page = 'pos.php';
} else {
    $page = 'homepage.php';
}

header('Location: ' . $page);
exit;
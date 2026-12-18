<?php
// QR code image for a paid food order or ticket
require_once dirname(__DIR__) . '/includes/orders.php';

$type = ($_GET['type'] ?? '') === 'ticket' ? 'ticket' : 'food';
$userId = $_SESSION['user_id'] ?? 0;
$row = $userId ? qrRecord($type, (int)($_GET['id'] ?? 0)) : null;

// Only the owner (or an admin) may see a code
if (!$row || $row['qr_status'] !== 'unused'
    || ($row['user_id'] != $userId && ($_SESSION['role'] ?? '') !== 'admin')) {
    http_response_code(404);
    exit('QR code not found.');
}

$image = LunarQR::png('LUNAR:' . $row['token']);

ob_end_clean();
header('Content-Type: image/png');
header('Content-Disposition: inline; filename="' . $row['code'] . '.png"');
header('Cache-Control: private, no-store');
echo $image;

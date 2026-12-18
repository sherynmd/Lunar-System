<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
requireCustomer();

$userId = (int)$_SESSION['user_id'];

// Small request used by the bell icon to refresh the number
if (isset($_GET['count'])) {
    header('Content-Type: application/json');
    echo json_encode(['unread' => unreadNotifications($userId)]);
    exit;
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$notifications = latestNotifications($userId, 100);
$icons = ['reservation' => 'fa-calendar-check', 'food_order' => 'fa-utensils', 'ticket' => 'fa-ticket', 'message' => 'fa-envelope'];

// Opening this page counts as reading everything (the new ones still show highlighted below)
try {
    query('UPDATE notifications SET is_read = 1 WHERE user_id = :id AND is_read = 0', ['id' => $userId]);
} catch (Throwable $problem) {
    error_log($problem->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/notifications.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>
<?php userNav(''); ?>

<main class="notif-page">
    <h1>My <span>Notifications</span></h1>
    <p class="intro">Updates about your table reservations, food orders, tickets and the replies to your messages.</p>

    <?php if (!$notifications): ?>
        <div class="notif-empty"><i class="fa-regular fa-bell"></i><p>You have no notifications yet.</p></div>
    <?php endif; ?>

    <?php foreach ($notifications as $n): ?>
        <article class="notif<?= $n['is_read'] ? '' : ' new' ?>" id="n<?= (int)$n['notification_id'] ?>">
            <i class="fa-solid <?= $icons[$n['type']] ?? 'fa-bell' ?>"></i>
            <div>
                <h2><?= e($n['title']) ?><?= $n['is_read'] ? '' : ' <em>NEW</em>' ?></h2>
                <p><?= nl2br(e($n['body'])) ?></p>
                <footer>
                    <small><?= e(date('M d, Y h:i A', strtotime($n['created_at']))) ?></small>
                    <?php if ($n['type'] === 'message'): ?>
                        <a href="contact.php">Send another message</a>
                    <?php else: ?>
                        <a href="<?= e($n['link']) ?>">View details</a>
                    <?php endif; ?>
                </footer>
            </div>
        </article>
    <?php endforeach; ?>
</main>
</body>
</html>

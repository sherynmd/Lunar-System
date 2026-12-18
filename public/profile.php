<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/payments.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user = currentUser();

if (empty($user['user_id'])) {
    header('Location: logout.php');
    exit;
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$form = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['email_qr'])) {
        $type = ($_POST['type'] ?? '') === 'ticket' ? 'ticket' : 'food';
        $row = qrRecord($type, (int)($_POST['id'] ?? 0));

        if (!$row || $row['user_id'] != $user['user_id'] || $row['qr_status'] !== 'unused') {
            $errors[] = 'There is no QR code to send for that booking.';
        } elseif (!mailReady()) {
            $errors[] = 'Email is not set up yet. You can show the QR code on this page.';
        } elseif (time() - ($_SESSION['last_qr_email'] ?? 0) < 60) {
            $errors[] = 'Please wait a minute before sending another email.';
        } else {
            $_SESSION['last_qr_email'] = time();

            if (emailQr($type, $row['id'], true)) {
                $_SESSION['profile_message'] = 'The QR code was sent to ' . $row['contact_email'] . '.';
            } else {
                $errors[] = 'The email could not be sent. Please try again later.';
            }
        }

    } elseif (isset($_POST['save_details'])) {
        $form['fullname'] = trim($_POST['fullname'] ?? '');
        $form['email'] = strtolower(trim($_POST['email'] ?? ''));
        $form['phone'] = trim($_POST['phone'] ?? '');
        $emailChanged = $form['email'] !== strtolower($user['email']);

        if ($form['fullname'] === '' || strlen($form['fullname']) > 120) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^09[0-9]{9}$/', $form['phone'])) {
            $errors[] = 'Please enter a valid Philippine mobile number.';
        }
        if ($emailChanged && !password_verify($_POST['password_check'] ?? '', $user['password_hash'])) {
            $errors[] = 'Enter your current password to change your email.';
        }
        if (!$errors && query(
            'SELECT 1 FROM users WHERE email = :email AND user_id <> :id',
            ['email' => $form['email'], 'id' => $user['user_id']]
        )->fetch()) {
            $errors[] = 'That email address is already registered.';
        }

        if (!$errors) {
            query(
                'UPDATE users SET fullname = :fullname, email = :email, phone = :phone
                 WHERE user_id = :id',
                [
                    'fullname' => $form['fullname'],
                    'email' => $form['email'],
                    'phone' => $form['phone'],
                    'id' => $user['user_id']
                ]
            );
            $_SESSION['fullname'] = $form['fullname'];
            $_SESSION['email'] = $form['email'];
            $_SESSION['profile_message'] = 'Your details were updated.';
        }

    } elseif (isset($_POST['change_password'])) {
        $new = $_POST['new_password'] ?? '';

        if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'The new password must contain at least 8 characters.';
        } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
            $errors[] = 'The new passwords do not match.';
        } else {
            query(
                'UPDATE users SET password_hash = :hash WHERE user_id = :id',
                ['hash' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['user_id']]
            );
            session_regenerate_id(true);
            $_SESSION['profile_message'] = 'Your password was changed.';
        }
    }

    if (!$errors) {
        header('Location: profile.php');
        exit;
    }
}

$message = $_SESSION['profile_message'] ?? '';
unset($_SESSION['profile_message']);

$mine = ['id' => $user['user_id']];

$reservations = query(
    'SELECT r.reservation_id, r.reservation_date, r.start_time, r.guest_count,
            r.status, t.table_number
     FROM reservations r
     LEFT JOIN restaurant_tables t ON t.table_id = r.table_id
     WHERE r.user_id = :id ORDER BY r.reservation_id DESC',
    $mine
)->fetchAll();

$orders = query(
    'SELECT o.food_order_id, o.pickup_at, o.status,
            SUM(i.quantity * i.unit_price) AS total
     FROM food_orders o
     JOIN food_order_items i ON i.food_order_id = o.food_order_id
     WHERE o.user_id = :id
     GROUP BY o.food_order_id, o.pickup_at, o.status
     ORDER BY o.food_order_id DESC',
    $mine
)->fetchAll();

$tickets = query(
    'SELECT t.ticket_order_id, t.quantity, t.unit_price, t.status,
            e.event_name, e.event_date
     FROM ticket_orders t
     JOIN events e ON e.event_id = t.event_id
     WHERE t.user_id = :id ORDER BY t.ticket_order_id DESC',
    $mine
)->fetchAll();

$isAdmin = $user['role'] === 'admin';

// Buttons under a food order or ticket: pay online, or show the QR code
function bookingActions($type, $id, $status)
{
    $payment = orderPayment($type . '_order_id', $id);
    $row = qrRecord($type, $id);

    if ($row && $row['qr_status'] === 'unused') {
        echo '<details class="qr-details"><summary>Show QR code</summary>'
            . '<img src="qr.php?type=' . $type . '&amp;id=' . (int)$id . '" width="220" height="220"'
            . ' loading="lazy" alt="QR code for ' . e($row['code']) . '"></details>';

        if (mailReady()) {
            echo '<form method="POST" class="inline-form">'
                . '<input type="hidden" name="type" value="' . $type . '">'
                . '<input type="hidden" name="id" value="' . (int)$id . '">'
                . '<button type="submit" name="email_qr">Email me the QR code</button></form>';
        }
    }

    if ($payment && $payment['status'] === 'pending' && $payment['amount'] > 0
        && $payment['payment_method'] !== 'cash' && $payment['checkout_ref']
        && $status !== 'cancelled' && onlineReady()) {
        echo '<form method="POST" action="payment_return.php" class="inline-form">'
            . '<input type="hidden" name="ref" value="' . e($payment['checkout_ref']) . '">'
            . '<button type="submit" name="pay_now">Pay now</button></form>';

        if ($payment['gateway_session']) {
            echo '<a class="check-link" href="payment_return.php?ref=' . e($payment['checkout_ref']) . '">Check payment</a>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | LUNAR</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
<body>

<?php userNav('profile'); ?>

<main class="profile-page">

    <h1>My <span>Profile</span></h1>

    <?php if ($message): ?>
        <p class="notice success" role="status"><?= e($message) ?></p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p class="notice error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>

    <div class="profile-grid">

        <section class="card">
            <h2>Personal Details</h2>

            <form method="POST">
                <label for="fullname">Full Name</label>
                <input id="fullname" name="fullname" maxlength="120" required
                       autocomplete="name" value="<?= e($form['fullname']) ?>">

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required
                       autocomplete="email" value="<?= e($form['email']) ?>">

                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" pattern="09[0-9]{9}" maxlength="11"
                       required autocomplete="tel" placeholder="09XXXXXXXXX"
                       value="<?= e($form['phone']) ?>">

                <label for="password_check">Current Password (only to change email)</label>
                <input type="password" id="password_check" name="password_check"
                       autocomplete="current-password">

                <button type="submit" name="save_details">Save Changes</button>
            </form>
        </section>

        <section class="card">
            <h2>Change Password</h2>

            <form method="POST">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password"
                       required autocomplete="current-password">

                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password"
                       minlength="8" required autocomplete="new-password">

                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       minlength="8" required autocomplete="new-password">

                <button type="submit" name="change_password">Update Password</button>
            </form>
        </section>
    </div>

    <?php if (!$isAdmin): ?>
    <section class="card">
        <h2 id="my-reservations">My Reservations</h2>
        <?php if (!$reservations): ?><p class="empty">No reservations yet.</p><?php endif; ?>
        <?php foreach ($reservations as $row): ?>
            <div class="record">
                <div>
                    <strong><?= e(makeCode('RES', $row['reservation_id'])) ?></strong>
                    <p><?= e(date('M d, Y', strtotime($row['reservation_date']))) ?>,
                       <?= e(date('h:i A', strtotime($row['start_time']))) ?></p>
                    <p>Table <?= e($row['table_number'] ?? 'not selected') ?> ·
                       <?= (int)$row['guest_count'] ?> guest(s)</p>
                </div>
                <span class="badge <?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <h2 id="my-orders">My Food Orders</h2>
        <?php if (!$orders): ?><p class="empty">No food orders yet.</p><?php endif; ?>
        <?php foreach ($orders as $row): ?>
            <div class="record">
                <div>
                    <strong><?= e(makeCode('ORD', $row['food_order_id'])) ?></strong>
                    <p><?= $row['pickup_at'] ? e(date('M d, Y h:i A', strtotime($row['pickup_at']))) : '' ?></p>
                    <p>₱<?= number_format((float)$row['total'], 2) ?></p>
                    <?php bookingActions('food', $row['food_order_id'], $row['status']); ?>
                </div>
                <span class="badge <?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card">
        <h2 id="my-tickets">My Tickets</h2>
        <?php if (!$tickets): ?><p class="empty">No tickets yet.</p><?php endif; ?>
        <?php foreach ($tickets as $row): ?>
            <div class="record">
                <div>
                    <strong><?= e(makeCode('TKT', $row['ticket_order_id'])) ?></strong>
                    <p><?= e($row['event_name']) ?>, <?= e(date('M d, Y', strtotime($row['event_date']))) ?></p>
                    <p><?= (int)$row['quantity'] ?> ticket(s) ·
                       ₱<?= number_format($row['quantity'] * $row['unit_price'], 2) ?></p>
                    <?php bookingActions('ticket', $row['ticket_order_id'], $row['status']); ?>
                </div>
                <span class="badge <?= e($row['status']) ?>"><?= e($row['status'] === 'fulfilled' ? 'Used' : ucfirst($row['status'])) ?></span>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <div class="logout-row">
        <a class="logout-btn" href="logout.php">Log out</a>
    </div>

</main>

<script src="../assets/js/mobile.js"></script>
<script>
const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav-links');
if (menuButton && nav) {
    menuButton.addEventListener('click', () => nav.classList.toggle('active'));
}
</script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

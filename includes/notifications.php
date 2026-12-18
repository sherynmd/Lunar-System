<?php
// Notifications shown under the bell icon on the customer pages
require_once __DIR__ . '/booking.php';

// Saves one notification. It never stops the page that calls it.
function notifyUser($userId, $type, $title, $body, $link = 'notifications.php')
{
    if (!$userId) {
        return;
    }

    try {
        query(
            'INSERT INTO notifications (user_id, type, title, body, link, created_at)
             VALUES (:user, :type, :title, :body, :link, :created)',
            [
                'user' => (int)$userId, 'type' => $type, 'title' => $title,
                'body' => $body, 'link' => $link, 'created' => date('Y-m-d H:i:s')
            ]
        );
    } catch (Throwable $problem) {
        error_log('Notification not saved: ' . $problem->getMessage());
    }
}

// Tells the customer what happened to a reservation, food order or ticket.
// $kind: reservation | food | ticket     $event: see the lists below
function notifyBooking($kind, $id, $event)
{
    try {
        if ($kind === 'reservation') {
            $row = query(
                'SELECT user_id, reservation_date, start_time FROM reservations WHERE reservation_id = :id',
                ['id' => $id]
            )->fetch();
            $code = makeCode('RES', $id);
            $when = $row ? date('M d, Y', strtotime($row['reservation_date'])) : '';
            $texts = [
                'placed' => ['Reservation received', "Your table reservation $code for $when was received and is waiting for confirmation."],
                'confirmed' => ['Reservation confirmed', "Good news! Your table reservation $code for $when is confirmed. See you at Lunar."],
                'cancelled' => ['Reservation cancelled', "Your table reservation $code for $when was cancelled. Please contact us if you have questions."],
                'completed' => ['Thank you for dining with us', "Your reservation $code is complete. We hope to see you again."],
            ];
            $type = 'reservation';
            $link = 'profile.php#my-reservations';
        } elseif ($kind === 'food') {
            $row = query(
                'SELECT user_id, source FROM food_orders WHERE food_order_id = :id',
                ['id' => $id]
            )->fetch();
            if ($row && ($row['source'] ?? 'online') === 'pos') {
                return;   // counter sales have no customer account
            }
            $code = makeCode('ORD', $id);
            $texts = [
                'placed' => ['Order received', "Your food order $code was received."],
                'paid' => ['Payment received', "We received the payment for your food order $code."],
                'preparing' => ['Order is being prepared', "Your food order $code is now being prepared."],
                'ready' => ['Order is ready', "Your food order $code is ready."],
                'completed' => ['Order completed', "Your food order $code is complete. Enjoy!"],
                'cancelled' => ['Order cancelled', "Your food order $code was cancelled. Please contact us if you have questions."],
            ];
            $type = 'food_order';
            $link = 'profile.php#my-orders';
        } else {
            $row = query(
                'SELECT t.user_id, t.quantity, e.event_name FROM ticket_orders t
                 JOIN events e ON e.event_id = t.event_id WHERE t.ticket_order_id = :id',
                ['id' => $id]
            )->fetch();
            $code = makeCode('TKT', $id);
            $name = $row['event_name'] ?? 'the event';
            $texts = [
                'placed' => ['Ticket booking received', "Your booking $code for $name was received."],
                'paid' => ['Ticket confirmed', "Your payment was received. Your ticket $code for $name is valid, and the QR code is on your profile."],
                'cancelled' => ['Ticket booking cancelled', "Your ticket booking $code for $name was cancelled. Please contact us if you have questions."],
                'fulfilled' => ['Ticket used', "Your ticket $code for $name was scanned at the entrance. Enjoy the night!"],
            ];
            $type = 'ticket';
            $link = 'profile.php#my-tickets';
        }

        if ($row && isset($texts[$event])) {
            notifyUser($row['user_id'], $type, $texts[$event][0], $texts[$event][1], $link);
        }
    } catch (Throwable $problem) {
        error_log('Notification skipped: ' . $problem->getMessage());
    }
}

// How many notifications the customer has not opened yet
function unreadNotifications($userId)
{
    try {
        return (int)query(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :id AND is_read = 0',
            ['id' => $userId]
        )->fetchColumn();
    } catch (Throwable $problem) {
        return 0;   // the table is missing until lunar_update8.sql is run
    }
}

function latestNotifications($userId, $limit = 5)
{
    try {
        return query(
            'SELECT * FROM notifications WHERE user_id = :id
             ORDER BY notification_id DESC LIMIT ' . (int)$limit,
            ['id' => $userId]
        )->fetchAll();
    } catch (Throwable $problem) {
        return [];
    }
}

function timeAgo($datetime)
{
    $seconds = max(0, time() - strtotime($datetime));

    if ($seconds < 60) return 'Just now';
    if ($seconds < 3600) return floor($seconds / 60) . ' min ago';
    if ($seconds < 86400) return floor($seconds / 3600) . ' hr ago';
    if ($seconds < 604800) return floor($seconds / 86400) . ' day(s) ago';

    return date('M d, Y', strtotime($datetime));
}

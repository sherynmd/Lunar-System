<?php
// QR codes, QR emails and completing food orders

require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/qr.php';

// Take the order's ingredients out of stock
function deductStock($orderId)
{
    $needed = query(
        'SELECT g.inventory_id, SUM(g.quantity_used * o.quantity) AS amount
         FROM food_order_items o
         JOIN menu_item_ingredients g ON g.menu_item_id = o.menu_item_id
         WHERE o.food_order_id = :id
         GROUP BY g.inventory_id',
        ['id' => $orderId]
    )->fetchAll();

    foreach ($needed as $row) {
        $updated = query(
            'UPDATE inventory_items SET quantity = quantity - :amount
             WHERE inventory_id = :id AND quantity >= :minimum',
            ['amount' => $row['amount'], 'id' => $row['inventory_id'], 'minimum' => $row['amount']]
        )->rowCount();

        if (!$updated) {
            throw new BookingError('Not enough stock to complete this order. Update the inventory first.');
        }

        query(
            "INSERT INTO inventory_logs (inventory_id, user_id, food_order_id, quantity_change, reason)
             VALUES (:id, :user_id, :order_id, :amount, 'order')",
            [
                'id' => $row['inventory_id'],
                'user_id' => $_SESSION['user_id'],
                'order_id' => $orderId,
                'amount' => -$row['amount']
            ]
        );
    }
}

// Everything about one order that has a QR code ($type is "ticket" or "food")
function qrRecord($type, $orderId)
{
    if ($type === 'ticket') {
        $row = query(
            'SELECT t.ticket_order_id AS id, t.user_id, t.status, t.contact_name,
                    t.contact_email, t.quantity, t.unit_price, e.event_name,
                    e.event_date, e.start_time, e.status AS event_status,
                    q.token, q.status AS qr_status, q.emailed_at
             FROM ticket_orders t
             JOIN events e ON e.event_id = t.event_id
             LEFT JOIN qr_codes q ON q.ticket_order_id = t.ticket_order_id
             WHERE t.ticket_order_id = :id',
            ['id' => $orderId]
        )->fetch();

        if (!$row) return null;

        $row['code'] = makeCode('TKT', $orderId);
        $row['lines'] = [
            $row['event_name'] . ' on ' . date('M d, Y h:i A', strtotime($row['event_date'] . ' ' . $row['start_time'])),
            $row['quantity'] . ' ticket(s)'
        ];
        $row['total'] = $row['quantity'] * $row['unit_price'];

        return $row;
    }

    $row = query(
        'SELECT f.food_order_id AS id, f.user_id, f.status, f.contact_name,
                f.contact_email, f.pickup_at, q.token, q.status AS qr_status, q.emailed_at
         FROM food_orders f
         LEFT JOIN qr_codes q ON q.food_order_id = f.food_order_id
         WHERE f.food_order_id = :id',
        ['id' => $orderId]
    )->fetch();

    if (!$row) return null;

    $row['code'] = makeCode('ORD', $orderId);
    $row['lines'] = [];
    $row['total'] = 0;

    $items = query(
        'SELECT m.item_name, o.quantity, o.unit_price
         FROM food_order_items o
         JOIN menu_items m ON m.menu_item_id = o.menu_item_id
         WHERE o.food_order_id = :id',
        ['id' => $orderId]
    );

    foreach ($items as $item) {
        $row['lines'][] = $item['quantity'] . ' × ' . $item['item_name'];
        $row['total'] += $item['quantity'] * $item['unit_price'];
    }

    return $row;
}

// Emails the QR code once (or again when $again is true)
function emailQr($type, $orderId, $again = false)
{
    $row = qrRecord($type, $orderId);

    if (!$row || $row['qr_status'] !== 'unused' || ($row['emailed_at'] && !$again)) {
        return false;
    }

    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $title = $type === 'ticket' ? 'Your Lunar event ticket' : 'Your Lunar food pre-order';

    $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
        . '<h2 style="color:#1E0427">' . $e($title) . '</h2>'
        . '<p>Hi ' . $e($row['contact_name']) . ', your payment is confirmed.</p>'
        . '<p><strong>' . $e($row['code']) . '</strong><br>' . implode('<br>', array_map($e, $row['lines']))
        . '<br>Total paid: ₱' . number_format($row['total'], 2) . '</p>'
        . '<p><img src="cid:qr" width="260" height="260" alt="QR code"></p>'
        . '<p>Show this QR code to our staff. It can only be used once, so do not share it.</p></div>';

    $sent = sendMail($row['contact_email'], $title . ' (' . $row['code'] . ')', $html, [
        ['cid' => 'qr', 'name' => $row['code'] . '.png', 'data' => LunarQR::png('LUNAR:' . $row['token'])]
    ]);

    if ($sent) {
        // $column comes from this fixed choice, never from user input
        $column = $type === 'ticket' ? 'ticket_order_id' : 'food_order_id';
        query("UPDATE qr_codes SET emailed_at = NOW() WHERE $column = :id", ['id' => $orderId]);
    }

    return $sent;
}

function emailNote($sent)
{
    if (!mailReady()) return '';

    return $sent ? ' An email was sent to the customer.' : ' The email could not be sent.';
}

function emailReservation($reservationId)
{
    $r = query(
        'SELECT r.*, t.table_number FROM reservations r
         LEFT JOIN restaurant_tables t ON t.table_id = r.table_id
         WHERE r.reservation_id = :id',
        ['id' => $reservationId]
    )->fetch();

    if (!$r) return false;

    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $code = makeCode('RES', $reservationId);

    $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
        . '<h2 style="color:#1E0427">Your table is confirmed</h2>'
        . '<p>Hi ' . $e($r['contact_name']) . ', we look forward to seeing you.</p>'
        . '<p><strong>' . $e($code) . '</strong><br>'
        . $e(date('M d, Y', strtotime($r['reservation_date']))) . ' at '
        . $e(date('h:i A', strtotime($r['start_time']))) . '<br>'
        . 'Table: ' . $e($r['table_number'] ?? 'to be assigned') . '<br>'
        . 'Guests: ' . (int)$r['guest_count'] . '</p></div>';

    return sendMail($r['contact_email'], 'Reservation confirmed (' . $code . ')', $html);
}

// Reads a scanned value or a typed code. Returns [type, id] or null.
function findByScan($value)
{
    $value = trim((string)$value);

    if (preg_match('/^(?:LUNAR:)?([a-f0-9]{64})$/i', $value, $m)) {
        $row = query(
            'SELECT ticket_order_id, food_order_id FROM qr_codes WHERE token = :token',
            ['token' => strtolower($m[1])]
        )->fetch();

        if (!$row) return null;

        return $row['ticket_order_id']
            ? ['ticket', (int)$row['ticket_order_id']]
            : ['food', (int)$row['food_order_id']];
    }

    if ($id = codeToId('TKT', $value)) return ['ticket', $id];
    if ($id = codeToId('ORD', $value)) return ['food', $id];

    return null;
}

// Why a code cannot be accepted, or '' when it can
function redeemProblem($type, array $row)
{
    if ($row['status'] === 'cancelled' || $row['qr_status'] === 'cancelled') {
        return 'This booking was cancelled.';
    }
    if ($row['qr_status'] === 'used') {
        return 'This code has already been used.';
    }
    if ($row['qr_status'] !== 'unused') {
        return 'Payment is not confirmed yet.';
    }
    if ($type === 'ticket' && $row['event_status'] === 'cancelled') {
        return 'This event was cancelled.';
    }
    if ($type === 'food' && $row['status'] === 'completed') {
        return 'This order was already completed.';
    }

    return '';
}

// Accepts a code once. A food order is also completed and stock deducted.
function redeem($type, $orderId, $staffId)
{
    $column = $type === 'ticket' ? 'ticket_order_id' : 'food_order_id';

    transaction(function () use ($type, $column, $orderId, $staffId) {
        $row = qrRecord($type, $orderId);
        $problem = $row ? redeemProblem($type, $row) : 'Code not found.';

        if ($problem !== '') {
            throw new BookingError($problem);
        }

        // Only one request can change "unused" to "used"
        $used = query(
            "UPDATE qr_codes SET status = 'used', scanned_at = NOW(), scanned_by = :staff
             WHERE $column = :id AND status = 'unused'",
            ['staff' => $staffId, 'id' => $orderId]
        )->rowCount();

        if (!$used) {
            throw new BookingError('This code has already been used.');
        }

        if ($type === 'ticket') {
            query(
                "UPDATE ticket_orders SET status = 'fulfilled' WHERE ticket_order_id = :id",
                ['id' => $orderId]
            );
            notifyBooking('ticket', $orderId, 'fulfilled');
        } else {
            deductStock($orderId);
            query(
                "UPDATE food_orders SET status = 'completed' WHERE food_order_id = :id",
                ['id' => $orderId]
            );
            notifyBooking('food', $orderId, 'completed');
        }
    });
}

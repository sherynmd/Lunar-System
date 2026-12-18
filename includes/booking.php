<?php
// Shared database helpers for Lunar

require_once __DIR__ . '/auth.php';
date_default_timezone_set('Asia/Manila');

// Errors that are safe to show to the user
class BookingError extends RuntimeException {}

function db()
{
    static $pdo = null;

    if ($pdo === null) {
        require dirname(__DIR__) . '/database/db.php';
    }

    return $pdo;
}

function query($sql, $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Runs $work inside a transaction; everything is saved, or nothing is
function transaction(callable $work)
{
    db()->beginTransaction();

    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

// 5 -> "ORD-0005", and back again
function makeCode($prefix, $id)
{
    return $prefix . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function codeToId($prefix, $code)
{
    return preg_match('/^' . $prefix . '-(\d+)$/i', trim((string)$code), $m)
        ? (int)$m[1] : 0;
}

// Menu items keyed by ID
function loadMenu()
{
    $menu = [];
    $rows = query(
        'SELECT menu_item_id, item_name, category, section, description, price
         FROM menu_items WHERE is_available = 1
         ORDER BY category, menu_item_id'
    );

    foreach ($rows as $row) {
        $menu[$row['menu_item_id']] = [
            'id' => $row['menu_item_id'],
            'name' => $row['item_name'],
            'category' => $row['category'] === 'food' ? 'Food' : 'Drinks',
            'section' => (string)($row['section'] ?: ($row['category'] === 'food' ? 'Food' : 'Drinks')),
            'description' => (string)$row['description'],
            'price' => (float)$row['price']
        ];
    }

    return $menu;
}

// Events that customers can still book, keyed by ID
function loadEvents()
{
    $events = [];
    $rows = query(
        "SELECT * FROM events
         WHERE status = 'upcoming' AND event_date >= :today
         ORDER BY event_date, start_time",
        ['today' => date('Y-m-d')]
    )->fetchAll();

    foreach ($rows as $i => $row) {
        $events[$row['event_id']] = [
            'name' => $row['event_name'],
            'description' => (string)$row['description'],
            'price' => (float)$row['ticket_price'],
            'date' => $row['event_date'],
            'time' => $row['start_time'],
            'image' => !empty($row['image_path']) ? '../' . $row['image_path'] : '../assets/img/bg' . (($i % 4) + 2) . '.jpg'
        ];
    }

    return $events;
}

// "table", "bar", "stage" or "entrance" (also repairs older saved layouts)
function floorElementType($item)
{
    $type = strtolower((string)($item['type'] ?? ''));

    if ($type !== 'group') {
        return $type;
    }

    $name = strtolower((string)($item['name'] ?? ''));

    foreach (['stage', 'entrance', 'bar'] as $area) {
        if (strpos($name, $area) === 0 && (int)($item['capacity'] ?? 0) === 0) {
            return $area;
        }
    }

    return 'table';
}

// Throws BookingError if the schedule or table cannot be booked.
// Returns the table ID, or null when no table was chosen.
function checkReservation($table, $date, $time, $guests, $lock = false)
{
    $start = DateTime::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($time, 0, 5));

    if (!$start || $start->format('Y-m-d') !== $date) {
        throw new BookingError('Please select a valid reservation date and time.');
    }

    if ($start < new DateTime()) {
        throw new BookingError('That reservation time has already passed.');
    }

    if ($guests < 1 || $guests > 30) {
        throw new BookingError('Please enter between 1 and 30 guests.');
    }

    if (trim($table) === '') {
        return null;
    }

    $forUpdate = $lock ? ' FOR UPDATE' : '';

    $row = query(
        'SELECT table_id, capacity FROM restaurant_tables
         WHERE table_number = :number AND is_active = 1' . $forUpdate,
        ['number' => trim($table)]
    )->fetch();

    if (!$row) {
        throw new BookingError('That table is not available. Please choose another.');
    }

    $capacity = (int)$row['capacity'];

    // The table must be part of the floor plan that is used on that date
    $layout = floorplanForDate($date);

    if ($layout !== null) {
        $onPlan = null;

        foreach ($layout['elements'] as $element) {
            if (($element['type'] ?? '') === 'table' && strcasecmp(trim((string)$element['name']), trim($table)) === 0) {
                $onPlan = $element;
            }
        }

        if (!$onPlan) {
            throw new BookingError('That table is not on the floor plan for that date. Please choose another.');
        }

        $capacity = (int)$onPlan['capacity'];
    }

    if ($guests > $capacity) {
        throw new BookingError('That table seats up to ' . $capacity . ' guests.');
    }

    // A table is held for the whole night, until staff mark the guests as left
    $taken = query(
        "SELECT reservation_id FROM reservations
         WHERE table_id = :table_id AND reservation_date = :date
           AND status IN ('pending', 'confirmed')" . $forUpdate,
        ['table_id' => $row['table_id'], 'date' => $date]
    )->fetch();

    if ($taken) {
        throw new BookingError('That table is already booked for that night.');
    }

    return (int)$row['table_id'];
}

// A reservation starts at the chosen time and has no fixed end
function reservationSlot($time)
{
    return [substr($time, 0, 5) . ':00', '23:59:59'];
}

function checkTickets($eventId, $quantity, $lock = false)
{
    $forUpdate = $lock ? ' FOR UPDATE' : '';

    $event = query(
        "SELECT * FROM events
         WHERE event_id = :id AND status = 'upcoming' AND event_date >= :today" . $forUpdate,
        ['id' => $eventId, 'today' => date('Y-m-d')]
    )->fetch();

    if (!$event) {
        throw new BookingError('That event is no longer open for booking.');
    }

    $sold = (int)query(
        "SELECT COALESCE(SUM(quantity), 0) FROM ticket_orders
         WHERE event_id = :id AND status <> 'cancelled'" . $forUpdate,
        ['id' => $eventId]
    )->fetchColumn();

    $left = max(0, $event['ticket_capacity'] - $sold);

    if ($quantity < 1 || $quantity > $left) {
        throw new BookingError('Only ' . $left . ' ticket(s) are left for this event.');
    }

    return $event;
}

function addPayment($column, $orderId, $amount, $method, $ref)
{
    // $column is always a fixed name from this file, never user input
    query(
        "INSERT INTO payments ($column, amount, payment_method, checkout_ref)
         VALUES (:order_id, :amount, :method, :ref)",
        ['order_id' => $orderId, 'amount' => $amount, 'method' => $method, 'ref' => $ref]
    );
}

// Saves the reservation, food order and ticket order in one go
function saveCheckout($userId, array $reservation, array $order, array $ticket, $method)
{
    return transaction(function () use ($userId, $reservation, $order, $ticket, $method) {
        $ids = [
            'reservation' => null, 'food' => null, 'ticket' => null,
            'ref' => bin2hex(random_bytes(16))   // links the payments made together
        ];

        if ($reservation) {
            $tableId = checkReservation(
                (string)$reservation['table_number'],
                (string)$reservation['reservation_date'],
                (string)$reservation['reservation_time'],
                (int)$reservation['guests'],
                true
            );
            [$from, $to] = reservationSlot($reservation['reservation_time']);

            query(
                'INSERT INTO reservations
                 (user_id, table_id, contact_name, contact_email, contact_phone,
                  guest_count, reservation_date, start_time, end_time, notes)
                 VALUES (:user_id, :table_id, :name, :email, :phone,
                  :guests, :date, :slot_start, :slot_end, :notes)',
                [
                    'user_id' => $userId,
                    'table_id' => $tableId,
                    'name' => $reservation['customer_name'],
                    'email' => $reservation['email'],
                    'phone' => $reservation['phone'],
                    'guests' => (int)$reservation['guests'],
                    'date' => $reservation['reservation_date'],
                    'slot_start' => $from,
                    'slot_end' => $to,
                    'notes' => $reservation['notes'] ?? ''
                ]
            );
            $ids['reservation'] = (int)db()->lastInsertId();
        }

        if ($order) {
            query(
                'INSERT INTO food_orders
                 (user_id, reservation_id, pickup_at, contact_name, contact_email, contact_phone)
                 VALUES (:user_id, :reservation_id, :pickup, :name, :email, :phone)',
                [
                    'user_id' => $userId,
                    'reservation_id' => $ids['reservation'],
                    'pickup' => $order['reservation_date'] . ' ' . substr($order['reservation_time'], 0, 5) . ':00',
                    'name' => $order['customer_name'],
                    'email' => $order['email'],
                    'phone' => $order['phone']
                ]
            );
            $ids['food'] = (int)db()->lastInsertId();

            foreach ($order['items'] as $item) {
                query(
                    'INSERT INTO food_order_items (food_order_id, menu_item_id, quantity, unit_price)
                     VALUES (:order_id, :item_id, :quantity, :price)',
                    [
                        'order_id' => $ids['food'],
                        'item_id' => $item['id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price']
                    ]
                );
            }

            addPayment('food_order_id', $ids['food'], $order['total'], $method, $ids['ref']);
        }

        if ($ticket) {
            $event = checkTickets((int)$ticket['event_key'], (int)$ticket['quantity'], true);

            query(
                'INSERT INTO ticket_orders
                 (user_id, event_id, quantity, unit_price, contact_name, contact_email, contact_phone)
                 VALUES (:user_id, :event_id, :quantity, :price, :name, :email, :phone)',
                [
                    'user_id' => $userId,
                    'event_id' => $event['event_id'],
                    'quantity' => (int)$ticket['quantity'],
                    'price' => $ticket['ticket_price'],
                    'name' => $ticket['customer_name'],
                    'email' => $ticket['email'],
                    'phone' => $ticket['phone']
                ]
            );
            $ids['ticket'] = (int)db()->lastInsertId();

            addPayment(
                'ticket_order_id',
                $ids['ticket'],
                $ticket['ticket_price'] * $ticket['quantity'],
                $method,
                $ids['ref']
            );
        }

        // Tell the customer that the booking was received
        foreach (['reservation' => 'reservation', 'food' => 'food', 'ticket' => 'ticket'] as $key => $kind) {
            if ($ids[$key]) {
                notifyBooking($kind, $ids[$key], 'placed');
            }
        }

        return $ids;
    });
}

// Staff confirmed the money was received: mark paid and create the QR token
function confirmPayment($column, $orderId)
{
    // $column is 'ticket_order_id' or 'food_order_id'
    $changed = query(
        "UPDATE payments SET status = 'confirmed', paid_at = NOW()
         WHERE $column = :id AND status = 'pending'",
        ['id' => $orderId]
    )->rowCount();

    if ($changed) {
        notifyBooking($column === 'ticket_order_id' ? 'ticket' : 'food', $orderId, 'paid');
    }

    $exists = query("SELECT qr_id FROM qr_codes WHERE $column = :id", ['id' => $orderId])->fetch();

    if (!$exists) {
        query(
            "INSERT INTO qr_codes (token, $column) VALUES (:token, :id)",
            ['token' => bin2hex(random_bytes(32)), 'id' => $orderId]
        );
    }
}

// Details of the logged-in user, used to pre-fill booking forms
function currentUser()
{
    $user = query(
        'SELECT user_id, fullname, email, phone, password_hash, role
         FROM users WHERE user_id = :id',
        ['id' => $_SESSION['user_id'] ?? 0]
    )->fetch();

    return $user ?: ['fullname' => '', 'email' => '', 'phone' => ''];
}

require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/floorplans.php';

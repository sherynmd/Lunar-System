<?php
// Online payment through PayMongo Checkout

require_once __DIR__ . '/orders.php';

function onlineReady()
{
    return strpos((string)appConfig()['paymongo_secret_key'], 'sk_') === 0
        && function_exists('curl_init');
}

function paymongo($method, $path, $body = null)
{
    $config = appConfig();
    $curl = curl_init(rtrim($config['paymongo_api'], '/') . $path);

    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERPWD => $config['paymongo_secret_key'] . ':',
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json']
    ]);

    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body === null ? '' : json_encode($body));
    }

    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    unset($curl);

    $data = json_decode((string)$response, true);

    if ($response === false || $status >= 300 || !is_array($data)) {
        error_log("PayMongo $method $path failed ($status) $error " . substr((string)$response, 0, 500));
        throw new BookingError('The online payment service is not responding. Please try again later.');
    }

    return $data['data'] ?? [];
}

// All payments made in one checkout that belong to this customer
function checkoutPayments($ref, $userId)
{
    return query(
        'SELECT p.*, t.status AS ticket_status, f.status AS food_status
         FROM payments p
         LEFT JOIN ticket_orders t ON t.ticket_order_id = p.ticket_order_id
         LEFT JOIN food_orders f ON f.food_order_id = p.food_order_id
         WHERE p.checkout_ref = :ref AND (t.user_id = :ticket_user OR f.user_id = :food_user)
         ORDER BY p.payment_id',
        ['ref' => $ref, 'ticket_user' => $userId, 'food_user' => $userId]
    )->fetchAll();
}

// Asks PayMongo whether the session is paid, and records it
function applySession(array $payments, array $session)
{
    $received = 0;

    foreach ($session['attributes']['payments'] ?? [] as $payment) {
        $a = $payment['attributes'] ?? [];
        if (($a['status'] ?? '') === 'paid' && strtoupper($a['currency'] ?? 'PHP') === 'PHP') {
            $received += (int)($a['amount'] ?? 0);
        }
    }

    if ($received === 0) {
        return 'unpaid';
    }

    // Only the payments that were part of this session
    $covered = array_filter($payments, fn($p) => $p['gateway_session'] === $session['id']);
    $expected = array_sum(array_map(fn($p) => (int)round($p['amount'] * 100), $covered));

    if ($expected === 0 || $received < $expected) {
        error_log('PayMongo amount mismatch for ' . $session['id']);
        return 'review';
    }

    $confirmed = [];
    $cancelled = false;

    transaction(function () use ($covered, &$confirmed, &$cancelled) {
        foreach ($covered as $payment) {
            $type = $payment['ticket_order_id'] ? 'ticket' : 'food';
            $column = $type . '_order_id';
            $orderId = (int)$payment[$column];
            $table = $type === 'ticket' ? 'ticket_orders' : 'food_orders';

            $status = query(
                "SELECT status FROM $table WHERE $column = :id FOR UPDATE",
                ['id' => $orderId]
            )->fetchColumn();

            if ($status === 'cancelled') {
                // Money arrived for a cancelled booking: staff must refund it
                query(
                    "UPDATE payments SET status = 'confirmed', paid_at = NOW()
                     WHERE payment_id = :id AND status <> 'refunded'",
                    ['id' => $payment['payment_id']]
                );
                $cancelled = true;
                continue;
            }

            confirmPayment($column, $orderId);

            if ($type === 'ticket') {
                query(
                    "UPDATE ticket_orders SET status = 'paid'
                     WHERE ticket_order_id = :id AND status = 'pending'",
                    ['id' => $orderId]
                );
            }

            $confirmed[] = [$type, $orderId];
        }
    });

    foreach ($confirmed as [$type, $orderId]) {
        emailQr($type, $orderId);
    }

    return $cancelled ? 'review' : 'paid';
}

// Result: "paid", "unpaid", "review" or "none"
function verifyCheckout($ref, $userId)
{
    $payments = checkoutPayments($ref, $userId);

    if (!$payments) {
        return 'none';
    }

    // Cancelled bookings are checked too, in case money still arrived
    $open = array_filter(
        $payments,
        fn($p) => $p['gateway_session'] && in_array($p['status'], ['pending', 'failed'], true)
    );
    $review = false;

    if ($open && onlineReady()) {
        foreach (array_unique(array_column($open, 'gateway_session')) as $id) {
            $session = paymongo('GET', '/v1/checkout_sessions/' . rawurlencode($id));
            if (applySession($payments, $session) === 'review') $review = true;
        }
        $payments = checkoutPayments($ref, $userId);
    }

    $statuses = [];

    foreach ($payments as $p) {
        $orderStatus = $p['ticket_order_id'] ? $p['ticket_status'] : $p['food_status'];
        if ($p['status'] === 'confirmed' && $orderStatus === 'cancelled') $review = true;
        if ($p['amount'] > 0) $statuses[] = $p['status'];
    }

    if ($review) return 'review';
    if (in_array('pending', $statuses, true)) return 'unpaid';

    return in_array('confirmed', $statuses, true) ? 'paid' : 'none';
}

// The payment of one order ($column is 'ticket_order_id' or 'food_order_id')
function orderPayment($column, $orderId)
{
    return query(
        "SELECT * FROM payments WHERE $column = :id ORDER BY payment_id DESC",
        ['id' => $orderId]
    )->fetch() ?: null;
}

// Used by staff: ask PayMongo about one order's checkout
function syncPayment($column, $orderId)
{
    $payment = orderPayment($column, $orderId);

    if (!$payment || !$payment['gateway_session'] || !$payment['checkout_ref']) {
        return 'none';
    }

    $table = $column === 'ticket_order_id' ? 'ticket_orders' : 'food_orders';
    $userId = query("SELECT user_id FROM $table WHERE $column = :id", ['id' => $orderId])->fetchColumn();

    return verifyCheckout($payment['checkout_ref'], $userId);
}

// Closes an unpaid online checkout so a cancelled order cannot be paid
function closeCheckout($column, $orderId)
{
    $payment = orderPayment($column, $orderId);

    if (!$payment || !$payment['gateway_session'] || !onlineReady()) {
        return;
    }

    try {
        paymongo('POST', '/v1/checkout_sessions/' . rawurlencode($payment['gateway_session']) . '/expire');
    } catch (BookingError $e) {
        error_log('Could not close checkout ' . $payment['gateway_session']);
    }
}

// Returns the PayMongo page where the customer pays
function startCheckout($ref, $userId)
{
    if (!onlineReady()) {
        throw new BookingError('Online payment is not set up. Please pay at the restaurant.');
    }

    $payments = checkoutPayments($ref, $userId);
    $due = array_values(array_filter(
        $payments,
        fn($p) => $p['status'] === 'pending' && $p['amount'] > 0
    ));

    if (!$due) {
        throw new BookingError('There is nothing left to pay for this booking.');
    }

    $total = array_sum(array_map(fn($p) => (int)round($p['amount'] * 100), $due));

    // Reuse an open checkout so the customer cannot pay twice
    foreach (array_unique(array_filter(array_column($due, 'gateway_session'))) as $old) {
        $session = paymongo('GET', '/v1/checkout_sessions/' . rawurlencode($old));

        if (applySession($payments, $session) !== 'unpaid') {
            throw new BookingError('This booking has already been paid.');
        }

        $a = $session['attributes'] ?? [];
        $sessionTotal = 0;
        foreach ($a['line_items'] ?? [] as $line) {
            $sessionTotal += (int)$line['amount'] * (int)$line['quantity'];
        }

        if (($a['status'] ?? '') === 'active') {
            if ($sessionTotal === $total && !empty($a['checkout_url'])) {
                return $a['checkout_url'];
            }
            paymongo('POST', '/v1/checkout_sessions/' . rawurlencode($old) . '/expire');
        }
    }

    $config = appConfig();
    $methods = $config['paymongo_methods'];
    $chosen = $due[0]['payment_method'];
    $items = [];

    foreach ($due as $p) {
        $items[] = [
            'name' => $p['ticket_order_id']
                ? 'Event tickets ' . makeCode('TKT', $p['ticket_order_id'])
                : 'Food pre-order ' . makeCode('ORD', $p['food_order_id']),
            'amount' => (int)round($p['amount'] * 100),   // centavos
            'currency' => 'PHP',
            'quantity' => 1
        ];
    }

    $return = rtrim($config['app_url'], '/') . '/payment_return.php?ref=' . $ref;

    $session = paymongo('POST', '/v2/checkout_sessions', ['data' => ['attributes' => [
        'line_items' => $items,
        'payment_method_types' => isset($methods[$chosen]) ? [$methods[$chosen]] : array_values($methods),
        'success_url' => $return,
        'cancel_url' => $return . '&cancelled=1',
        'reference_number' => 'LNR-' . $ref
    ]]]);

    $url = $session['attributes']['checkout_url'] ?? '';

    // Only send customers to a secure page (plain http is for local testing)
    $allowed = strpos($config['paymongo_api'], 'https://') === 0 ? '#^https://#' : '#^https?://#';

    if (empty($session['id']) || !preg_match($allowed, $url)) {
        throw new BookingError('The online payment page could not be opened. Try again from My Profile.');
    }

    foreach ($due as $p) {
        query(
            'UPDATE payments SET gateway_session = :session WHERE payment_id = :id',
            ['session' => $session['id'], 'id' => $p['payment_id']]
        );
    }

    return $url;
}

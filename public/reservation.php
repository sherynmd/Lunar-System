<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
requireCustomer();

// A new reservation that is not part of a ticket booking
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['from'] ?? '') !== 'ticket') {
    unset($_SESSION['ticket_order']);
}

// Every floor plan (regular layout + layouts made for date ranges)
$layouts = floorplanLayoutsForCustomers();

$today = date('Y-m-d');
$user = currentUser();

$bookings = query(
    "SELECT t.table_number AS table_name, r.reservation_date AS date
     FROM reservations r
     JOIN restaurant_tables t ON t.table_id = r.table_id
     WHERE r.status IN ('pending', 'confirmed') AND r.reservation_date >= :today",
    ['today' => $today]
)->fetchAll();

$submitted = $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['reservation_submit']);

$errors = [];

if ($submitted) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $reservationDate = $_POST['reservation_date'] ?? '';
    $reservationTime = $_POST['reservation_time'] ?? '';
    $tableNumber = trim($_POST['table_number'] ?? '');
    $guests = (int)($_POST['guests'] ?? 0);
    $requests = trim($_POST['special_requests'] ?? '');
    $preorder = $_POST['preorder'] ?? '';

    if ($fullname === '') $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone === '') $errors[] = 'Please enter your contact number.';
    if ($reservationDate === '' || $reservationDate < $today) {
        $errors[] = 'Please select a valid reservation date.';
    }
    if ($reservationTime === '') $errors[] = 'Please select a reservation time.';
    if ($guests < 1 || $guests > 30) {
        $errors[] = 'Please enter a valid number of guests.';
    }
    if (!in_array($preorder, ['yes', 'no'], true)) {
        $errors[] = 'Please choose whether you want to pre-order.';
    }

    if (empty($errors)) {
        try {
            checkReservation($tableNumber, $reservationDate, $reservationTime, $guests);
        } catch (BookingError $e) {
            $errors[] = $e->getMessage();
        }
    }

if (empty($errors)) {

    // Remembered so the food order form can fill itself in
    $_SESSION['reservation_draft'] = [
        'customer_name' => $fullname,
        'email' => $email,
        'phone' => $phone,
        'reservation_date' => $reservationDate,
        'reservation_time' => $reservationTime,
        'table_number' => $tableNumber,
        'guests' => $guests,
        'notes' => $requests
    ];

    // YES: Continue to food and beverage pre-order.
    // NO: Skip pre-order and continue directly to payment.

    $destination = ($preorder === 'yes')
        ? 'order.php'
        : 'payment.php';

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Continuing | Lunar</title>
        <link rel="stylesheet" href="../css/reservation.css">
    <link rel="stylesheet" href="../css/responsive.css">
        <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>
    <body>

        <div class="redirect-message">
            <h2>
                <?= $preorder === 'yes'
                    ? 'Continue to Food & Beverage Pre-Order'
                    : 'Continue to Payment' ?>
            </h2>

            <p>
                <?= $preorder === 'yes'
                    ? 'Your reservation details are ready. Redirecting you to the menu...'
                    : 'Your reservation details are ready. Redirecting you to payment...' ?>
            </p>

            <form action="<?= htmlspecialchars($destination) ?>"
                  method="POST"
                  id="continueForm">

                <input type="hidden" name="from_reservation" value="1">

                <input type="hidden" name="customer_name"
                       value="<?= htmlspecialchars($fullname) ?>">

                <input type="hidden" name="fullname"
                       value="<?= htmlspecialchars($fullname) ?>">

                <input type="hidden" name="email"
                       value="<?= htmlspecialchars($email) ?>">

                <input type="hidden" name="phone"
                       value="<?= htmlspecialchars($phone) ?>">

                <input type="hidden" name="reservation_date"
                       value="<?= htmlspecialchars($reservationDate) ?>">

                <input type="hidden" name="reservation_time"
                       value="<?= htmlspecialchars($reservationTime) ?>">

                <input type="hidden" name="table_number"
                       value="<?= htmlspecialchars($tableNumber) ?>">

                <input type="hidden" name="guests"
                       value="<?= htmlspecialchars((string)$guests) ?>">

                <input type="hidden" name="notes"
                       value="<?= htmlspecialchars($requests) ?>">

            </form>
        </div>

        <script>
            document.getElementById('continueForm').submit();
        </script>

    </body>
    </html>
    <?php
    exit;
}

}

$showConfirmation = $showConfirmation ?? false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lunar | Table Reservation</title>

    <link rel="stylesheet" href="../css/reservation.css">

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="../assets/js/konva.min.js"></script>
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('services'); ?>

<main class="reservation-page">

    <section class="page-heading">
        <p class="eyebrow">YOUR LUNAR EXPERIENCE</p>
        <h1>Reserve Your <span>Table</span></h1>
        <p>Choose your preferred table and schedule your visit.</p>
    </section>

    <?php if (!empty($errors)): ?>
        <div class="error-message">
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($showConfirmation): ?>

        <section class="reservation-confirmation">
            <div class="success-icon">✓</div>
            <p class="eyebrow">RESERVATION PREVIEW</p>
            <h2>Your Reservation Details</h2>

            <div class="confirmation-details">
                <p><strong>Name:</strong> <?= htmlspecialchars($fullname) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
                <p><strong>Contact:</strong> <?= htmlspecialchars($phone) ?></p>
                <p><strong>Date:</strong> <?= htmlspecialchars($reservationDate) ?></p>
                <p><strong>Time:</strong> <?= htmlspecialchars($reservationTime) ?></p>
                <p><strong>Table:</strong> <?= htmlspecialchars($tableNumber) ?></p>
                <p><strong>Guests:</strong> <?= $guests ?></p>

                <?php if ($requests !== ''): ?>
                    <p><strong>Special Requests:</strong> <?= htmlspecialchars($requests) ?></p>
                <?php endif; ?>
            </div>

            <p class="preview-notice">
                This is only a reservation preview. Your reservation has not
                been saved or paid for yet.
            </p>

            <a href="reservation.php" class="primary-button">MAKE ANOTHER RESERVATION</a>
        </section>

    <?php else: ?>

    <form method="POST" action="reservation.php" id="reservationForm">

        <div class="reservation-layout">

            <section class="map-section">
                <div class="section-heading">
                    <p class="eyebrow">STEP 01</p>
                    <h2>Choose Your Table</h2>
                    <p>Select an available table from the restaurant layout.</p>
                </div>

                <div class="map-instruction">
                    Click a table to select it.
                </div>

                <div class="floorplan-wrapper">
                    <div id="customerFloorPlan"></div>
                </div>

                <div class="floorplan-legend">
                    <span><i class="legend-dot available"></i> Available</span>
                    <span><i class="legend-dot selected"></i> Selected</span>
                    <span><i class="legend-dot" style="background:#e57373"></i> Booked</span>
                    <span><i class="legend-dot decoration"></i> Restaurant Area</span>
                </div>

                <p class="selected-table-text">
                    Selected Table:
                    <strong id="selectedTableLabel">None</strong>
                </p>

                <input type="hidden" name="table_number"
                       id="table_number" required>
            </section>

            <section class="booking-panel">

                <div class="section-heading">
                    <p class="eyebrow">STEP 02</p>
                    <h2>Reservation Details</h2>
                    <p>Enter your information below.</p>
                </div>

                <div class="booking-group">
                    <label for="fullname">Full Name</label>
                    <input type="text" id="fullname" name="fullname"
                           placeholder="Enter your full name"
                           value="<?= htmlspecialchars($_POST['fullname'] ?? $user['fullname'] ?? '') ?>"
                           required>
                </div>

                <div class="booking-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="Enter your email"
                           value="<?= htmlspecialchars($_POST['email'] ?? $user['email'] ?? '') ?>"
                           required>
                </div>

                <div class="booking-group">
                    <label for="phone">Contact Number</label>
                    <input type="tel" id="phone" name="phone"
                           placeholder="Enter your contact number"
                           value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone'] ?? '') ?>"
                           required>
                </div>

                <div class="booking-group">
                    <label for="reservation_date">Reservation Date</label>
                    <input type="date" id="reservation_date"
                           name="reservation_date"
                           min="<?= $today ?>"
                           value="<?= htmlspecialchars($_POST['reservation_date'] ?? '') ?>"
                           required>
                </div>

                <div class="booking-group">
                    <label for="reservation_time">Reservation Time</label>
                    <select id="reservation_time" name="reservation_time" required>
                        <option value="">Select a time</option>
                        <option value="11:00" <?= ($_POST['reservation_time'] ?? '19:00') === '11:00' ? 'selected' : '' ?>>11:00 AM</option>
                        <option value="13:00" <?= ($_POST['reservation_time'] ?? '19:00') === '13:00' ? 'selected' : '' ?>>1:00 PM</option>
                        <option value="19:00" <?= ($_POST['reservation_time'] ?? '19:00') === '19:00' ? 'selected' : '' ?>>7:00 PM</option>
                        <option value="21:00" <?= ($_POST['reservation_time'] ?? '19:00') === '21:00' ? 'selected' : '' ?>>9:00 PM</option>
                    </select>
                </div>

                <div class="booking-group">
                    <label for="guests">Number of Guests</label>
                    <input type="number" id="guests" name="guests"
                           min="1" max="30" value="2" required>
                    <small id="capacityHint">Choose a table to see its capacity.</small>
                </div>

                <div class="booking-group">
                    <label for="special_requests">Special Requests</label>
                    <textarea id="special_requests"
                              name="special_requests"
                              rows="3"
                              placeholder="Any special requests?"><?= htmlspecialchars($_POST['special_requests'] ?? '') ?></textarea>
                </div>

                <div class="preorder-choice">
                    <p class="eyebrow">Would you like to pre-order food and drinks?</p>
                    <p>
                        You can choose your food and beverages in advance
                        before proceeding to payment.
                    </p>

                    <label class="choice-option">
                        <input type="radio" name="preorder" value="yes" required>
                        <span>
                            <strong>Yes, I want to pre-order</strong>
                            <small>Choose my food and drinks now.</small>
                        </span>
                    </label>

                    <label class="choice-option">
                        <input type="radio" name="preorder" value="no" required>
                        <span>
                            <strong>No, just my table reservation</strong>
                            <small>I'll order when I arrive. Continue to Payment.</small>
                        </span>
                    </label>
                </div>

                <button type="submit" name="reservation_submit"
                        class="book-now">
                    CONTINUE
                </button>

                <p class="form-note">
                    You will be able to review your details before payment.
                </p>

            </section>
        </div>

    </form>

    <?php endif; ?>

</main>

<footer>
    <p>© <?= date('Y') ?> LUNAR: RESTO, CAFÉ AND BAR. ALL RIGHTS RESERVED.</p>
    <p><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></p>
</footer>

<script>
const layouts = <?= json_encode($layouts, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const bookings = <?= json_encode($bookings, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const container = document.getElementById('customerFloorPlan');

if (container && window.Konva) {
    const stageWidth = 900;
    const stageHeight = 620;

    const stage = new Konva.Stage({
        container: 'customerFloorPlan',
        width: stageWidth,
        height: stageHeight
    });

    const layer = new Konva.Layer();
    stage.add(layer);

    layer.add(new Konva.Rect({
        x: 0,
        y: 0,
        width: stageWidth,
        height: stageHeight,
        fill: '#f7f7f7',
        stroke: '#16e6ff',
        strokeWidth: 3,
        listening: false
    }));

    const content = new Konva.Group();
    layer.add(content);

    let selectedTable = null;

    function addDecoration(data) {
        const group = new Konva.Group({
            x: Number(data.x) || 0,
            y: Number(data.y) || 0,
            scaleX: Number(data.scaleX) || 1,
            scaleY: Number(data.scaleY) || 1,
            rotation: Number(data.rotation) || 0,
            listening: false
        });

        const type = data.type;
        const sizes = { bar: [150, 55], stage: [190, 75], entrance: [120, 45] };
        const [areaWidth, areaHeight] = sizes[type] || [120, 45];
        const name = String(data.name || type).toUpperCase();

        group.add(new Konva.Rect({
            x: -areaWidth / 2,
            y: -areaHeight / 2,
            width: areaWidth,
            height: areaHeight,
            fill: '#d9d9d9',
            stroke: '#777',
            strokeWidth: 2,
            cornerRadius: 5
        }));

        group.add(new Konva.Text({
            x: -areaWidth / 2,
            y: -7,
            width: areaWidth,
            text: name,
            align: 'center',
            fontSize: 13,
            fontStyle: 'bold',
            fill: '#444'
        }));

        content.add(group);
    }

    const tableGroups = [];

    // Same rule as the server: one booking per table per night
    function isBooked(name) {
        const date = document.getElementById('reservation_date').value;

        return bookings.some(b =>
            b.table_name.toUpperCase() === name.toUpperCase() &&
            b.date === date
        );
    }

    function paintTable(group) {
        const colors = group.getAttr('booked')
            ? ['#f8c4c4', '#c0392b']
            : group === selectedTable
                ? ['#16e6ff', '#007e8d']
                : ['#d8f5e9', '#27966a'];

        const shape = group.findOne('Shape');
        shape.fill(colors[0]);
        shape.stroke(colors[1]);

        group.find('Text')[1].text(
            group.getAttr('booked') ? 'Booked' : group.getAttr('capacity') + ' seats'
        );
    }

    function refreshTables() {
        tableGroups.forEach(group => {
            group.setAttr('booked', isBooked(group.getAttr('tableName')));

            if (group.getAttr('booked') && group === selectedTable) {
                selectedTable = null;
                document.getElementById('table_number').value = '';
                document.getElementById('selectedTableLabel').textContent = 'None';
            }

            paintTable(group);
        });

        layer.draw();
    }

    function buildTable(data) {
        const shape = data.shape || 'round';
        const name = String(data.name || data.id || 'Table');
        const capacity = Number(data.capacity) || 4;

        const group = new Konva.Group({
            x: Number(data.x) || 0,
            y: Number(data.y) || 0,
            scaleX: Number(data.scaleX) || 1,
            scaleY: Number(data.scaleY) || 1,
            rotation: Number(data.rotation) || 0
        });

        let tableShape;

        if (shape === 'square') {
            tableShape = new Konva.Rect({
                x: -35,
                y: -35,
                width: 70,
                height: 70,
                fill: '#d8f5e9',
                stroke: '#27966a',
                strokeWidth: 3,
                cornerRadius: 5
            });
        } else if (shape === 'rectangle') {
            tableShape = new Konva.Rect({
                x: -48,
                y: -30,
                width: 96,
                height: 60,
                fill: '#d8f5e9',
                stroke: '#27966a',
                strokeWidth: 3,
                cornerRadius: 5
            });
        } else {
            tableShape = new Konva.Circle({
                x: 0,
                y: 0,
                radius: 38,
                fill: '#d8f5e9',
                stroke: '#27966a',
                strokeWidth: 3
            });
        }

        group.add(tableShape);

        group.add(new Konva.Text({
            x: -45,
            y: -8,
            width: 90,
            text: name,
            align: 'center',
            fontSize: 13,
            fontStyle: 'bold',
            fill: '#173c2d'
        }));

        group.add(new Konva.Text({
            x: -45,
            y: 9,
            width: 90,
            text: capacity + ' seats',
            align: 'center',
            fontSize: 10,
            fill: '#173c2d'
        }));

        group.setAttr('tableName', name);
        group.setAttr('capacity', capacity);

        group.on('click tap', function() {
            if (group.getAttr('booked')) {
                document.getElementById('capacityHint').textContent =
                    name + ' is already booked for that night.';
                return;
            }

            const previous = selectedTable;
            selectedTable = group;
            if (previous) paintTable(previous);
            paintTable(group);

            document.getElementById('table_number').value = name;
            document.getElementById('selectedTableLabel').textContent = name;

            const guests = document.getElementById('guests');
            guests.max = capacity;

            if (Number(guests.value) > capacity) {
                guests.value = capacity;
            }

            document.getElementById('capacityHint').textContent =
                'This table can accommodate up to ' + capacity + ' guests.';

            layer.draw();
        });

        group.on('mouseenter', function() {
            stage.container().style.cursor =
                group.getAttr('booked') ? 'not-allowed' : 'pointer';
        });

        group.on('mouseleave', function() {
            stage.container().style.cursor = 'default';
        });

        content.add(group);
        tableGroups.push(group);
    }

    // The floor plan that applies to the chosen date
    function pickLayout(date) {
        const dated = layouts
            .filter(l => l.start && l.end && date >= l.start && date <= l.end)
            .sort((a, b) => (new Date(a.end) - new Date(a.start)) - (new Date(b.end) - new Date(b.start)));

        return dated[0] || layouts.find(l => !l.start) || layouts[0] || { elements: [] };
    }

    let shownLayoutId = null;

    function renderLayout() {
        const date = document.getElementById('reservation_date').value;
        const layout = pickLayout(date);

        if (layout.id === shownLayoutId) {
            return;
        }

        shownLayoutId = layout.id;
        selectedTable = null;
        document.getElementById('table_number').value = '';
        document.getElementById('selectedTableLabel').textContent = 'None';
        content.destroyChildren();
        tableGroups.length = 0;

        const items = layout.elements || [];
        items.filter(i => i.type !== 'table').forEach(addDecoration);
        items.filter(i => i.type === 'table').forEach(buildTable);
    }

    document.getElementById('reservation_date').addEventListener('change', function() {
        renderLayout();
        refreshTables();
    });

    renderLayout();
    refreshTables();
} else if (container) {
    container.innerHTML = '<p>Floor plan could not be loaded. Please check the Konva script.</p>';
}

document.getElementById('reservationForm')?.addEventListener('submit', function(event) {
    // Table selection is optional.

});
</script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

<?php
require_once dirname(__DIR__) . '/includes/user_nav.php';
require_once dirname(__DIR__) . '/includes/booking.php';
requireCustomer();

$events = loadEvents();
$user = currentUser();

if (!$events) {
    header('Location: events.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = '';

$selectedEvent = (int)($_GET['event'] ?? 0);

if (!isset($events[$selectedEvent])) {
    $selectedEvent = array_key_first($events);
}

// Process ticket booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_tickets'])) {

    $eventKey = $_POST['event'] ?? '';
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 0);
    $bookTable = $_POST['book_table'] ?? 'no';

    // Validate booking information
    if (!isset($events[$eventKey])) {
        $error = 'Please select a valid event.';
    } elseif ($name === '') {
        $error = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($phone === '') {
        $error = 'Please enter your contact number.';
    } elseif ($quantity < 1 || $quantity > 10) {
        $error = 'You can book between 1 and 10 tickets.';
    } elseif (!in_array($bookTable, ['yes', 'no'], true)) {
        $error = 'Please choose whether you want to reserve a table.';
    } else {

        try {
            checkTickets((int)$eventKey, $quantity);
        } catch (BookingError $problem) {
            $error = $problem->getMessage();
        }
    }

    if ($error === '') {
        unset($_SESSION['pending_order'], $_SESSION['confirmed_order'], $_SESSION['reservation_details']);

        $event = $events[$eventKey];
        $total = $event['price'] * $quantity;

        $_SESSION['ticket_order'] = [
            'event_key' => $eventKey,
            'event_name' => $event['name'],
            'customer_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'quantity' => $quantity,
            'ticket_price' => $event['price'],
            'total' => $total,
            'booking_date' => date('Y-m-d H:i:s'),
            'book_table' => $bookTable
        ];

        if ($bookTable === 'yes') {
            header('Location: reservation.php?from=ticket');
        } else {
            header('Location: review_ticket.php');
        }
        exit;
    }

    $selectedEvent = isset($events[$eventKey]) ? (int)$eventKey : array_key_first($events);
}

$currentEvent = $events[$selectedEvent];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lunar | Book Event Tickets</title>

    <link rel="stylesheet" href="../css/ticket_booking.css?v=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/site_bg.css">
    <link rel="stylesheet" href="../css/nav.css">
</head>

<body>

<?php userNav('events', ['cta' => ['BACK TO EVENTS','events.php']]); ?>

<main>

    <section class="booking-hero">
        <p class="eyebrow">MUSIC • PEOPLE • MOMENTS</p>
        <h1>BOOK YOUR <span>TICKETS.</span></h1>
        <p>Choose your event and reserve your spot at Lunar.</p>
    </section>

    <section class="booking-section">

        <div class="section-heading">
            <p class="eyebrow">EVENT RESERVATION</p>
            <h2>YOUR NIGHT STARTS HERE.</h2>
            <p>Fill in your details to reserve your event tickets.</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="booking-layout">

            <!-- SELECTED EVENT PREVIEW -->
            <aside class="event-preview">

                <div class="event-image">
                    <img
                        id="eventImage"
                        src="<?= e($currentEvent['image']) ?>"
                        alt="<?= e($currentEvent['name']) ?>"
                    >
                    <span class="event-tag">LUNAR EVENT</span>
                </div>

                <div class="event-preview-content">
                    <p class="eyebrow">YOUR SELECTED EVENT</p>

                    <h3 id="eventName">
                        <?= e($currentEvent['name']) ?>
                    </h3>

                    <p id="eventDescription">
                        <?= e($currentEvent['description']) ?>
                    </p>

                    <div class="event-price">
                        <span>Ticket Price</span>
                        <strong id="eventPrice">
                            ₱<?= number_format($currentEvent['price'], 2) ?>
                        </strong>
                        <small>Per ticket</small>
                    </div>
                </div>

            </aside>

            <!-- BOOKING FORM -->
            <section class="booking-form-card">

                <div class="form-heading">
                    <p class="eyebrow">TICKET BOOKING</p>
                    <h2>Booking Information</h2>
                    <p>Please provide the required information below.</p>
                </div>

                <form method="POST" action="ticket_booking.php">

                    <div class="form-group">
                        <label for="event">Select Event</label>

                        <select name="event" id="event" required>

                            <?php foreach ($events as $key => $event): ?>
                                <option
                                    value="<?= e($key) ?>"
                                    <?= (int)$selectedEvent === (int)$key ? 'selected' : '' ?>
                                >
                                    <?= e($event['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="customer_name">Full Name</label>

                        <input
                            type="text"
                            id="customer_name"
                            name="customer_name"
                            placeholder="Enter your full name"
                            value="<?= e($_POST['customer_name'] ?? $user['fullname'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-row">

                        <div class="form-group">
                            <label for="email">Email Address</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email"
                                value="<?= e($_POST['email'] ?? $user['email'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="phone">Contact Number</label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="Enter your number"
                                value="<?= e($_POST['phone'] ?? $user['phone'] ?? '') ?>"
                                required
                            >
                        </div>

                    </div>

                    <div class="form-group">
                        <label for="quantity">Number of Tickets</label>

                        <select name="quantity" id="quantity" required>
                            <?php
                            $currentQuantity = (int)($_POST['quantity'] ?? 1);

                            for ($i = 1; $i <= 10; $i++):
                            ?>
                                <option
                                    value="<?= $i ?>"
                                    <?= $currentQuantity === $i ? 'selected' : '' ?>
                                >
                                    <?= $i ?> <?= $i === 1 ? 'Ticket' : 'Tickets' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <small class="field-note">You can book up to 10 tickets per transaction.</small>
                    </div>

                    <!-- OPTIONAL TABLE RESERVATION -->
<div class="table-booking-section">

    <div class="table-booking-heading">
        <h3>Would You Like to Reserve a Table?</h3>
        <p>Make your event experience more comfortable by booking a table in advance.</p>
    </div>

    <div class="table-choice">

        <label class="table-choice-option">
            <input type="radio" name="book_table" value="no" checked>
            <span>
                <strong>No, thank you</strong>
                <small>I'll only book event tickets.</small>
            </span>
        </label>

        <label class="table-choice-option">
            <input type="radio" name="book_table" value="yes">
            <span>
                <strong>Yes, reserve a table</strong>
                <small>I'd also like to book a table at Lunar.</small>
            </span>
        </label>

    </div>

    <div class="table-details" id="tableDetails">


    </div>

</div>

                    <div class="booking-total">
                        <div>
                            <span>Estimated Total</span>
                            <small id="quantityLabel">1 ticket</small>
                        </div>

                        <strong id="totalPrice">
                            ₱<?= number_format($currentEvent['price'], 2) ?>
                        </strong>
                    </div>

                    <button type="submit" name="book_tickets" class="submit-button">
                        CONTINUE
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                    <p class="form-notice">
                        <i class="fa-solid fa-lock"></i>
                        Your booking details will be used for this ticket reservation.
                    </p>

                </form>

            </section>

        </div>

    </section>

</main>

<footer class="site-footer">
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> LUNAR. ALL RIGHTS RESERVED.</span>
        <span><a href="terms.php" style="color:inherit">Terms</a> &middot; <a href="privacy.php" style="color:inherit">Privacy</a></span><span>MADE FOR THE NIGHTS THAT MATTER.</span>
    </div>
</footer>

<script>
const events = <?= json_encode($events) ?>;

const eventSelect = document.getElementById('event');
const quantitySelect = document.getElementById('quantity');

const eventName = document.getElementById('eventName');
const eventDescription = document.getElementById('eventDescription');
const eventImage = document.getElementById('eventImage');
const eventPrice = document.getElementById('eventPrice');
const totalPrice = document.getElementById('totalPrice');
const quantityLabel = document.getElementById('quantityLabel');

function formatPeso(amount) {
    return '₱' + Number(amount).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function updateBooking() {
    const selectedEvent = events[eventSelect.value];
    const quantity = Number(quantitySelect.value);

    if (!selectedEvent) return;

    eventName.textContent = selectedEvent.name;
    eventDescription.textContent = selectedEvent.description;
    eventImage.src = selectedEvent.image;
    eventImage.alt = selectedEvent.name;

    eventPrice.textContent = formatPeso(selectedEvent.price);
    totalPrice.textContent = formatPeso(selectedEvent.price * quantity);

    quantityLabel.textContent =
        quantity + (quantity === 1 ? ' ticket' : ' tickets');
}

eventSelect.addEventListener('change', updateBooking);
quantitySelect.addEventListener('change', updateBooking);

updateBooking();

// Optional table reservation
const tableOptions = document.querySelectorAll('input[name="book_table"]');

tableOptions.forEach(option => {
    option.addEventListener('change', () => {
    });
});

// Mobile navigation
const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav-links');

if (menuButton && nav) {
    menuButton.addEventListener('click', () => {
        nav.classList.toggle('active');

        const icon = menuButton.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-xmark');
    });
}
</script>

<script src="../assets/js/mobile.js"></script>
</body>
</html>

<?php
require_once 'admin_auth.php';
require_once dirname(__DIR__) . '/includes/booking.php';

$message = '';
$messageType = '';
$editEvent = null;

// Event photos are saved in assets/uploads/events and the path is kept in events.image_path
function saveEventPhoto($file)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photo could not be uploaded. Try a smaller file (up to 5 MB).');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('The photo is too big. The limit is 5 MB.');
    }

    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('The photo must be a JPG, PNG or WEBP image.');
    }

    $dir = dirname(__DIR__) . '/assets/uploads/events';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The photo could not be saved.');
    }

    return 'assets/uploads/events/' . $name;
}

function removeEventPhoto($path)
{
    if ($path && preg_match('#^assets/uploads/events/[a-f0-9]+\.(jpg|png|webp)$#', $path)) {
        @unlink(dirname(__DIR__) . '/' . $path);
    }
}

// Handle adding, editing, and deleting events
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $eventId = codeToId('EVT', $_POST['event_id'] ?? '');
    $messageType = 'error';

    try {
        if ($action === 'add_event' || $action === 'edit_event') {
            $data = [
                'name' => trim($_POST['name'] ?? ''),
                'date' => trim($_POST['date'] ?? ''),
                'time' => trim($_POST['time'] ?? ''),
                'location' => trim($_POST['location'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'capacity' => filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT),
                'price' => filter_var($_POST['ticket_price'] ?? null, FILTER_VALIDATE_FLOAT)
            ];

            if (
                $data['name'] === '' || $data['date'] === '' || $data['time'] === '' ||
                $data['location'] === '' || $data['capacity'] === false ||
                $data['capacity'] === null || $data['capacity'] < 1 ||
                $data['price'] === false || $data['price'] === null || $data['price'] < 0
            ) {
                $message = 'Please complete all required fields with valid values.';
            } elseif ($action === 'add_event') {
                try {
                    $data['image'] = saveEventPhoto($_FILES['photo'] ?? null);
                } catch (RuntimeException $ex) {
                    $message = $ex->getMessage();
                }

                if ($message === '') {
                    query(
                        'INSERT INTO events (event_name, event_date, start_time, location,
                            description, ticket_capacity, ticket_price, image_path)
                         VALUES (:name, :date, :time, :location, :description, :capacity, :price, :image)',
                        $data
                    );
                    $message = 'Event added successfully.';
                    $messageType = 'success';
                }
            } elseif (!query('SELECT 1 FROM events WHERE event_id = :id', ['id' => $eventId])->fetch()) {
                $message = 'Event not found.';
            } else {
                $oldPhoto = query('SELECT image_path FROM events WHERE event_id = :id', ['id' => $eventId])->fetchColumn();
                $newPhoto = $oldPhoto ?: null;

                try {
                    $uploaded = saveEventPhoto($_FILES['photo'] ?? null);
                    if ($uploaded) {
                        $newPhoto = $uploaded;
                    } elseif (!empty($_POST['remove_photo'])) {
                        $newPhoto = null;
                    }
                } catch (RuntimeException $ex) {
                    $message = $ex->getMessage();
                }

                if ($message === '') {
                    query(
                        'UPDATE events SET event_name = :name, event_date = :date,
                            start_time = :time, location = :location, description = :description,
                            ticket_capacity = :capacity, ticket_price = :price, image_path = :image
                         WHERE event_id = :id',
                        $data + ['image' => $newPhoto, 'id' => $eventId]
                    );
                    if ($oldPhoto && $oldPhoto !== $newPhoto) removeEventPhoto($oldPhoto);
                    $message = 'Event details updated successfully.';
                    $messageType = 'success';
                }
            }
        } elseif ($action === 'update_status') {
            $newStatus = trim($_POST['status'] ?? '');

            if (in_array($newStatus, ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'], true)) {
                query(
                    'UPDATE events SET status = :status WHERE event_id = :id',
                    ['status' => strtolower($newStatus), 'id' => $eventId]
                );
                $message = 'Event status updated successfully.';
                $messageType = 'success';
            } else {
                $message = 'Invalid event status.';
            }
        } elseif ($action === 'delete_event') {
            if (query('SELECT 1 FROM ticket_orders WHERE event_id = :id', ['id' => $eventId])->fetch()) {
                $message = 'This event has ticket bookings. Change its status to Cancelled instead.';
            } else {
                $oldPhoto = query('SELECT image_path FROM events WHERE event_id = :id', ['id' => $eventId])->fetchColumn();
                $deleted = query('DELETE FROM events WHERE event_id = :id', ['id' => $eventId])->rowCount();
                if ($deleted) removeEventPhoto($oldPhoto);
                $message = $deleted ? 'Event deleted successfully.' : 'Event not found.';
                $messageType = $deleted ? 'success' : 'error';
            }
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $message = 'The change could not be saved.';
    }

    $_SESSION['event_message'] = $message;
    $_SESSION['event_message_type'] = $messageType;

    header('Location: admin_events.php');
    exit;
}

$events = [];

foreach (query('SELECT * FROM events ORDER BY event_date, start_time') as $row) {
    $events[] = [
        'id' => makeCode('EVT', $row['event_id']),
        'name' => $row['event_name'],
        'date' => $row['event_date'],
        'time' => substr($row['start_time'], 0, 5),
        'location' => $row['location'],
        'description' => (string)$row['description'],
        'capacity' => (int)$row['ticket_capacity'],
        'ticket_price' => (float)$row['ticket_price'],
        'image' => $row['image_path'] ?? null,
        'status' => ucfirst($row['status'])
    ];
}

// Display messages after redirect
if (isset($_SESSION['event_message'])) {
    $message = $_SESSION['event_message'];
    $messageType = $_SESSION['event_message_type'] ?? 'success';

    unset($_SESSION['event_message'], $_SESSION['event_message_type']);
}

// Load event for editing
$editId = trim($_GET['edit'] ?? '');

if ($editId !== '') {
    foreach ($events as $event) {
        if ($event['id'] === $editId) {
            $editEvent = $event;
            break;
        }
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$filteredEvents = array_filter($events, function ($event) use ($search, $statusFilter) {
    $matchesSearch =
        $search === '' ||
        stripos($event['id'], $search) !== false ||
        stripos($event['name'], $search) !== false ||
        stripos($event['location'], $search) !== false;

    $matchesStatus =
        $statusFilter === 'all' ||
        strtolower($event['status']) === strtolower($statusFilter);

    return $matchesSearch && $matchesStatus;
});

// Summary counts
$totalEvents = count($events);
$upcomingEvents = count(array_filter($events, fn($e) => $e['status'] === 'Upcoming'));
$ongoingEvents = count(array_filter($events, fn($e) => $e['status'] === 'Ongoing'));
$completedEvents = count(array_filter($events, fn($e) => $e['status'] === 'Completed'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management | Lunar Admin</title>

    <link rel="stylesheet" href="../css/admin/admin_events.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <h2><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:80px;width:auto;display:block;margin:0 auto"></h2>
            <span>ADMIN PANEL</span>
        </div>

        <?php include dirname(__DIR__) . '/includes/admin_nav.php'; ?>

        <div class="sidebar-bottom">
            <a href="admin_logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <h2>Event Management</h2>
                <p>Create and manage Lunar events.</p>
            </div>

            <div class="admin-profile">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($_SESSION['fullname'] ?? 'Administrator') ?></span>
            </div>

        </header>

        <section class="page-content">

            <div class="page-heading">
                <div>
                    <h1>Event Management</h1>
                    <p>Manage event schedules, ticket prices, and event availability.</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- STATISTICS -->
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div>
                        <p>Total Events</p>
                        <h2><?= $totalEvents ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div>
                        <p>Upcoming Events</p>
                        <h2><?= $upcomingEvents ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div>
                        <p>Ongoing Events</p>
                        <h2><?= $ongoingEvents ?></h2>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <p>Completed Events</p>
                        <h2><?= $completedEvents ?></h2>
                    </div>
                </div>

            </div>

            <!-- ADD / EDIT EVENT FORM -->
            <section class="event-form-section">

                <div class="section-header">
                    <div>
                        <h2>
                            <?= $editEvent ? 'Edit Event' : 'Add New Event' ?>
                        </h2>
                        <p>
                            <?= $editEvent ? 'Update the selected event information.' : 'Enter the details for a new Lunar event.' ?>
                        </p>
                    </div>

                    <?php if ($editEvent): ?>
                        <a href="admin_events.php" class="cancel-edit">
                            <i class="fa-solid fa-xmark"></i> Cancel Edit
                        </a>
                    <?php endif; ?>
                </div>

                <form method="POST" class="event-form" enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $editEvent ? 'edit_event' : 'add_event' ?>"
                    >

                    <?php if ($editEvent): ?>
                        <input
                            type="hidden"
                            name="event_id"
                            value="<?= htmlspecialchars($editEvent['id']) ?>"
                        >
                    <?php endif; ?>

                    <div class="form-grid">

                        <div class="form-group full">
                            <label for="name">Event Name *</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Enter event name"
                                value="<?= htmlspecialchars($editEvent['name'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="date">Event Date *</label>
                            <input
                                type="date"
                                id="date"
                                name="date"
                                value="<?= htmlspecialchars($editEvent['date'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="time">Event Time *</label>
                            <input
                                type="time"
                                id="time"
                                name="time"
                                value="<?= htmlspecialchars($editEvent['time'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group full">
                            <label for="location">Event Location *</label>
                            <input
                                type="text"
                                id="location"
                                name="location"
                                placeholder="Enter event location"
                                value="<?= htmlspecialchars($editEvent['location'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="capacity">Ticket Capacity *</label>
                            <input
                                type="number"
                                id="capacity"
                                name="capacity"
                                min="1"
                                placeholder="e.g. 100"
                                value="<?= htmlspecialchars((string)($editEvent['capacity'] ?? '')) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="ticket_price">Ticket Price (₱) *</label>
                            <input
                                type="number"
                                id="ticket_price"
                                name="ticket_price"
                                min="0"
                                step="0.01"
                                placeholder="e.g. 500"
                                value="<?= htmlspecialchars((string)($editEvent['ticket_price'] ?? '')) ?>"
                                required
                            >
                        </div>

                        <div class="form-group full">
                            <label for="photo">Event Photo (JPG, PNG or WEBP, up to 5 MB)</label>
                            <?php if (!empty($editEvent['image'])): ?>
                                <img src="../<?= htmlspecialchars($editEvent['image']) ?>" alt="Current event photo"
                                     style="display:block;max-width:240px;max-height:150px;border-radius:8px;margin:6px 0 8px;object-fit:cover">
                                <label style="font-weight:400;display:flex;gap:6px;align-items:center;margin-bottom:8px">
                                    <input type="checkbox" name="remove_photo" value="1"> Remove this photo
                                </label>
                            <?php endif; ?>
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                            <img id="photoPreview" alt="" style="display:none;max-width:240px;max-height:150px;border-radius:8px;margin-top:8px;object-fit:cover">
                        </div>

                        <div class="form-group full">
                            <label for="description">Event Description</label>
                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="Write a short description of the event..."
                            ><?= htmlspecialchars($editEvent['description'] ?? '') ?></textarea>
                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="submit-btn">
                            <i class="fa-solid <?= $editEvent ? 'fa-floppy-disk' : 'fa-plus' ?>"></i>
                            <?= $editEvent ? 'Save Changes' : 'Add Event' ?>
                        </button>
                    </div>

                </form>

            </section>

            <!-- EVENT RECORDS -->
            <section class="events-section">

                <div class="section-header">
                    <div>
                        <h2>Event Records</h2>
                        <p>View and manage all scheduled events.</p>
                    </div>
                </div>

                <form method="GET" class="filter-form">

                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search event name, code, or location..."
                            value="<?= htmlspecialchars($search) ?>"
                        >
                    </div>

                    <select name="status">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="Upcoming" <?= $statusFilter === 'Upcoming' ? 'selected' : '' ?>>Upcoming</option>
                        <option value="Ongoing" <?= $statusFilter === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
                        <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>

                    <button type="submit" class="filter-btn">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>

                </form>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Event Code</th>
                                <th>Event Details</th>
                                <th>Date & Time</th>
                                <th>Capacity</th>
                                <th>Ticket Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($filteredEvents)): ?>

                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fa-solid fa-calendar-xmark"></i>
                                        <p>No events found.</p>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredEvents as $event): ?>

                                    <tr>
                                        <td class="event-code">
                                            <?= htmlspecialchars($event['id']) ?>
                                        </td>

                                        <td class="event-details">
                                            <?php if (!empty($event['image'])): ?>
                                                <img src="../<?= htmlspecialchars($event['image']) ?>" alt=""
                                                     style="width:56px;height:38px;object-fit:cover;border-radius:6px;float:left;margin-right:10px">
                                            <?php endif; ?>
                                            <strong><?= htmlspecialchars($event['name']) ?></strong>
                                            <small><?= htmlspecialchars($event['location']) ?></small>
                                        </td>

                                        <td>
                                            <strong><?= date('M d, Y', strtotime($event['date'])) ?></strong>
                                            <small><?= date('h:i A', strtotime($event['time'])) ?></small>
                                        </td>

                                        <td><?= (int)$event['capacity'] ?> tickets</td>

                                        <td class="event-price">
                                            ₱<?= number_format((float)$event['ticket_price'], 2) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= strtolower($event['status']) ?>">
                                                <?= htmlspecialchars($event['status']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="action-buttons">

                                                <a
                                                    href="admin_events.php?edit=<?= urlencode($event['id']) ?>"
                                                    class="edit-btn"
                                                    title="Edit event"
                                                >
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>

                                                <form method="POST" class="status-form">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id']) ?>">

                                                    <select
                                                        name="status"
                                                        aria-label="Change status for <?= htmlspecialchars($event['name']) ?>"
                                                        onchange="this.form.submit()"
                                                    >
                                                        <option value="" selected disabled>Status</option>
                                                        <option value="Upcoming">Upcoming</option>
                                                        <option value="Ongoing">Ongoing</option>
                                                        <option value="Completed">Completed</option>
                                                        <option value="Cancelled">Cancelled</option>
                                                    </select>
                                                </form>

                                                <form
                                                    method="POST"
                                                    class="delete-form"
                                                    onsubmit="return confirm('Are you sure you want to delete this event?');"
                                                >
                                                    <input type="hidden" name="action" value="delete_event">
                                                    <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id']) ?>">

                                                    <button type="submit" class="delete-btn" title="Delete event">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <p class="table-note">
                    Events are saved in the database and shown on the customer Events page.
                </p>

            </section>

        </section>

    </main>

</div>

<script>
document.getElementById('photo')?.addEventListener('change', function () {
    const preview = document.getElementById('photoPreview');
    const file = this.files[0];
    if (!file) { preview.style.display = 'none'; return; }
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
});

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
}
</script>

<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>

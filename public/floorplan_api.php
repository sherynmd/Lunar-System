<?php
// Lunar floor plan storage endpoint (admin and cashier only)

require_once dirname(__DIR__) . '/includes/booking.php';

header('Content-Type: application/json');

function respond($success, $message, $status = 200, array $extra = [])
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message] + $extra);
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true)) {
    respond(false, 'Please log in as an administrator or cashier.', 403);
}

try {
    $rows = floorplanRows();
} catch (Throwable $problem) {
    error_log($problem->getMessage());
    respond(false, 'Floor plans are not set up yet. Run lunar_update11.sql in HeidiSQL first.', 500);
}

function summary($row)
{
    return [
        'id' => (int)$row['floorplan_id'],
        'name' => $row['name'],
        'start_date' => $row['start_date'],
        'end_date' => $row['end_date'],
        'is_default' => (bool)$row['is_default']
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // One layout, with its elements
    if (isset($_GET['id'])) {
        foreach ($rows as $row) {
            if ((int)$row['floorplan_id'] === (int)$_GET['id']) {
                echo json_encode(summary($row) + ['elements' => $row['elements']]);
                exit;
            }
        }
        respond(false, 'That layout no longer exists.', 404);
    }

    // The list of layouts
    echo json_encode(['layouts' => array_map('summary', $rows)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed.', 405);
}

// Requiring JSON blocks forms submitted from other websites
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    respond(false, 'Invalid request.', 415);
}

$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    respond(false, 'Invalid floor plan data.', 400);
}

$id = (int)($body['id'] ?? 0);
$current = null;

foreach ($rows as $row) {
    if ((int)$row['floorplan_id'] === $id) {
        $current = $row;
    }
}

// ---- Delete a layout ----
if (($body['action'] ?? '') === 'delete') {
    if (!$current) {
        respond(false, 'That layout no longer exists.', 404);
    }
    if ($current['is_default']) {
        respond(false, 'The regular layout cannot be deleted.', 400);
    }

    transaction(function () use ($id) {
        query('DELETE FROM floorplans WHERE floorplan_id = :id', ['id' => $id]);
        floorplanSyncTables();
    });

    respond(true, 'Layout deleted.');
}

// ---- Save a layout ----
$layout = $body['elements'] ?? null;

if (!is_array($layout)) {
    respond(false, 'Invalid floor plan data.', 400);
}

$name = trim((string)($body['name'] ?? ''));
$start = trim((string)($body['start_date'] ?? ''));
$end = trim((string)($body['end_date'] ?? ''));
$isDefault = $current && $current['is_default'];

if ($name === '' || strlen($name) > 80) {
    respond(false, 'Please give the layout a name (up to 80 characters).', 400);
}

if ($isDefault) {
    $start = $end = null;
} else {
    foreach ([$start, $end] as $day) {
        $parsed = DateTime::createFromFormat('!Y-m-d', $day);
        if (!$parsed || $parsed->format('Y-m-d') !== $day) {
            respond(false, 'Please choose the first and last date for this layout.', 400);
        }
    }
    if ($end < $start) {
        respond(false, 'The last date cannot be before the first date.', 400);
    }

    foreach ($rows as $row) {
        if (!$row['is_default'] && (int)$row['floorplan_id'] !== $id
            && $start <= $row['end_date'] && $end >= $row['start_date']) {
            respond(false, 'These dates overlap with "' . $row['name'] . '" ('
                . $row['start_date'] . ' to ' . $row['end_date'] . '). Choose different dates.', 400);
        }
    }
}

// Check the tables before saving anything
$tables = [];

foreach ($layout as $item) {
    if (!is_array($item)) {
        respond(false, 'Invalid floor plan data.', 400);
    }

    if (($item['type'] ?? '') !== 'table') {
        continue;
    }

    $tableName = trim((string)($item['name'] ?? ''));
    $capacity = (int)($item['capacity'] ?? 0);
    $shape = (string)($item['shape'] ?? '');
    $key = strtoupper($tableName);

    if ($tableName === '' || strlen($tableName) > 10) {
        respond(false, 'Table names must be 1 to 10 characters.', 400);
    }
    if (isset($tables[$key])) {
        respond(false, 'Two tables are named ' . $tableName . '. Rename one.', 400);
    }
    if ($capacity < 1 || $capacity > 50) {
        respond(false, $tableName . ' needs a capacity from 1 to 50.', 400);
    }
    if (!in_array($shape, ['round', 'square', 'rectangle'], true)) {
        respond(false, $tableName . ' has an unknown shape.', 400);
    }

    $tables[$key] = ['number' => $tableName, 'shape' => $shape, 'capacity' => $capacity];
}

try {
    $savedId = transaction(function () use ($id, $current, $name, $start, $end, $layout, $tables) {
        $json = json_encode($layout, JSON_UNESCAPED_SLASHES);
        $values = ['name' => $name, 'start' => $start ?: null, 'end' => $end ?: null, 'layout' => $json, 'now' => date('Y-m-d H:i:s')];

        if ($current) {
            query(
                'UPDATE floorplans SET name = :name, start_date = :start, end_date = :end, layout = :layout, updated_at = :now
                 WHERE floorplan_id = :id',
                $values + ['id' => $id]
            );
            $savedId = $id;
        } else {
            query(
                'INSERT INTO floorplans (name, start_date, end_date, layout, updated_at)
                 VALUES (:name, :start, :end, :layout, :now)',
                $values
            );
            $savedId = (int)db()->lastInsertId();
        }

        // Make sure every table of this layout exists in restaurant_tables (reservations point to it)
        foreach ($tables as $table) {
            $tableId = query('SELECT table_id FROM restaurant_tables WHERE table_number = :number', ['number' => $table['number']])->fetchColumn();

            if ($tableId) {
                query(
                    'UPDATE restaurant_tables SET shape = :shape, capacity = :capacity WHERE table_id = :id',
                    ['shape' => $table['shape'], 'capacity' => $table['capacity'], 'id' => $tableId]
                );
            } else {
                query(
                    'INSERT INTO restaurant_tables (table_number, shape, capacity) VALUES (:number, :shape, :capacity)',
                    $table
                );
            }
        }

        floorplanSyncTables();

        return $savedId;
    });
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(false, 'Unable to save the floor plan.', 500);
}

respond(true, 'Floor plan saved successfully.', 200, ['id' => $savedId]);

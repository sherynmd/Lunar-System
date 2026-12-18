<?php
// Floor plans: one regular layout plus layouts for a range of dates (for example an event night)
require_once __DIR__ . '/booking.php';

// All saved layouts, oldest first. The regular layout (no dates) is created from data/floorplan.json the first time.
function floorplanRows()
{
    $rows = query('SELECT * FROM floorplans ORDER BY floorplan_id')->fetchAll();

    if (!$rows) {
        $file = dirname(__DIR__) . '/data/floorplan.json';
        $json = is_file($file) ? file_get_contents($file) : '[]';
        json_decode($json);
        query(
            'INSERT INTO floorplans (name, start_date, end_date, layout, updated_at)
             VALUES (:name, NULL, NULL, :layout, :now)',
            ['name' => 'Regular layout', 'layout' => json_last_error() === JSON_ERROR_NONE ? $json : '[]', 'now' => date('Y-m-d H:i:s')]
        );
        $rows = query('SELECT * FROM floorplans ORDER BY floorplan_id')->fetchAll();
    }

    foreach ($rows as &$row) {
        $elements = json_decode($row['layout'], true);
        $elements = is_array($elements) ? $elements : [];

        foreach ($elements as &$item) {
            $item['type'] = floorElementType($item);
        }
        unset($item);

        $row['elements'] = $elements;
        $row['is_default'] = $row['start_date'] === null;
    }

    return $rows;
}

// The layout that applies on a date: the one whose date range contains it (the shortest range wins),
// otherwise the regular layout.
function floorplanPick(array $rows, $date)
{
    $best = null;
    $default = null;

    foreach ($rows as $row) {
        if ($row['is_default']) {
            $default = $default ?? $row;
            continue;
        }

        if ($date !== '' && $date >= $row['start_date'] && $date <= $row['end_date']) {
            $length = strtotime($row['end_date']) - strtotime($row['start_date']);
            $bestLength = $best ? strtotime($best['end_date']) - strtotime($best['start_date']) : PHP_INT_MAX;

            if ($length <= $bestLength) {
                $best = $row;
            }
        }
    }

    return $best ?? $default;
}

// null means floor plans are not set up (lunar_update11.sql was not run), so the old rules are used
function floorplanForDate($date)
{
    try {
        return floorplanPick(floorplanRows(), (string)$date);
    } catch (Throwable $problem) {
        return null;
    }
}

// What the customer's reservation page needs
function floorplanLayoutsForCustomers()
{
    try {
        $out = [];

        foreach (floorplanRows() as $row) {
            $out[] = [
                'id' => (int)$row['floorplan_id'],
                'name' => $row['name'],
                'start' => $row['start_date'],
                'end' => $row['end_date'],
                'elements' => $row['elements']
            ];
        }

        return $out;
    } catch (Throwable $problem) {
        $file = dirname(__DIR__) . '/data/floorplan.json';
        $elements = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        $elements = is_array($elements) ? $elements : [];

        foreach ($elements as &$item) {
            $item['type'] = floorElementType($item);
        }

        return [['id' => 0, 'name' => 'Regular layout', 'start' => null, 'end' => null, 'elements' => $elements]];
    }
}

// A table stays switched on while it appears in at least one layout
// (removed tables are only switched off, so old reservations stay intact)
function floorplanSyncTables()
{
    $used = [];

    foreach (floorplanRows() as $row) {
        foreach ($row['elements'] as $item) {
            if (($item['type'] ?? '') === 'table') {
                $used[strtoupper(trim((string)$item['name']))] = true;
            }
        }
    }

    query('UPDATE restaurant_tables SET is_active = 0');

    foreach (array_keys($used) as $name) {
        query('UPDATE restaurant_tables SET is_active = 1 WHERE UPPER(table_number) = :name', ['name' => $name]);
    }
}

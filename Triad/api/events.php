<?php
/**
 * api/events.php — Server-Sent Events for real-time inventory
 *
 * Streams live stock updates to the browser every 4 seconds.
 * No extra software needed — works with plain XAMPP/PHP.
 *
 * Sends two event types:
 *   event: inventory  — all stock-tracked items (qty, available, threshold)
 *   event: ping       — heartbeat to keep the connection alive
 *
 * Usage in JS:
 *   const es = new EventSource('../api/events.php');
 *   es.addEventListener('inventory', e => { const data = JSON.parse(e.data); ... });
 */

// ── Override config.php headers (SSE needs its own Content-Type) ──
// We require config AFTER setting headers to avoid the JSON content-type
// being sent first.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'triad_pos');

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');         // Disable nginx buffering if used
header('Access-Control-Allow-Origin: *');

// Disable output buffering so data streams immediately
if (ob_get_level()) ob_end_clean();

function getSSEDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) return null;
    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Send an SSE message to the browser.
 * @param string $event  Event name (e.g. 'inventory', 'ping')
 * @param mixed  $data   Data to send — will be JSON-encoded
 */
function sendEvent(string $event, $data): void {
    echo "event: {$event}\n";
    echo "data: " . json_encode($data) . "\n\n";
    if (ob_get_level()) ob_flush();
    flush();
}

/**
 * Fetch all stock-tracked items from the menu table.
 * Returns an array of [ id, name, category, qty, threshold, unit, available ]
 */
function fetchInventory(): array {
    $db = getSSEDB();
    if (!$db) return [];

    $result = $db->query("
        SELECT id, name, category, qty, threshold, unit, available, price
        FROM menu
        WHERE type = 'stock'
        ORDER BY category, name
    ");

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'id'        => intval($row['id']),
            'name'      => $row['name'],
            'category'  => $row['category'],
            'qty'       => intval($row['qty']),
            'threshold' => intval($row['threshold']),
            'unit'      => $row['unit'],
            'available' => intval($row['available']) === 1,
            'price'     => floatval($row['price']),
        ];
    }
    $db->close();
    return $rows;
}

// ── Main SSE loop ──────────────────────────────────────────────────────────
// Runs until the browser closes the connection (connection_aborted() = true)
// or until max_execution_time is hit (set high below).

// Give the script enough time to keep streaming (5 minutes per connection)
set_time_limit(300);

$lastSnapshot = null;   // Track last sent data to avoid redundant pushes
$tick         = 0;

while (!connection_aborted()) {

    $inventory = fetchInventory();

    // Only send 'inventory' event if data actually changed
    $snapshot = md5(json_encode($inventory));
    if ($snapshot !== $lastSnapshot) {
        sendEvent('inventory', [
            'items'     => $inventory,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
        $lastSnapshot = $snapshot;
    }

    // Send a heartbeat ping every ~20 seconds to keep the connection alive
    // (browsers close idle SSE connections after ~30s without data)
    if ($tick % 5 === 0) {
        sendEvent('ping', ['t' => time()]);
    }

    $tick++;
    sleep(4); // Poll DB every 4 seconds
}

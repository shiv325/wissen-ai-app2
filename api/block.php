<?php
// api/block.php
// POST /api/block.php
// Body: { "employee_id": INT, "seat_id": INT, "date": "YYYY-MM-DD", "duration_minutes": INT }
// Temporarily holds a seat for a limited time (default 10 minutes)

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$body            = getRequestBody();
$employeeId      = (int)($body['employee_id']      ?? 0);
$seatId          = (int)($body['seat_id']          ?? 0);
$date            = $body['date']                   ?? '';
$durationMinutes = (int)($body['duration_minutes'] ?? 10);

// Clamp block duration between 1 and 30 minutes
$durationMinutes = max(1, min(30, $durationMinutes));

if (!$employeeId || !$seatId || !$date) {
    jsonResponse(['error' => 'employee_id, seat_id, and date are required'], 400);
}

if (!DateTime::createFromFormat('Y-m-d', $date)) {
    jsonResponse(['error' => 'Invalid date format'], 400);
}

if (isWeekend($date) || isHoliday($date)) {
    jsonResponse(['error' => 'Office closed on this date'], 400);
}

if (!isBookingOpen($date)) {
    jsonResponse(['error' => 'Booking window is closed'], 400);
}

$employee = getEmployee($employeeId);
if (!$employee) {
    jsonResponse(['error' => 'Employee not found'], 404);
}

$seat = getSeatInfo($seatId);
if (!$seat) {
    jsonResponse(['error' => 'Seat not found'], 404);
}

$expiry = date('Y-m-d H:i:s', time() + ($durationMinutes * 60));

$pdo = getDB();

try {
    $pdo->beginTransaction();

    // Purge any expired blocks first
    $pdo->exec("DELETE FROM bookings WHERE status = 'blocked' AND expiry < NOW()");

    // Check existing booking/block
    $check = $pdo->prepare("SELECT id, status FROM bookings WHERE seat_id = ? AND date = ? FOR UPDATE");
    $check->execute([$seatId, $date]);
    $existing = $check->fetch();

    if ($existing) {
        $pdo->rollBack();
        $msg = $existing['status'] === 'blocked' ? 'Seat is already blocked' : 'Seat is already booked';
        jsonResponse(['error' => $msg], 409);
    }

    $insert = $pdo->prepare("
        INSERT INTO bookings (employee_id, seat_id, date, status, expiry)
        VALUES (?, ?, ?, 'blocked', ?)
    ");
    $insert->execute([$employeeId, $seatId, $date, $expiry]);
    $blockId = $pdo->lastInsertId();

    $pdo->commit();

    jsonResponse([
        'success'          => true,
        'message'          => "Seat blocked for {$durationMinutes} minutes",
        'block_id'         => (int)$blockId,
        'expiry'           => $expiry,
        'duration_minutes' => $durationMinutes,
        'seat'             => $seat,
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Block failed: ' . $e->getMessage()], 500);
}

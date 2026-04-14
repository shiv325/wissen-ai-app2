<?php
// api/book.php
// POST /api/book.php
// Body: { "employee_id": INT, "seat_id": INT, "date": "YYYY-MM-DD" }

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

$body        = getRequestBody();
$employeeId  = (int)($body['employee_id'] ?? 0);
$seatId      = (int)($body['seat_id']     ?? 0);
$date        = $body['date']              ?? '';

// --- Input validation ---
if (!$employeeId || !$seatId || !$date) {
    jsonResponse(['error' => 'employee_id, seat_id, and date are required'], 400);
}

if (!DateTime::createFromFormat('Y-m-d', $date)) {
    jsonResponse(['error' => 'Invalid date format (expected YYYY-MM-DD)'], 400);
}

// --- Holiday / weekend ---
if (isWeekend($date)) {
    jsonResponse(['error' => 'Office is closed on weekends'], 400);
}

if (isHoliday($date)) {
    jsonResponse(['error' => 'Cannot book on a public holiday'], 400);
}

// --- Booking window ---
if (!isBookingOpen($date)) {
    jsonResponse(['error' => 'Booking window closed. Book before 4 PM the previous day'], 400);
}

// --- Employee check ---
$employee = getEmployee($employeeId);
if (!$employee) {
    jsonResponse(['error' => 'Employee not found'], 404);
}

// --- Seat check ---
$seat = getSeatInfo($seatId);
if (!$seat) {
    jsonResponse(['error' => 'Seat not found'], 404);
}

// --- Batch / seat-type authorization ---
$batchAllowed = isAllowedDay((int)$employee['batch'], $date);

if ($seat['type'] === 'fixed') {
    if ((int)$seat['assigned_batch'] !== (int)$employee['batch']) {
        jsonResponse(['error' => 'This fixed seat belongs to another batch'], 403);
    }
    if (!$batchAllowed) {
        jsonResponse(['error' => 'Your batch is not scheduled on this date. You may only book floating seats'], 403);
    }
} // floating seats are always available to any employee

// --- Weekly limit (max 3 bookings per week) ---
$weeklyCount = getWeeklyBookingCount($employeeId, $date);
if ($weeklyCount >= 3) {
    jsonResponse(['error' => 'Weekly booking limit reached (max 3 days per week)'], 403);
}

// --- Transaction: check + insert atomically ---
$pdo = getDB();

try {
    $pdo->beginTransaction();

    // Lock check for existing booking
    $checkStmt = $pdo->prepare("
        SELECT id, status FROM bookings
        WHERE seat_id = ? AND date = ?
        FOR UPDATE
    ");
    $checkStmt->execute([$seatId, $date]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $pdo->rollBack();
        $msg = $existing['status'] === 'blocked' ? 'Seat is currently blocked' : 'Seat is already booked';
        jsonResponse(['error' => $msg], 409);
    }

    // Check employee doesn't already have a booking that day
    $selfCheck = $pdo->prepare("
        SELECT id FROM bookings
        WHERE employee_id = ? AND date = ? AND status = 'booked'
    ");
    $selfCheck->execute([$employeeId, $date]);
    if ($selfCheck->fetch()) {
        $pdo->rollBack();
        jsonResponse(['error' => 'You already have a booking on this date'], 409);
    }

    // Insert booking
    $insert = $pdo->prepare("
        INSERT INTO bookings (employee_id, seat_id, date, status)
        VALUES (?, ?, ?, 'booked')
    ");
    $insert->execute([$employeeId, $seatId, $date]);
    $bookingId = $pdo->lastInsertId();

    $pdo->commit();

    jsonResponse([
        'success'    => true,
        'message'    => 'Seat booked successfully',
        'booking_id' => (int)$bookingId,
        'seat'       => $seat,
        'employee'   => $employee,
        'date'       => $date,
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Booking failed: ' . $e->getMessage()], 500);
}

<?php
// api/seats.php
// GET /api/seats.php?date=YYYY-MM-DD&employee_id=INT
// Returns all seats with their status for the given date

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$date        = $_GET['date']        ?? '';
$employeeId  = (int)($_GET['employee_id'] ?? 0);

// --- Validate date ---
if (!$date || !DateTime::createFromFormat('Y-m-d', $date)) {
    jsonResponse(['error' => 'Invalid or missing date (expected YYYY-MM-DD)'], 400);
}

$ts = strtotime($date);
if ($ts < strtotime('today')) {
    jsonResponse(['error' => 'Cannot query past dates'], 400);
}

// --- Validate employee ---
if ($employeeId <= 0) {
    jsonResponse(['error' => 'Missing employee_id'], 400);
}

$employee = getEmployee($employeeId);
if (!$employee) {
    jsonResponse(['error' => 'Employee not found'], 404);
}

// --- Holiday / weekend check ---
if (isWeekend($date)) {
    jsonResponse(['error' => 'Office is closed on weekends', 'is_holiday' => true], 200);
}

if (isHoliday($date)) {
    jsonResponse(['error' => 'This is a public holiday', 'is_holiday' => true], 200);
}

// --- Build response ---
$seats         = getSeatsForDate($date, (int)$employee['batch']);
$batchAllowed  = isAllowedDay((int)$employee['batch'], $date);
$bookingOpen   = isBookingOpen($date);
$weeklyCount   = getWeeklyBookingCount($employeeId, $date);

jsonResponse([
    'date'          => $date,
    'employee'      => $employee,
    'batch_allowed' => $batchAllowed,
    'booking_open'  => $bookingOpen,
    'weekly_bookings'=> $weeklyCount,
    'is_holiday'    => false,
    'seats'         => $seats,
]);

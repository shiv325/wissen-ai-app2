<?php
// api/cancel.php
// POST /api/cancel.php
// Body: { "booking_id": INT, "employee_id": INT }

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

$body       = getRequestBody();
$bookingId  = (int)($body['booking_id']  ?? 0);
$employeeId = (int)($body['employee_id'] ?? 0);

if (!$bookingId || !$employeeId) {
    jsonResponse(['error' => 'booking_id and employee_id are required'], 400);
}

$pdo = getDB();

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND employee_id = ?");
$stmt->execute([$bookingId, $employeeId]);
$booking = $stmt->fetch();

if (!$booking) {
    jsonResponse(['error' => 'Booking not found or does not belong to this employee'], 404);
}

// Cannot cancel past bookings
if ($booking['date'] < date('Y-m-d')) {
    jsonResponse(['error' => 'Cannot cancel past bookings'], 400);
}

$del = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
$del->execute([$bookingId]);

jsonResponse([
    'success' => true,
    'message' => 'Booking cancelled successfully',
    'booking_id' => $bookingId,
]);

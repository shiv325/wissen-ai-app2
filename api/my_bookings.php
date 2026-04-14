<?php
// api/my_bookings.php
// GET /api/my_bookings.php?employee_id=INT&from=YYYY-MM-DD&to=YYYY-MM-DD

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$employeeId = (int)($_GET['employee_id'] ?? 0);
$from       = $_GET['from'] ?? date('Y-m-d');
$to         = $_GET['to']   ?? date('Y-m-d', strtotime('+30 days'));

if (!$employeeId) {
    jsonResponse(['error' => 'employee_id is required'], 400);
}

$employee = getEmployee($employeeId);
if (!$employee) {
    jsonResponse(['error' => 'Employee not found'], 404);
}

$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT
        b.id AS booking_id,
        b.date,
        b.status,
        b.expiry,
        b.created_at,
        s.seat_label,
        s.type AS seat_type,
        s.floor_zone
    FROM bookings b
    JOIN seats s ON s.id = b.seat_id
    WHERE b.employee_id = ?
      AND b.date BETWEEN ? AND ?
    ORDER BY b.date ASC
");
$stmt->execute([$employeeId, $from, $to]);
$bookings = $stmt->fetchAll();

jsonResponse([
    'employee' => $employee,
    'from'     => $from,
    'to'       => $to,
    'bookings' => $bookings,
    'total'    => count($bookings),
]);

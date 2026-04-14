<?php
// api/admin/stats.php
// GET /api/admin/stats.php?date=YYYY-MM-DD
// Returns utilization stats for a given date

require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$date = $_GET['date'] ?? date('Y-m-d');

$pdo = getDB();

// Total seats
$total = $pdo->query("SELECT COUNT(*) AS cnt FROM seats")->fetch()['cnt'];

// Booked seats for date
$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM bookings WHERE date = ? AND status = 'booked'");
$stmt->execute([$date]);
$booked = $stmt->fetch()['cnt'];

// Blocked seats for date
$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM bookings WHERE date = ? AND status = 'blocked' AND expiry > NOW()");
$stmt->execute([$date]);
$blocked = $stmt->fetch()['cnt'];

// Per-zone utilization
$zoneStmt = $pdo->prepare("
    SELECT s.floor_zone, COUNT(b.id) AS booked_count, COUNT(s.id) AS total_count
    FROM seats s
    LEFT JOIN bookings b ON b.seat_id = s.id AND b.date = ? AND b.status = 'booked'
    GROUP BY s.floor_zone
");
$zoneStmt->execute([$date]);
$zones = $zoneStmt->fetchAll();

// Top bookers this week
$topStmt = $pdo->prepare("
    SELECT e.name, e.batch, COUNT(b.id) AS booking_count
    FROM bookings b
    JOIN employees e ON e.id = b.employee_id
    WHERE YEARWEEK(b.date, 1) = YEARWEEK(?, 1) AND b.status = 'booked'
    GROUP BY b.employee_id
    ORDER BY booking_count DESC
    LIMIT 10
");
$topStmt->execute([$date]);
$topBookers = $topStmt->fetchAll();

jsonResponse([
    'date'            => $date,
    'total_seats'     => (int)$total,
    'booked'          => (int)$booked,
    'blocked'         => (int)$blocked,
    'available'       => (int)$total - (int)$booked - (int)$blocked,
    'utilization_pct' => $total > 0 ? round(($booked / $total) * 100, 1) : 0,
    'zones'           => $zones,
    'top_bookers'     => $topBookers,
]);

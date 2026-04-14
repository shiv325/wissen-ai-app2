<?php
// includes/helpers.php
// Core business logic helpers

require_once __DIR__ . '/config.php';

/**
 * Determines if a given batch is allowed to come in on a specific date.
 * Alternating bi-weekly schedule:
 *   Batch 1: Week A → Mon/Tue/Wed | Week B → Thu/Fri
 *   Batch 2: Week A → Thu/Fri    | Week B → Mon/Tue/Wed
 */
function isAllowedDay(int $batch, string $date): bool {
    $ts   = strtotime($date);
    $week = ((int)date('W', $ts) % 2) + 1; // 1 or 2
    $day  = date('D', $ts);                // Mon, Tue, ...

    $mwf  = ['Mon', 'Tue', 'Wed'];
    $thf  = ['Thu', 'Fri'];

    if ($batch === 1) {
        return ($week === 1 && in_array($day, $mwf))
            || ($week === 2 && in_array($day, $thf));
    } else {
        return ($week === 1 && in_array($day, $thf))
            || ($week === 2 && in_array($day, $mwf));
    }
}

/**
 * Returns true if date is a public holiday.
 */
function isHoliday(string $date): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id FROM holidays WHERE date = ?");
    $stmt->execute([$date]);
    return (bool)$stmt->fetch();
}

/**
 * Returns true if date is a weekend.
 */
function isWeekend(string $date): bool {
    $day = date('D', strtotime($date));
    return in_array($day, ['Sat', 'Sun']);
}

/**
 * Returns true if booking is still open (before 4 PM previous day).
 */
function isBookingOpen(string $date): bool {
    $cutoff = strtotime($date . ' -1 day ' . BOOKING_CUTOFF_HOUR . ':00:00');
    return time() <= $cutoff;
}

/**
 * Purge expired blocked seats.
 */
function purgeExpiredBlocks(): void {
    $pdo = getDB();
    $pdo->exec("DELETE FROM bookings WHERE status = 'blocked' AND expiry < NOW()");
}

/**
 * Get seat type for a given seat id.
 */
function getSeatInfo(int $seatId): ?array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, seat_label, type, assigned_batch, floor_zone FROM seats WHERE id = ?");
    $stmt->execute([$seatId]);
    return $stmt->fetch() ?: null;
}

/**
 * Get employee info.
 */
function getEmployee(int $employeeId): ?array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, squad_id, batch FROM employees WHERE id = ?");
    $stmt->execute([$employeeId]);
    return $stmt->fetch() ?: null;
}

/**
 * Check how many bookings an employee has this week.
 */
function getWeeklyBookingCount(int $employeeId, string $date): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt FROM bookings
        WHERE employee_id = ?
          AND YEARWEEK(date, 1) = YEARWEEK(?, 1)
          AND status = 'booked'
    ");
    $stmt->execute([$employeeId, $date]);
    $row = $stmt->fetch();
    return (int)($row['cnt'] ?? 0);
}

/**
 * Get all seats with their status for a given date.
 * Respects batch allocation and floating availability.
 */
function getSeatsForDate(string $date, int $employeeBatch): array {
    purgeExpiredBlocks();
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT
            s.id,
            s.seat_label,
            s.type,
            s.assigned_batch,
            s.floor_zone,
            b.status AS booking_status,
            b.employee_id AS booked_by
        FROM seats s
        LEFT JOIN bookings b ON b.seat_id = s.id AND b.date = ?
        ORDER BY s.type, s.id
    ");
    $stmt->execute([$date]);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $allowed = false;

        if ($row['type'] === 'floating') {
            $allowed = true;
        } elseif ((int)$row['assigned_batch'] === $employeeBatch && isAllowedDay($employeeBatch, $date)) {
            $allowed = true;
        } elseif (!isAllowedDay($employeeBatch, $date)) {
            // Employee's off-day; only floating seats visible as bookable
            $allowed = ($row['type'] === 'floating');
        } else {
            // Fixed seat belongs to other batch
            $allowed = false;
        }

        $status = 'unavailable';
        if ($row['booking_status'] === 'booked') {
            $status = 'booked';
        } elseif ($row['booking_status'] === 'blocked') {
            $status = 'blocked';
        } elseif ($allowed) {
            $status = 'available';
        }

        $result[] = [
            'id'            => (int)$row['id'],
            'label'         => $row['seat_label'],
            'type'          => $row['type'],
            'zone'          => $row['floor_zone'],
            'assigned_batch'=> $row['assigned_batch'],
            'status'        => $status,
            'booked_by'     => $row['booked_by'],
        ];
    }
    return $result;
}

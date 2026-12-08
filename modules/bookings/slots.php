<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_any_permission(['booking.create', 'booking.update']);

header('Content-Type: application/json; charset=utf-8');

$fieldId = (int) ($_GET['field_id'] ?? 0);
$date = trim((string) ($_GET['date'] ?? ''));
$excludeId = (int) ($_GET['exclude_id'] ?? 0);

if ($fieldId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['booked' => []]);
    exit;
}

$sql = "SELECT start_time, end_time, status
        FROM bookings
        WHERE field_id = ?
          AND booking_date = ?
          AND status <> 'cancelled'";
$params = [$fieldId, $date];

if ($excludeId > 0) {
    $sql .= ' AND id <> ?';
    $params[] = $excludeId;
}

$sql .= ' ORDER BY start_time ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$booked = array_map(static fn($r) => [
    'start'  => format_time_short($r['start_time']),
    'end'    => format_time_short($r['end_time']),
    'status' => $r['status'],
], $rows);

echo json_encode(['booked' => $booked]);

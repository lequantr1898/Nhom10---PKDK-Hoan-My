<?php

declare(strict_types=1);

const STAFF_PAGE_SIZE = 25;
const APPOINTMENT_EVENT_LABELS = [
    'confirmed' => 'Xác nhận lịch', 'rescheduled' => 'Đổi giờ khám', 'rejected' => 'Từ chối lịch',
    'checked_in' => 'Ghi nhận tiếp đón', 'completed' => 'Hoàn tất khám',
];

function staffPageNumber(mixed $page): int
{
    $number = filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
    return $number ?: 1;
}

function staffAppointmentFilters(array $input): array
{
    $filters = array_fill_keys(['q', 'status', 'department', 'date', 'name', 'phone'], '');
    foreach ($filters as $key => $unused) {
        $filters[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    }
    $filters['q'] = mb_substr($filters['q'], 0, 100, 'UTF-8');
    $filters['name'] = mb_substr($filters['name'], 0, 100, 'UTF-8');
    if (!preg_match('/\A0[0-9]{9}\z/', $filters['phone']) || $filters['name'] === '') {
        $filters['phone'] = $filters['name'] = '';
    }
    if (!isset(APPOINTMENT_STATUSES[$filters['status']]) && $filters['status'] !== 'overdue') {
        $filters['status'] = '';
    }
    if (!isset(DEPARTMENTS[$filters['department']])) {
        $filters['department'] = '';
    }
    $date = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $filters['date'])
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $filters['date']) : false;
    if (!$date || $date->format('Y-m-d') !== $filters['date'] || $date->format('Y') < '1000' || $date->format('Y') > '9998') {
        $filters['date'] = '';
    }
    return $filters;
}

function staffAppointments(array $filters, int $page): array
{
    $conditions = [];
    $values = [];
    if ($filters['status'] === 'overdue') {
        $conditions[] = "status = 'pending' AND scheduled_at <= ?";
        $values[] = date('Y-m-d H:i:s');
    } elseif ($filters['status'] !== '') {
        $conditions[] = 'status = ?';
        $values[] = $filters['status'];
    }
    if ($filters['department'] !== '') {
        $conditions[] = 'department = ?';
        $values[] = $filters['department'];
    }
    if ($filters['q'] !== '') {
        $conditions[] = '(LOCATE(?, patient_name) > 0 OR LOCATE(?, phone) > 0 OR LOCATE(?, code) > 0)';
        array_push($values, $filters['q'], $filters['q'], $filters['q']);
    }
    if ($filters['date'] !== '') {
        $day = new DateTimeImmutable($filters['date']);
        $conditions[] = 'scheduled_at >= ? AND scheduled_at < ?';
        array_push($values, $day->format('Y-m-d H:i:s'), $day->modify('+1 day')->format('Y-m-d H:i:s'));
    }
    if ($filters['phone'] !== '') {
        $conditions[] = 'phone = ? AND patient_name = ?';
        array_push($values, $filters['phone'], $filters['name']);
    }
    return staffPageResults('SELECT * FROM appointments'
        . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY id DESC', $values, $page);
}

function staffPatientDirectory(string $search, int $page): array
{
    $conditions = $search === '' ? '' : ' WHERE (LOCATE(?, patient_name) > 0 OR LOCATE(?, phone) > 0)';
    $values = $search === '' ? [] : [$search, $search];
    return staffPageResults("SELECT MIN(patient_name) AS patient_name, phone, COUNT(*) AS appointment_count,
        SUM(status = 'completed') AS completed_count, MAX(scheduled_at) AS latest_scheduled_at
        FROM appointments" . $conditions . ' GROUP BY patient_name, phone
        ORDER BY latest_scheduled_at DESC, patient_name, phone', $values, $page);
}

function staffPageResults(string $query, array $values, int $page): array
{
    $statement = db()->prepare($query . ' LIMIT ' . (STAFF_PAGE_SIZE + 1) . ' OFFSET ' . (($page - 1) * STAFF_PAGE_SIZE));
    $statement->execute($values);
    $rows = $statement->fetchAll();
    return ['items' => array_slice($rows, 0, STAFF_PAGE_SIZE), 'page' => $page, 'has_more' => count($rows) > STAFF_PAGE_SIZE];
}

function staffOverview(): array
{
    $counts = array_fill_keys(array_keys(APPOINTMENT_STATUSES), 0);
    $statement = db()->prepare("SELECT status, COUNT(*) AS total, SUM(status = 'pending' AND scheduled_at <= ?) AS overdue
        FROM appointments GROUP BY status");
    $statement->execute([date('Y-m-d H:i:s')]);
    $counts['overdue'] = 0;
    foreach ($statement as $row) {
        $counts[$row['status']] = (int) $row['total'];
        $counts['overdue'] += (int) $row['overdue'];
    }
    $counts['support_waiting'] = (int) db()->query("SELECT COUNT(*) FROM support_conversations WHERE state = 'waiting'")->fetchColumn();
    return $counts;
}

function appointmentEvents(int|string $id): array
{
    $statement = db()->prepare('SELECT action, previous_scheduled_at, scheduled_at, occurred_at
        FROM appointment_events WHERE appointment_id = ? ORDER BY id DESC');
    $statement->execute([$id]);
    return $statement->fetchAll();
}

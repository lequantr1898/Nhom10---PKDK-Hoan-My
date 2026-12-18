<?php

declare(strict_types=1);

const REMINDER_LEAD_HOURS = 24;

function reminderTime(array $appointment): DateTimeImmutable
{
    return (new DateTimeImmutable($appointment['scheduled_at']))->modify('-' . REMINDER_LEAD_HOURS . ' hours');
}

function simulateReminder(string $code): bool
{
    return deliverReminder($code, new DateTimeImmutable(), true);
}

function deliverReminder(string $code, DateTimeImmutable $now, bool $advanceClock = false): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $appointment = findAppointment($code, true);
        if (!$appointment || $appointment['status'] !== 'confirmed' || new DateTimeImmutable($appointment['scheduled_at']) <= $now) {
            if ($advanceClock) {
                throw new DomainException('Vui lòng xác nhận một lịch khám còn hiệu lực trước khi chạy mô phỏng.');
            }
            $pdo->commit();
            return false;
        }

        $dueAt = reminderTime($appointment);
        if (!$advanceClock && $dueAt > $now) {
            $pdo->commit();
            return false;
        }
        $sentAt = max($dueAt, $now)->format('Y-m-d H:i:s');
        $department = DEPARTMENTS[$appointment['department']][0];
        $body = "Hoàn Mỹ nhắc lịch khám\n\nChào {$appointment['patient_name']}, bạn có lịch khám tại khoa $department.\n"
            . 'Giờ khám: ' . formatSchedule($appointment['scheduled_at']) . "\nMã lịch hẹn: $code";
        $statement = $pdo->prepare('INSERT INTO reminders (appointment_id, appointment_revision, body, simulated_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE id = reminders.id');
        $statement->execute([$appointment['id'], $appointment['revision'], $body, $sentAt]);
        $pdo->commit();
        return $statement->rowCount() === 1;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function processDueReminders(DateTimeImmutable $now): int
{
    $statement = db()->prepare("SELECT a.code FROM appointments a LEFT JOIN reminders r
        ON r.appointment_id = a.id AND r.appointment_revision = a.revision
        WHERE a.status = 'confirmed' AND a.scheduled_at > ? AND a.scheduled_at <= ? AND r.id IS NULL
        ORDER BY a.scheduled_at LIMIT 100");
    $statement->execute([$now->format('Y-m-d H:i:s'), $now->modify('+' . REMINDER_LEAD_HOURS . ' hours')->format('Y-m-d H:i:s')]);
    $count = 0;
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $count += (int) deliverReminder($code, $now);
    }
    return $count;
}

function remindersFor(array $appointment): array
{
    $statement = db()->prepare('SELECT * FROM reminders WHERE appointment_id = ? ORDER BY id ASC');
    $statement->execute([$appointment['id']]);
    return $statement->fetchAll();
}

function currentReminder(array $appointment, array $reminders): ?array
{
    $latest = $reminders[array_key_last($reminders)] ?? null;
    return $latest && $latest['appointment_revision'] === $appointment['revision'] ? $latest : null;
}

function reminderStatus(array $appointment, ?array $current): string
{
    if ($current) {
        return $current['opened_at'] === null ? 'Đã gửi' : 'Khách đã xem';
    }
    return $appointment['status'] === 'confirmed' && $appointment['scheduled_at'] > date('Y-m-d H:i:s')
        ? 'Chờ gửi' : 'Chưa có tin nhắc';
}

function markReminderOpened(string $visitorToken, string $code, string $reminderId): void
{
    $statement = db()->prepare('UPDATE reminders r JOIN appointments a ON a.id = r.appointment_id
        JOIN appointment_history h ON h.appointment_id = a.id
        SET r.opened_at = GREATEST(r.simulated_at, ?)
        WHERE h.browser_hash = UNHEX(?) AND a.code = ? AND r.id = ? AND r.opened_at IS NULL');
    $statement->execute([date('Y-m-d H:i:s'), hash('sha256', $visitorToken), $code, $reminderId]);
}

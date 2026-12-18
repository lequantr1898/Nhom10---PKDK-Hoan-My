<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

const DEPARTMENTS = [
    'noi-tong-quat' => ['Nội tổng quát', 'Dành cho người lớn muốn kiểm tra sức khỏe định kỳ, theo dõi bệnh đang điều trị hoặc tìm hiểu gói khám có xét nghiệm.'],
    'nhi-khoa' => ['Nhi khoa', 'Thăm khám cho trẻ em, từ kiểm tra sức khỏe định kỳ và theo dõi tăng trưởng đến trao đổi về các vấn đề hô hấp, tiêu hóa hoặc dinh dưỡng.'],
    'tai-mui-hong' => ['Tai Mũi Họng', 'Thăm khám và tái khám các vấn đề về tai, mũi, xoang và họng như ù tai, nghẹt mũi kéo dài hoặc khàn tiếng.'],
];
const APPOINTMENT_SLOTS = ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00'];
const APPOINTMENT_WINDOW_DAYS = 60;
const APPOINTMENT_STATUSES = [
    'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'rejected' => 'Đã từ chối',
    'checked_in' => 'Đã tiếp đón', 'completed' => 'Đã hoàn tất',
];

final class AppointmentStateConflict extends DomainException {}

function appointmentStatusLabel(array $appointment): string
{
    if ($appointment['status'] === 'pending' && $appointment['scheduled_at'] <= date('Y-m-d H:i:s')) {
        return 'Quá giờ, chưa xác nhận';
    }
    return APPOINTMENT_STATUSES[$appointment['status']];
}

function db(bool $reconnect = false): PDO
{
    static $pdo;
    if (!$pdo || $reconnect) {
        $configPath = __DIR__ . '/../.local-mysql/app.ini';
        $config = is_file($configPath) ? parse_ini_file($configPath, false, INI_SCANNER_RAW) : [];
        $host = getenv('HOANMY_DB_HOST') ?: ($config['host'] ?? '127.0.0.1');
        $port = getenv('HOANMY_DB_PORT') ?: ($config['port'] ?? '3307');
        $user = getenv('HOANMY_DB_USER') ?: ($config['user'] ?? 'hoanmy_app');
        $password = getenv('HOANMY_DB_PASSWORD');
        $connection = new PDO(
            "mysql:host=$host;port=$port;dbname=hoan_my_demo;charset=utf8mb4",
            $user,
            $password === false ? ($config['password'] ?? '') : $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $version = (string) $connection->getAttribute(PDO::ATTR_SERVER_VERSION);
        if (stripos($version, 'MariaDB') !== false || version_compare($version, '8.0', '<')) {
            throw new PDOException('Ứng dụng cần kết nối tới MySQL 8.0 trở lên.');
        }
        $pdo = $connection;
    }
    return $pdo;
}

function appointmentDay(string $date, DateTimeImmutable $now): DateTimeImmutable
{
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)) {
        throw new DomainException('Vui lòng chọn ngày khám hợp lệ.');
    }
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$day || $day->format('Y-m-d') !== $date) {
        throw new DomainException('Vui lòng chọn ngày khám hợp lệ.');
    }
    $today = $now->setTime(0, 0);
    if ($day < $today || $day > $today->modify('+' . APPOINTMENT_WINDOW_DAYS . ' days')) {
        throw new DomainException('Vui lòng chọn ngày khám trong 60 ngày tới.');
    }
    return $day;
}

function appointmentTime(string $date, string $slot): DateTimeImmutable
{
    if (!in_array($slot, APPOINTMENT_SLOTS, true)) {
        throw new DomainException('Vui lòng chọn khung giờ khám hợp lệ.');
    }
    $now = new DateTimeImmutable();
    $time = appointmentDay($date, $now)->modify($slot);
    if ($time <= $now) {
        throw new DomainException('Vui lòng chọn giờ khám trong 60 ngày tới.');
    }
    return $time;
}

function appointmentSlotAvailability(string $department, string $date, string $excludeCode = ''): array
{
    if (!isset(DEPARTMENTS[$department])) {
        throw new DomainException('Vui lòng chọn chuyên khoa.');
    }
    $now = new DateTimeImmutable();
    $day = appointmentDay($date, $now);
    $statement = db()->prepare('SELECT reserved_at FROM appointments
        WHERE department = ? AND reserved_at >= ? AND reserved_at < ? AND code <> ?');
    $statement->execute([$department, $day->format('Y-m-d H:i:s'), $day->modify('+1 day')->format('Y-m-d H:i:s'), $excludeCode]);
    $booked = array_flip($statement->fetchAll(PDO::FETCH_COLUMN));

    $slots = [];
    foreach (APPOINTMENT_SLOTS as $slot) {
        $time = $day->modify($slot);
        if (isset($booked[$time->format('Y-m-d H:i:s')])) {
            $slots[$slot] = 'booked';
        } else {
            $slots[$slot] = $time <= $now ? 'past' : 'available';
        }
    }
    return $slots;
}

function createAppointment(array $input, string $historyToken): string
{
    $name = $input['patient_name'];
    $phone = $input['phone'];
    $department = $input['department'];
    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
        throw new DomainException('Vui lòng nhập họ tên từ 2 đến 100 ký tự.');
    }
    if (!preg_match('/^0[0-9]{9}$/D', $phone)) {
        throw new DomainException('Vui lòng nhập số điện thoại mẫu gồm 10 chữ số, bắt đầu bằng 0.');
    }
    if (!isset(DEPARTMENTS[$department])) {
        throw new DomainException('Vui lòng chọn chuyên khoa.');
    }
    $time = appointmentTime($input['date'], $input['slot']);
    $code = 'HM-' . strtoupper(bin2hex(random_bytes(4)));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('INSERT INTO appointments (code, patient_name, phone, department, scheduled_at) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$code, $name, $phone, $department, $time->format('Y-m-d H:i:s')]);
        rememberAppointment($historyToken, (string) $pdo->lastInsertId());
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException) {
            handleSlotConflict($exception);
        }
        throw $exception;
    }
    return $code;
}

function handleSlotConflict(PDOException $exception): never
{
    if (($exception->errorInfo[1] ?? 0) === 1062 && str_contains($exception->getMessage(), 'unique_department_slot')) {
        throw new AppointmentStateConflict('Khung giờ này đã có lịch ở chuyên khoa đã chọn. Vui lòng chọn giờ khác.');
    }
    throw $exception;
}

function findAppointment(string $code, bool $forUpdate = false): ?array
{
    $query = 'SELECT * FROM appointments WHERE code = ?';
    $statement = db()->prepare($forUpdate ? $query . ' FOR UPDATE' : $query);
    $statement->execute([$code]);
    return $statement->fetch() ?: null;
}

function rememberAppointment(string $token, int|string $id): void
{
    $statement = db()->prepare('INSERT INTO appointment_history (browser_hash, appointment_id) VALUES (UNHEX(?), ?)
        ON DUPLICATE KEY UPDATE appointment_id = appointment_history.appointment_id');
    $statement->execute([hash('sha256', $token), $id]);
}

function lookupAppointment(string $code, string $phone): ?array
{
    $statement = db()->prepare('SELECT id, code FROM appointments WHERE code = ? AND phone = ?');
    $statement->execute([$code, $phone]);
    return $statement->fetch() ?: null;
}

function patientAppointmentHistory(string $token): array
{
    $statement = db()->prepare('SELECT a.code, a.patient_name, a.department, a.scheduled_at, a.status
        FROM appointment_history h INNER JOIN appointments a ON a.id = h.appointment_id
        WHERE h.browser_hash = UNHEX(?) ORDER BY a.scheduled_at DESC, a.id DESC');
    $statement->execute([hash('sha256', $token)]);
    return $statement->fetchAll();
}

function patientAppointment(string $token, string $code): ?array
{
    $statement = db()->prepare('SELECT a.* FROM appointment_history h INNER JOIN appointments a ON a.id = h.appointment_id
        WHERE h.browser_hash = UNHEX(?) AND a.code = ?');
    $statement->execute([hash('sha256', $token), $code]);
    return $statement->fetch() ?: null;
}

function updateAppointment(string $code, ?string $date = null, ?string $slot = null): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $current = findAppointment($code, true);
        if (!$current || !in_array($current['status'], ['pending', 'confirmed'], true)) {
            throw new AppointmentStateConflict('Lịch đã đổi trạng thái. Vui lòng kiểm tra lại trước khi cập nhật.');
        }
        $time = appointmentTime($date ?? substr($current['scheduled_at'], 0, 10), $slot ?? substr($current['scheduled_at'], 11, 5))
            ->format('Y-m-d H:i:s');
        if ($current['status'] === 'pending' || $current['scheduled_at'] !== $time) {
            $statement = $pdo->prepare("UPDATE appointments
                SET revision = revision + IF(scheduled_at = ?, 0, 1), scheduled_at = ?, status = 'confirmed'
                WHERE id = ?");
            $statement->execute([$time, $time, $current['id']]);
            recordAppointmentEvent($current, $current['status'] === 'pending' ? 'confirmed' : 'rescheduled', $time);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException) {
            handleSlotConflict($exception);
        }
        throw $exception;
    }
}

function transitionAppointment(string $code, string $status, string $reason = ''): void
{
    $update = match ($status) {
        'rejected' => "status = 'rejected', rejection_reason = ? WHERE id = ? AND status = 'pending'",
        'checked_in' => "status = 'checked_in', checked_in_at = ? WHERE id = ? AND status = 'confirmed'",
        'completed' => "status = 'completed', completed_at = ? WHERE id = ? AND status = 'checked_in'",
        default => throw new DomainException('Trạng thái lịch hẹn không hợp lệ.'),
    };
    if (mb_strlen($reason, 'UTF-8') > 300) {
        throw new DomainException('Lý do từ chối cần có tối đa 300 ký tự.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $current = findAppointment($code, true);
        if (!$current) {
            throw new AppointmentStateConflict('Không tìm thấy lịch hẹn.');
        }
        $statement = $pdo->prepare('UPDATE appointments SET ' . $update);
        $statement->execute([$status === 'rejected' ? $reason : date('Y-m-d H:i:s'), $current['id']]);
        if ($statement->rowCount() === 0) {
            throw new AppointmentStateConflict('Lịch đã đổi trạng thái. Vui lòng mở lại lịch hẹn để kiểm tra.');
        }
        recordAppointmentEvent($current, $status, $current['scheduled_at']);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function recordAppointmentEvent(array $appointment, string $action, string $schedule): void
{
    $statement = db()->prepare('INSERT INTO appointment_events
        (appointment_id, action, previous_scheduled_at, scheduled_at, occurred_at) VALUES (?, ?, ?, ?, ?)');
    $statement->execute([$appointment['id'], $action, $appointment['scheduled_at'], $schedule, date('Y-m-d H:i:s')]);
}

function formatSchedule(string $time): string
{
    return (new DateTimeImmutable($time))->format('H:i · d/m/Y');
}

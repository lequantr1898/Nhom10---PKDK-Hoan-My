<?php

declare(strict_types=1);

require __DIR__ . '/../app/portal.php';
if (!STAFF_PORTAL) {
    portalNotFound();
}

require __DIR__ . '/../app/staff-session.php';
require __DIR__ . '/../app/appointments.php';
require __DIR__ . '/../app/reminders.php';
require __DIR__ . '/../app/staff-backend.php';
require __DIR__ . '/../app/support.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiString(array $data, string $key): string
{
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

function jsonBody(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') {
        respond(['error' => 'Yêu cầu cần có Content-Type application/json.'], 415);
    }
    $body = file_get_contents('php://input', false, null, 0, 16385);
    if (strlen($body) > 16384) {
        respond(['error' => 'Nội dung yêu cầu quá dài.'], 413);
    }
    $data = json_decode($body, false, 8, JSON_THROW_ON_ERROR);
    if (!$data instanceof stdClass) {
        respond(['error' => 'Nội dung yêu cầu cần là đối tượng JSON.'], 400);
    }
    return (array) $data;
}

function apiAppointment(array $appointment): array
{
    unset($appointment['id'], $appointment['reserved_at']);
    $appointment['status_label'] = appointmentStatusLabel($appointment);
    $appointment['department_label'] = DEPARTMENTS[$appointment['department']][0] ?? $appointment['department'];
    return $appointment;
}

function apiSession(): array
{
    return ['authenticated' => staffSignedIn(), 'csrf_token' => $_SESSION['csrf']];
}

$resource = apiString($_GET, 'resource');
$method = $_SERVER['REQUEST_METHOD'];
$methods = [
    'session' => ['GET', 'POST', 'DELETE'], 'overview' => ['GET'], 'appointments' => ['GET', 'PATCH'],
    'patients' => ['GET'], 'reminders' => ['GET', 'POST'], 'support' => ['GET', 'POST'],
];

if (!isset($methods[$resource])) {
    respond(['error' => 'Không tìm thấy tài nguyên.'], 404);
}
if (!in_array($method, $methods[$resource], true)) {
    header('Allow: ' . implode(', ', $methods[$resource]));
    respond(['error' => 'Phương thức không được hỗ trợ.'], 405);
}
if ($resource !== 'session' && !staffSignedIn()) {
    respond(['error' => 'Vui lòng đăng nhập khu vực nhân viên.'], 401);
}
if ($method !== 'GET' && !validCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    respond(['error' => 'Mã CSRF không hợp lệ.'], 403);
}

try {
    if ($resource === 'session') {
        if ($method === 'POST' && !startStaffSession(apiString(jsonBody(), 'pin'))) {
            respond(['error' => 'Mã truy cập chưa đúng.'], 401);
        }
        if ($method === 'DELETE') {
            endStaffSession();
        }
        respond(apiSession());
    }

    session_write_close();
    $page = staffPageNumber($_GET['p'] ?? null);
    if ($resource === 'overview') {
        respond(['counts' => staffOverview()]);
    }
    if ($resource === 'patients') {
        respond(staffPatientDirectory(mb_substr(apiString($_GET, 'q'), 0, 100, 'UTF-8'), $page));
    }
    if ($resource === 'support') {
        $id = apiString($_GET, 'chat');
        if ($id === '' && $method === 'GET') {
            respond(['items' => supportQueue()]);
        }
        $conversation = preg_match('/\A[1-9][0-9]{0,19}\z/', $id) ? staffSupportConversation($id) : null;
        if (!$conversation) {
            respond(['error' => 'Không tìm thấy yêu cầu tư vấn.'], 404);
        }
        if ($method === 'POST') {
            replySupportMessage($id, apiString(jsonBody(), 'message'));
            $conversation = staffSupportConversation($id);
        }
        respond(['conversation' => $conversation, 'messages' => supportMessages($id)], $method === 'POST' ? 201 : 200);
    }

    $code = strtoupper(apiString($_GET, 'code'));
    if ($resource === 'appointments' && $method === 'GET' && $code === '') {
        $results = staffAppointments(staffAppointmentFilters($_GET), $page);
        $results['items'] = array_map('apiAppointment', $results['items']);
        respond($results);
    }
    $appointment = preg_match('/\AHM-[A-F0-9]{8}\z/', $code) ? findAppointment($code) : null;
    if (!$appointment) {
        respond(['error' => 'Không tìm thấy lịch hẹn.'], 404);
    }
    if ($resource === 'reminders') {
        $created = $method === 'POST' && simulateReminder($code);
        $items = array_map(static fn (array $row): array => [
            'body' => $row['body'], 'simulated_at' => $row['simulated_at'], 'revision' => $row['appointment_revision'],
            'opened_at' => $row['opened_at'],
        ], remindersFor($appointment));
        respond(['items' => $items, 'created' => $created], $created ? 201 : 200);
    }
    if ($method === 'PATCH') {
        $data = jsonBody();
        $status = apiString($data, 'status');
        if ($status === 'confirmed') {
            if (!array_key_exists('date', $data) && !array_key_exists('slot', $data)) {
                updateAppointment($code);
            } else {
                updateAppointment($code, apiString($data, 'date'), apiString($data, 'slot'));
            }
        } else {
            transitionAppointment($code, $status, apiString($data, 'reason'));
        }
        $appointment = findAppointment($code);
    }
    respond(['appointment' => apiAppointment($appointment), 'events' => appointmentEvents($appointment['id'])]);
} catch (JsonException) {
    respond(['error' => 'Nội dung JSON không hợp lệ.'], 400);
} catch (AppointmentStateConflict $exception) {
    respond(['error' => $exception->getMessage()], 409);
} catch (DomainException $exception) {
    respond(['error' => $exception->getMessage()], 422);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    respond(['error' => 'Chưa kết nối được dữ liệu quản lý bệnh viện.'], 503);
}

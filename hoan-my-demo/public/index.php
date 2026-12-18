<?php

declare(strict_types=1);

require __DIR__ . '/../app/portal.php';
require __DIR__ . '/../app/appointments.php';
require __DIR__ . '/../app/reminders.php';
require __DIR__ . '/../app/support.php';
if (STAFF_PORTAL) {
    require __DIR__ . '/../app/staff-backend.php';
}

const PATIENT_HISTORY_COOKIE = 'hoanmy_history';
const STAFF_PAGES = ['staff', 'staff-support', 'staff-patients'];

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function value(array $fields, string $name): string
{
    return is_string($fields[$name] ?? null) ? trim($fields[$name]) : '';
}

function go(string $page, array $parameters = []): never
{
    header('Location: index.php?' . http_build_query(['page' => $page] + $parameters), true, 303);
    exit;
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . escape($_SESSION['csrf']) . '">';
}

function historyToken(): string
{
    $cookie = value($_COOKIE, PATIENT_HISTORY_COOKIE);
    return preg_match('/\A[a-f0-9]{64}\z/', $cookie) ? $cookie : ($_SESSION['history_token'] ?? '');
}

function saveHistoryToken(string $token): void
{
    $_SESSION['history_token'] = $token;
    setcookie(PATIENT_HISTORY_COOKIE, $token, [
        'expires' => time() + 365 * 86400,
        'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function appointmentDepartmentField(string $department = ''): void
{
    ?>
    <label>Chuyên khoa
        <select required name="department">
            <option value="">Chọn chuyên khoa</option>
            <?php foreach (DEPARTMENTS as $key => [$name]): ?>
                <option value="<?= escape($key) ?>" <?= $key === $department ? 'selected' : '' ?>><?= escape($name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php
}

function appointmentDateField(string $date = ''): void
{
    $today = new DateTimeImmutable('today');
    ?>
    <label>Ngày khám<input required type="date" name="date" min="<?= $today->format('Y-m-d') ?>" max="<?= $today->modify('+' . APPOINTMENT_WINDOW_DAYS . ' days')->format('Y-m-d') ?>" value="<?= escape($date) ?>"></label>
    <?php
}

function appointmentSlotField(string $slot = ''): void
{
    ?>
    <fieldset class="slot-field" aria-describedby="slot-status">
        <legend>Giờ khám</legend>
        <p class="slot-status" id="slot-status" role="status">Giờ khám được kiểm tra khi bạn gửi lịch.</p>
        <div class="slot-grid">
            <?php foreach (APPOINTMENT_SLOTS as $time): ?>
                <label class="slot-option">
                    <input type="radio" name="slot" value="<?= $time ?>" required <?= $time === $slot ? 'checked' : '' ?>>
                    <span class="slot-label"><span><?= $time ?></span><small class="slot-state" hidden></small></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php
}

$page = value($_GET, 'page') ?: (STAFF_PORTAL ? 'staff' : 'home');
$allowedPages = STAFF_PORTAL ? [...STAFF_PAGES, 'messages', 'availability'] : ['home', 'specialty', 'booking', 'receipt', 'history', 'support', 'messages', 'availability'];
if ($page !== 'support-notifications' && !in_array($page, $allowedPages, true)) {
    portalNotFound();
}
if ($page !== 'support-notifications' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = value($_POST, 'action');
    $allowedActions = STAFF_PORTAL
        ? ['staff-login', 'staff-logout', 'save-appointment', 'change-appointment-status', 'simulate', 'support-reply']
        : ['book', 'lookup-appointment', 'support-send', 'support-handoff', 'open-reminder'];
    if (!in_array($action, $allowedActions, true)) {
        portalNotFound();
    }
}

require __DIR__ . '/../app/staff-session.php';
$supportEmbed = $page === 'support' && value($_GET, 'embed') === '1';
$supportUrl = $supportEmbed ? 'index.php?page=support&embed=1' : 'index.php?page=support';
$code = value($_GET, 'code');
$chatId = value($_GET, 'chat');
$staff = staffSignedIn();

if ($page === 'support-notifications') {
    header('Content-Type: application/json; charset=UTF-8');
    $method = $_SERVER['REQUEST_METHOD'];
    if (STAFF_PORTAL && !$staff) {
        http_response_code(401);
        exit;
    }
    if ($method !== 'GET' && $method !== 'POST') {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }
    if ($method === 'POST' && !validCsrf(value($_POST, 'csrf'))) {
        http_response_code(403);
        exit;
    }

    $visitorToken = STAFF_PORTAL ? null : historyToken();
    session_write_close();
    try {
        if ($method === 'GET') {
            echo json_encode(['unread' => supportHasUnread($visitorToken)]);
        } else {
            $messageId = value($_POST, 'message_id');
            $conversation = STAFF_PORTAL
                ? (preg_match('/\A[1-9][0-9]{0,19}\z/', $chatId) ? staffSupportConversation($chatId) : null)
                : ($visitorToken !== '' ? supportConversation($visitorToken) : null);
            if (!$conversation || !preg_match('/\A[1-9][0-9]{0,19}\z/', $messageId)) {
                http_response_code(404);
                exit;
            }
            markSupportRead($conversation['id'], STAFF_PORTAL ? 'staff' : 'visitor', $messageId);
            http_response_code(204);
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
    }
    exit;
}

if ($page === 'availability' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    session_write_close();
    header('Content-Type: application/json; charset=UTF-8');
    if (STAFF_PORTAL && !$staff) {
        http_response_code(401);
        echo json_encode(['error' => 'Vui lòng đăng nhập khu vực nhân viên.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    try {
        $slots = appointmentSlotAvailability(value($_GET, 'department'), value($_GET, 'date'), $staff ? $code : '');
        echo json_encode(['slots' => $slots]);
    } catch (DomainException $exception) {
        http_response_code(400);
        echo json_encode(['error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        echo json_encode(['error' => 'Chưa tải được khung giờ khám.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$error = '';
$notice = '';
if (!$supportEmbed && value($_GET, 'poll') !== '1') {
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
}
$historyToken = STAFF_PORTAL ? '' : historyToken();
$history = null;
$lookup = ['code' => '', 'phone' => ''];
$appointment = null;
$appointments = [];
$events = [];
$overview = [];
$hasMore = false;
$patients = [];
$staffPage = STAFF_PORTAL ? staffPageNumber($_GET['p'] ?? null) : 1;
$patientSearch = mb_substr(value($_GET, 'q'), 0, 100, 'UTF-8');
$reminders = [];
$currentReminder = null;
$staffReminder = false;
$staffFilters = STAFF_PORTAL ? staffAppointmentFilters($_GET) : [];
$staffListParams = array_filter($staffFilters) + ($staffPage > 1 ? ['p' => $staffPage] : []);
$conversation = null;
$chatMessages = [];
$queue = [];
$chatDraft = '';
$booking = [
    'patient_name' => '', 'phone' => '', 'department' => value($_GET, 'department'), 'date' => value($_GET, 'date'), 'slot' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf(value($_POST, 'csrf'))) {
        http_response_code(400);
        $error = 'Phiên thao tác đã hết hạn. Vui lòng tải lại trang.';
    } else {
        try {
            switch ($action) {
                case 'open-reminder':
                    $page = 'messages';
                    $reminderId = value($_POST, 'reminder');
                    if ($historyToken === '' || !preg_match('/\A[1-9][0-9]{0,19}\z/', $reminderId)) {
                        throw new DomainException('Vui lòng tra cứu lại lịch hẹn để mở tin nhắc.');
                    }
                    markReminderOpened($historyToken, $code, $reminderId);
                    go('messages', ['code' => $code]);
                case 'book':
                    $page = 'booking';
                    foreach (array_keys($booking) as $field) {
                        $booking[$field] = value($_POST, $field);
                    }
                    $booking['phone'] = str_replace(' ', '', $booking['phone']);
                    $historyToken = $historyToken ?: bin2hex(random_bytes(32));
                    $code = createAppointment($booking, $historyToken);
                    saveHistoryToken($historyToken);
                    $_SESSION['last_patient_code'] = $code;
                    go('receipt', ['code' => $code]);
                case 'lookup-appointment':
                    $page = 'history';
                    $lookup['code'] = strtoupper(value($_POST, 'code'));
                    $lookup['phone'] = str_replace(' ', '', value($_POST, 'phone'));
                    $matched = preg_match('/\AHM-[A-F0-9]{8}\z/', $lookup['code']) && preg_match('/\A0[0-9]{9}\z/', $lookup['phone'])
                        ? lookupAppointment($lookup['code'], $lookup['phone'])
                        : null;
                    if (!$matched) {
                        throw new DomainException('Không tìm thấy lịch hẹn khớp với mã lịch và số điện thoại đã nhập.');
                    }
                    $historyToken = $historyToken ?: bin2hex(random_bytes(32));
                    rememberAppointment($historyToken, $matched['id']);
                    saveHistoryToken($historyToken);
                    $_SESSION['last_patient_code'] = $matched['code'];
                    $_SESSION['notice'] = 'Lịch hẹn đã có trong danh sách của bạn.';
                    go('history');
                case 'support-send':
                case 'support-handoff':
                    $page = 'support';
                    $chatDraft = value($_POST, 'message');
                    $historyToken = $historyToken ?: bin2hex(random_bytes(32));
                    sendSupportMessage($historyToken, $chatDraft, $action === 'support-handoff');
                    saveHistoryToken($historyToken);
                    go('support', $supportEmbed ? ['embed' => '1'] : []);
                case 'support-reply':
                    $page = 'staff-support';
                    if (!$staff) {
                        http_response_code(403);
                        throw new DomainException('Vui lòng đăng nhập khu vực nhân viên.');
                    }
                    $chatId = value($_POST, 'chat');
                    if (!ctype_digit($chatId) || strlen($chatId) > 20) {
                        throw new DomainException('Không tìm thấy yêu cầu tư vấn.');
                    }
                    $chatDraft = value($_POST, 'message');
                    replySupportMessage($chatId, $chatDraft);
                    go('staff-support', ['chat' => $chatId]);
                case 'staff-login':
                    $returnPage = value($_POST, 'return');
                    $page = in_array($returnPage, STAFF_PAGES, true) ? $returnPage : 'staff';
                    if (!startStaffSession(value($_POST, 'pin'))) {
                        throw new DomainException('Mã truy cập chưa đúng.');
                    }
                    go($page);
                case 'staff-logout':
                case 'save-appointment':
                case 'change-appointment-status':
                case 'simulate':
                    $page = 'staff';
                    if (!$staff) {
                        http_response_code(403);
                        throw new DomainException('Vui lòng đăng nhập khu vực nhân viên.');
                    }
                    if ($action === 'staff-logout') {
                        endStaffSession();
                        go('staff');
                    }
                    $code = value($_POST, 'code');
                    if (!findAppointment($code)) {
                        throw new DomainException('Không tìm thấy lịch hẹn.');
                    }
                    if ($action === 'save-appointment') {
                        $staffDate = value($_POST, 'date');
                        $staffSlot = value($_POST, 'slot');
                        updateAppointment($code, $staffDate, $staffSlot);
                        $_SESSION['notice'] = 'Đã xác nhận và lưu thông tin lịch hẹn.';
                        go('staff', ['code' => $code] + $staffListParams);
                    }
                    if ($action === 'change-appointment-status') {
                        transitionAppointment($code, value($_POST, 'status'), value($_POST, 'reason'));
                        $_SESSION['notice'] = 'Đã cập nhật trạng thái lịch hẹn.';
                        go('staff', ['code' => $code] + $staffListParams);
                    }
                    $_SESSION['notice'] = simulateReminder($code)
                        ? 'Đã gửi tin nhắc vào hộp thư Zalo mô phỏng của khách.'
                        : 'Lịch hẹn này đã có tin nhắn nhắc cho giờ khám hiện tại.';
                    go('messages', ['code' => $code]);
            }
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            http_response_code(503);
            $error = 'Chưa kết nối được dữ liệu lịch hẹn. Hãy kiểm tra MySQL và bước nhập cơ sở dữ liệu.';
        }
    }
}

try {
    if ($page === 'staff' && $staff) {
        $overview = staffOverview();
        $results = staffAppointments($staffFilters, $staffPage);
        $appointments = $results['items'];
        $hasMore = $results['has_more'];
        $appointment = $code !== '' ? findAppointment($code) : null;
        if ($appointment) {
            $events = appointmentEvents($appointment['id']);
            $reminders = remindersFor($appointment);
            $currentReminder = currentReminder($appointment, $reminders);
        }
    }
    if ($page === 'staff-patients' && $staff) {
        $results = staffPatientDirectory($patientSearch, $staffPage);
        $patients = $results['items'];
        $hasMore = $results['has_more'];
    }
    if ($page === 'support' && $historyToken !== '') {
        $conversation = supportConversation($historyToken);
    }
    if ($page === 'staff-support' && $staff) {
        $queue = supportQueue();
        if (ctype_digit($chatId) && strlen($chatId) <= 20) {
            $conversation = staffSupportConversation($chatId);
        }
    }
    if ($conversation) {
        $chatMessages = supportMessages($conversation['id']);
    }
    if (!STAFF_PORTAL && in_array($page, ['history', 'receipt', 'messages'], true) && isset($_SESSION['patient_code'])) {
        $legacy = findAppointment($_SESSION['patient_code']);
        if ($legacy) {
            $historyToken = $historyToken ?: bin2hex(random_bytes(32));
            rememberAppointment($historyToken, $legacy['id']);
            saveHistoryToken($historyToken);
            $_SESSION['last_patient_code'] ??= $legacy['code'];
        }
        unset($_SESSION['patient_code']);
    }
    if ($page === 'history') {
        $history = $historyToken !== '' ? patientAppointmentHistory($historyToken) : [];
    }
    if ($page === 'receipt' || $page === 'messages') {
        $staffReminder = STAFF_PORTAL && $staff;
        $requestedCode = $code ?: ($_SESSION['last_patient_code'] ?? '');
        if (STAFF_PORTAL) {
            $appointment = $staffReminder && $code !== '' ? findAppointment($code) : null;
        } elseif ($requestedCode !== '' && $historyToken !== '') {
            $appointment = patientAppointment($historyToken, $requestedCode);
        }
        if (!$appointment && (!STAFF_PORTAL || $staff)) {
            http_response_code(404);
        }
        if ($appointment) {
            $reminders = remindersFor($appointment);
            $currentReminder = currentReminder($appointment, $reminders);
        }
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    $error = 'Chưa kết nối được dữ liệu lịch hẹn. Hãy kiểm tra MySQL và bước nhập cơ sở dữ liệu.';
}

$specialtyDepartment = $page === 'specialty' ? value($_GET, 'department') : '';
$titles = [
    'home' => 'Trang chủ', 'booking' => 'Đặt lịch khám', 'receipt' => 'Lịch hẹn của bạn',
    'history' => 'Lịch hẹn của tôi', 'staff' => 'Quản lý lịch hẹn', 'messages' => 'Tin nhắn nhắc lịch',
    'support' => 'Chat tư vấn', 'staff-support' => 'Hộp thư tư vấn',
    'staff-patients' => 'Danh sách bệnh nhân',
    'specialty' => DEPARTMENTS[$specialtyDepartment][0] ?? 'Không tìm thấy chuyên khoa',
];
if (!isset($titles[$page]) || ($page === 'specialty' && !isset(DEPARTMENTS[$specialtyDepartment]))) {
    http_response_code(404);
}

if ($supportEmbed) {
    header('X-Frame-Options: SAMEORIGIN');
}
require __DIR__ . '/../app/layout.php';

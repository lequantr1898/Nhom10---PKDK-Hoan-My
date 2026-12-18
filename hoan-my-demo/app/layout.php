<?php
$title = $titles[$page] ?? 'Không tìm thấy trang';
$home = $page === 'home';
$showChatLauncher = !STAFF_PORTAL && $page !== 'support';
?>
<!doctype html>
<html lang="vi"<?= !STAFF_PORTAL && !$supportEmbed ? ' class="patient-site"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> | Hoàn Mỹ</title>
    <link rel="icon" type="image/png" href="assets/hoan-my-mark.png">
    <link rel="stylesheet" href="assets/site.css?v=<?= filemtime(__DIR__ . '/../public/assets/site.css') ?>">
    <script defer src="assets/site.js?v=<?= filemtime(__DIR__ . '/../public/assets/site.js') ?>"></script>
</head>
<body<?= $supportEmbed ? ' class="chat-embed"' : '' ?>>
<?php if ($supportEmbed): ?>
<main class="chat-embed-main">
    <?php if ($error): ?><div class="feedback error" role="alert"><?= escape($error) ?></div><?php endif; ?>
    <?php require __DIR__ . '/support-view.php'; ?>
</main>
<?php else: ?>
<a class="skip-link" href="#main">Đến nội dung chính</a>
<header class="site-header">
    <div class="frame masthead">
        <a class="brand" href="index.php" aria-label="<?= STAFF_PORTAL ? 'Hoàn Mỹ · Khu vực nhân viên' : 'Hoàn Mỹ · Trang chủ' ?>">
            <img class="brand-mark" src="assets/hoan-my-mark.png" width="44" height="44" alt="">
            <span><small><?= STAFF_PORTAL ? 'Khu vực nhân viên' : 'Bệnh viện' ?></small><strong>Hoàn Mỹ</strong></span>
        </a>
        <?php if (!STAFF_PORTAL): ?>
        <button class="menu-toggle" type="button" aria-controls="main-nav" aria-expanded="false">Menu</button>
        <nav id="main-nav" aria-label="Điều hướng chính">
            <a href="index.php" <?= $home ? 'aria-current="page"' : '' ?>>Trang chủ</a>
            <a href="index.php#benh-vien">Về Hoàn Mỹ</a>
            <a href="index.php#chuyen-khoa">Chuyên khoa</a>
            <a href="index.php#thong-tin">Hướng dẫn đi khám</a>
            <a href="index.php?page=history" <?= $page === 'history' ? 'aria-current="page"' : '' ?>>Lịch hẹn của tôi</a>
        </nav>
        <a class="button button-header" href="index.php?page=booking" <?= $page === 'booking' ? 'aria-current="page"' : '' ?>>Đặt lịch khám</a>
        <?php endif; ?>
    </div>
</header>

<main id="main">
<?php if ($home): ?>
    <?php require __DIR__ . '/home.php'; ?>
<?php else: ?>
    <div class="frame inner-page <?= STAFF_PORTAL && $staff ? 'wide' : '' ?> <?= $page === 'booking' ? 'booking-page' : '' ?> <?= $page === 'history' ? 'history-page' : '' ?> <?= $page === 'specialty' ? 'specialty-page' : '' ?>">
        <div class="breadcrumb"><a href="index.php"><?= STAFF_PORTAL ? 'Khu vực nhân viên' : 'Trang chủ' ?></a> <span aria-hidden="true">/</span> <?php if ($page === 'specialty'): ?><a href="index.php#chuyen-khoa">Chuyên khoa</a> <span aria-hidden="true">/</span> <?php endif; ?><?= escape($title) ?></div>
        <?php if ($error): ?><div class="feedback error" role="alert"><?= escape($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="feedback" role="status"><?= escape($notice) ?></div><?php endif; ?>
        <?php if (STAFF_PORTAL && $staff): ?>
            <nav class="staff-nav" aria-label="Quản lý bệnh viện">
                <?php foreach (['staff' => 'Lịch hẹn', 'staff-patients' => 'Bệnh nhân', 'staff-support' => 'Hộp thư tư vấn'] as $section => $label): ?>
                    <a href="index.php?page=<?= $section ?>" <?= $page === $section ? 'aria-current="page"' : '' ?>><?= escape($label) ?><?php if ($section === 'staff-support'): ?><span class="chat-unread-dot" data-chat-unread role="img" aria-label="Có tin nhắn chưa đọc" hidden></span><?php endif; ?></a>
                <?php endforeach; ?>
                <form method="post" action="index.php?page=staff">
                    <?= csrfField() ?><input type="hidden" name="action" value="staff-logout">
                    <button class="button button-outline" type="submit">Đăng xuất</button>
                </form>
            </nav>
        <?php endif; ?>

        <?php if ($page === 'specialty' && isset(DEPARTMENTS[$specialtyDepartment])): ?>
            <?php require __DIR__ . '/specialty.php'; ?>
        <?php elseif ($page === 'booking'): ?>
            <h1>Đặt lịch khám</h1>
            <p class="subtitle">Chọn khung giờ còn trống và gửi yêu cầu để nhân viên xác nhận lịch khám.</p>
            <form class="booking-form" method="post" action="index.php?page=booking" data-availability>
                <?= csrfField() ?><input type="hidden" name="action" value="book">
                <section class="booking-section" aria-labelledby="schedule-title">
                    <header class="booking-section-heading">
                        <h2 id="schedule-title">Lịch khám</h2>
                    </header>
                    <div class="booking-section-content">
                        <div class="form-row">
                            <?php appointmentDepartmentField($booking['department']); ?>
                            <?php appointmentDateField($booking['date']); ?>
                        </div>
                        <div class="booking-availability">
                            <?php appointmentSlotField($booking['slot']); ?>
                        </div>
                    </div>
                </section>
                <section class="booking-section" aria-labelledby="contact-title">
                    <header class="booking-section-heading">
                        <h2 id="contact-title">Thông tin người đặt lịch</h2>
                        <p class="form-note">Vui lòng dùng họ tên và số điện thoại giả lập.</p>
                    </header>
                    <div class="booking-section-content">
                        <div class="form-row">
                            <label>Họ và tên<input required name="patient_name" maxlength="100" placeholder="Nguyễn Minh An" value="<?= escape($booking['patient_name']) ?>"></label>
                            <label>Số điện thoại<input required name="phone" type="tel" inputmode="numeric" maxlength="14" placeholder="0900000001" value="<?= escape($booking['phone']) ?>"></label>
                        </div>
                        <button class="button button-accent" type="submit">Gửi yêu cầu đặt lịch</button>
                    </div>
                </section>
            </form>
        <?php elseif ($page === 'history'): ?>
            <?php require __DIR__ . '/history.php'; ?>
        <?php elseif ($page === 'receipt' && $appointment): ?>
            <h1>Lịch hẹn của bạn</h1>
            <p class="subtitle"><?= escape(appointmentStatusLabel($appointment)) ?></p>
            <div class="panel receipt">
                <dl>
                    <div><dt>Mã lịch hẹn</dt><dd><?= escape($appointment['code']) ?></dd></div>
                    <div><dt>Người đặt</dt><dd><?= escape($appointment['patient_name']) ?></dd></div>
                    <div><dt>Chuyên khoa</dt><dd><?= escape(DEPARTMENTS[$appointment['department']][0]) ?></dd></div>
                    <div><dt>Giờ khám</dt><dd><?= escape(formatSchedule($appointment['scheduled_at'])) ?></dd></div>
                    <?php if ($appointment['status'] === 'rejected' && $appointment['rejection_reason'] !== ''): ?>
                        <div><dt>Lý do từ chối</dt><dd><?= escape($appointment['rejection_reason']) ?></dd></div>
                    <?php endif; ?>
                </dl>
                <div class="receipt-actions">
                    <a class="button button-next" href="index.php?page=messages&amp;code=<?= escape($appointment['code']) ?>">Mở hộp thư Zalo</a>
                    <a class="button button-outline" href="index.php?page=history">Lịch hẹn của tôi</a>
                </div>
                <div class="reminder-receipt" data-reminder-live aria-live="polite">
                    <?php if ($currentReminder && $currentReminder['opened_at'] === null): ?>
                        <p class="reminder-unread">Bạn có tin nhắc lịch mới trong hộp thư Zalo mô phỏng.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif (STAFF_PORTAL && !$staff): ?>
            <h1>Khu vực nhân viên</h1>
            <p class="subtitle">Nhập mã demo để quản lý lịch hẹn và trả lời tư vấn.</p>
            <form class="panel booking-form" method="post" action="index.php?page=staff">
                <?= csrfField() ?><input type="hidden" name="action" value="staff-login">
                <input type="hidden" name="return" value="<?= escape($page) ?>">
                <label>Mã truy cập<input required type="password" name="pin" autocomplete="current-password"></label>
                <button class="button" type="submit">Vào trang quản lý</button>
            </form>
        <?php elseif ($page === 'staff'): ?>
            <?php require __DIR__ . '/staff.php'; ?>
        <?php elseif ($page === 'staff-patients'): ?>
            <?php require __DIR__ . '/staff-patients.php'; ?>
        <?php elseif ($page === 'support' || $page === 'staff-support'): ?>
            <?php require __DIR__ . '/support-view.php'; ?>
        <?php elseif ($page === 'messages' && $appointment): ?>
            <?php require __DIR__ . '/reminder-view.php'; ?>
        <?php elseif (in_array($page, ['receipt', 'messages'], true) && $error === ''): ?>
            <h1><?= escape($title) ?></h1>
            <?php if (STAFF_PORTAL): ?>
                <p class="subtitle">Không tìm thấy lịch hẹn.</p>
                <a class="button button-next" href="index.php?page=staff">Về danh sách lịch hẹn</a>
            <?php else: ?>
                <p class="subtitle">Tra cứu bằng mã lịch hẹn và số điện thoại đã dùng khi đặt.</p>
                <a class="button button-next" href="index.php?page=history#tra-cuu">Tra cứu lịch hẹn</a>
            <?php endif; ?>
        <?php else: ?>
            <h1><?= escape($title) ?></h1>
            <p class="subtitle">Chưa có thông tin để hiển thị.</p>
            <a class="button" href="index.php?page=booking">Đặt lịch khám</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
</main>

<?php if ($showChatLauncher): ?>
    <div class="chat-launcher" data-chat-launcher>
        <button type="button" class="button chat-toggle" aria-expanded="false" aria-controls="chat-popup" hidden>
            <span class="chat-toggle-icon" aria-hidden="true"></span>Chat tư vấn<span class="chat-unread-dot" data-chat-unread role="img" aria-label="Có tin nhắn chưa đọc" hidden></span>
        </button>
        <noscript><a class="button chat-toggle" href="index.php?page=support"><span class="chat-toggle-icon" aria-hidden="true"></span>Chat tư vấn</a></noscript>
        <section id="chat-popup" class="chat-popup" role="dialog" aria-labelledby="chat-popup-title" hidden>
            <header class="chat-popup-header">
                <h2 id="chat-popup-title">Tư vấn Hoàn Mỹ</h2>
                <button type="button" class="chat-popup-close" aria-label="Đóng chat tư vấn">&times;</button>
            </header>
            <iframe title="Cuộc trò chuyện với Hoàn Mỹ" data-src="index.php?page=support&amp;embed=1"></iframe>
        </section>
    </div>
<?php endif; ?>

<?php if (!STAFF_PORTAL): ?>
<footer class="site-footer">
    <div class="frame footer-content">
        <div class="footer-identity">
            <img class="brand-mark" src="assets/hoan-my-mark.png" width="39" height="39" alt="">
            <p><strong>Hoàn Mỹ</strong><span>Bệnh viện giả lập · Đồ án đặt lịch khám</span></p>
        </div>
        <nav class="footer-links" aria-label="Điều hướng cuối trang">
            <a href="index.php#benh-vien">Về Hoàn Mỹ</a>
            <a href="index.php#chuyen-khoa">Chuyên khoa</a>
            <a href="index.php#thong-tin">Hướng dẫn đi khám</a>
            <a href="index.php?page=history">Lịch hẹn của tôi</a>
        </nav>
    </div>
</footer>
<?php endif; ?>
<?php endif; ?>
</body>
</html>

<?php
$reminderCode = escape($appointment['code']);
$appointmentUrl = 'index.php?page=' . ($staffReminder ? 'staff' : 'receipt') . '&code=' . $appointment['code'];
$canSendReminder = $appointment['status'] === 'confirmed' && $appointment['scheduled_at'] > date('Y-m-d H:i:s');
?>
<h1>Hộp thư Zalo mô phỏng</h1>
<p class="subtitle">Lịch hẹn <?= $reminderCode ?></p>

<div class="reminder-inbox" data-reminder-live>
    <section class="panel reminder-device" aria-labelledby="reminder-device-title">
        <header class="reminder-device-header">
            <img class="brand-mark" src="assets/hoan-my-mark.png" width="44" height="44" alt="">
            <div><h2 id="reminder-device-title">Hoàn Mỹ</h2><p>Tài khoản bệnh viện giả lập</p></div>
        </header>
        <div class="reminder-device-body">
            <?php if (!$reminders): ?>
                <p class="reminder-empty">Chưa có tin nhắc lịch.</p>
            <?php endif; ?>
            <?php foreach (array_reverse($reminders) as $reminder): ?>
                <?php $isCurrent = $currentReminder && $currentReminder['id'] === $reminder['id']; ?>
                <article class="reminder-message">
                    <header>
                        <h3><?= $isCurrent ? 'Nhắc lịch khám' : 'Tin cho giờ hẹn cũ' ?></h3>
                        <time datetime="<?= escape(str_replace(' ', 'T', $reminder['simulated_at'])) ?>"><?= escape(formatSchedule($reminder['simulated_at'])) ?></time>
                    </header>
                    <?php if (!$staffReminder && $reminder['opened_at'] === null): ?>
                        <p class="reminder-unread">Tin nhắn mới</p>
                        <form class="reminder-action" method="post" action="index.php?page=messages&amp;code=<?= $reminderCode ?>">
                            <?= csrfField() ?><input type="hidden" name="action" value="open-reminder">
                            <input type="hidden" name="reminder" value="<?= escape((string) $reminder['id']) ?>">
                            <button class="button" type="submit">Mở tin nhắc</button>
                        </form>
                    <?php elseif ($isCurrent): ?>
                        <p>Chào <?= escape($appointment['patient_name']) ?>, bạn có lịch khám tại Hoàn Mỹ.</p>
                        <dl class="reminder-fields">
                            <div><dt>Chuyên khoa</dt><dd><?= escape(DEPARTMENTS[$appointment['department']][0]) ?></dd></div>
                            <div><dt>Giờ khám</dt><dd><?= escape(formatSchedule($appointment['scheduled_at'])) ?></dd></div>
                            <div><dt>Mã lịch hẹn</dt><dd><?= $reminderCode ?></dd></div>
                        </dl>
                        <?php if (!$staffReminder): ?><a class="text-link" href="<?= escape($appointmentUrl) ?>">Xem chi tiết lịch hẹn</a><?php endif; ?>
                    <?php else: ?>
                        <p class="reminder-archive-text"><?= escape($reminder['body']) ?></p>
                    <?php endif; ?>
                    <?php if ($staffReminder): ?>
                        <p class="reminder-seen"><?= $reminder['opened_at'] === null ? 'Đã gửi' : 'Khách đã xem lúc ' . escape(formatSchedule($reminder['opened_at'])) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($staffReminder || !$currentReminder): ?>
        <aside class="panel reminder-delivery" aria-labelledby="reminder-delivery-title">
            <h2 id="reminder-delivery-title">Trạng thái tin nhắc</h2>
            <p class="reminder-status"><?= escape(reminderStatus($appointment, $currentReminder)) ?></p>
            <?php if (!$currentReminder && $canSendReminder): ?>
                <p>Dự kiến gửi <?= escape(formatSchedule(reminderTime($appointment)->format('Y-m-d H:i:s'))) ?>.</p>
                <?php if ($staffReminder): ?>
                    <form class="reminder-action" method="post" action="index.php?page=staff">
                        <?= csrfField() ?><input type="hidden" name="action" value="simulate">
                        <input type="hidden" name="code" value="<?= $reminderCode ?>">
                        <button class="button" type="submit">Tua đến giờ gửi</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </aside>
    <?php endif; ?>
</div>

<a class="text-link" href="<?= escape($appointmentUrl) ?>"><?= $staffReminder ? '← Về trang quản lý' : '← Xem lịch hẹn' ?></a>

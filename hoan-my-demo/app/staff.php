<h1>Quản lý lịch hẹn</h1>
<p class="subtitle">Duyệt lịch khách đã đặt và theo dõi từ lúc tiếp đón đến khi hoàn tất.</p>

<?php if ($overview): ?>
    <div class="staff-overview" aria-label="Tổng quan lịch hẹn và tư vấn">
        <?php foreach (['pending' => 'Chờ xác nhận', 'overdue' => 'Quá giờ chưa xác nhận', 'checked_in' => 'Đã tiếp đón', 'support_waiting' => 'Chờ tư vấn'] as $key => $label): ?>
            <a class="staff-stat <?= $key === 'overdue' && $overview[$key] > 0 ? 'attention' : '' ?>" href="<?= $key === 'support_waiting' ? 'index.php?page=staff-support' : 'index.php?page=staff&amp;status=' . $key ?>">
                <span><?= escape($label) ?></span><strong><?= $overview[$key] ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($appointment): ?>
    <?php
    $scheduled = new DateTimeImmutable($appointment['scheduled_at']);
    $state = $appointment['status'];
    $future = $scheduled > new DateTimeImmutable();
    $postUrl = 'index.php?' . http_build_query(['page' => 'staff', 'code' => $appointment['code']] + $staffListParams);
    ?>
    <section class="panel staff-edit" aria-labelledby="edit-title">
        <div class="staff-edit-main">
            <h2 id="edit-title"><?= escape($appointment['patient_name']) ?> <span class="appointment-code"><?= escape($appointment['code']) ?></span></h2>
            <p><?= escape(DEPARTMENTS[$appointment['department']][0]) ?> · <?= escape(formatSchedule($appointment['scheduled_at'])) ?></p>
            <p><a class="text-link" href="index.php?<?= escape(http_build_query(['page' => 'staff', 'phone' => $appointment['phone'], 'name' => $appointment['patient_name']])) ?>">Lịch của bệnh nhân · <?= escape($appointment['phone']) ?></a></p>
            <?php if (in_array($state, ['pending', 'confirmed'], true)): ?>
                <form class="booking-form" method="post" action="<?= escape($postUrl) ?>" data-availability data-department="<?= escape($appointment['department']) ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="save-appointment">
                    <input type="hidden" name="code" value="<?= escape($appointment['code']) ?>">
                    <?php appointmentDateField($staffDate ?? ($future ? $scheduled->format('Y-m-d') : '')); ?>
                    <?php appointmentSlotField($staffSlot ?? ($future ? $scheduled->format('H:i') : '')); ?>
                    <button class="button" type="submit"><?= $state === 'confirmed' ? 'Lưu giờ khám' : 'Xác nhận lịch' ?></button>
                </form>
            <?php endif; ?>
        </div>
        <div class="staff-reminder">
            <h3>Tiến độ lịch hẹn</h3>
            <p><span class="status <?= escape($state) ?>"><?= escape(appointmentStatusLabel($appointment)) ?></span></p>
            <?php if ($appointment['checked_in_at']): ?><p>Tiếp đón lúc <?= escape(formatSchedule($appointment['checked_in_at'])) ?></p><?php endif; ?>
            <?php if ($appointment['completed_at']): ?><p>Hoàn tất lúc <?= escape(formatSchedule($appointment['completed_at'])) ?></p><?php endif; ?>
            <?php if ($appointment['rejection_reason'] !== ''): ?><p>Lý do: <?= escape($appointment['rejection_reason']) ?></p><?php endif; ?>

            <?php if (in_array($state, ['pending', 'confirmed', 'checked_in'], true)): ?>
                <form class="booking-form" method="post" action="<?= escape($postUrl) ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="change-appointment-status">
                    <input type="hidden" name="code" value="<?= escape($appointment['code']) ?>">
                    <?php if ($state === 'pending'): ?>
                        <label>Lý do từ chối (không bắt buộc)<textarea name="reason" maxlength="300" rows="2"></textarea></label>
                        <button class="button button-outline" name="status" value="rejected">Từ chối lịch</button>
                    <?php elseif ($state === 'confirmed'): ?>
                        <button class="button" name="status" value="checked_in">Ghi nhận đã tiếp đón</button>
                    <?php else: ?>
                        <button class="button" name="status" value="completed">Đánh dấu hoàn tất</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
            <?php if (($state === 'confirmed' && $future) || $reminders): ?>
                <div class="staff-reminder-tools">
                    <h3>Nhắc lịch qua Zalo</h3>
                    <div data-reminder-live>
                        <p><strong><?= escape(reminderStatus($appointment, $currentReminder)) ?></strong>
                            <?php if (!$currentReminder && $state === 'confirmed' && $future): ?>
                                · dự kiến <?= escape(formatSchedule(reminderTime($appointment)->format('Y-m-d H:i:s'))) ?>
                            <?php endif; ?>
                        </p>
                        <a class="text-link" href="index.php?page=messages&amp;code=<?= escape($appointment['code']) ?>">Xem hộp thư mô phỏng</a>
                        <?php if (!$currentReminder && $state === 'confirmed' && $future): ?>
                            <form class="reminder-action" method="post" action="index.php?page=staff">
                                <?= csrfField() ?><input type="hidden" name="action" value="simulate">
                                <input type="hidden" name="code" value="<?= escape($appointment['code']) ?>">
                                <button class="button button-outline" type="submit">Tua đến giờ gửi</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <section class="staff-timeline" aria-labelledby="timeline-title">
            <h3 id="timeline-title">Lịch sử thao tác</h3>
            <?php if (!$events): ?><p>Chưa có thao tác nào được ghi nhận.</p><?php else: ?>
                <ol>
                    <?php foreach ($events as $event): ?>
                        <li><strong><?= escape(APPOINTMENT_EVENT_LABELS[$event['action']]) ?></strong>
                            <span><?= escape(formatSchedule($event['occurred_at'])) ?></span>
                            <?php if ($event['previous_scheduled_at'] !== $event['scheduled_at']): ?>
                                <small><?= escape(formatSchedule($event['previous_scheduled_at'])) ?> → <?= escape(formatSchedule($event['scheduled_at'])) ?></small>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </section>
<?php elseif ($code !== ''): ?>
    <p class="feedback error">Không tìm thấy lịch hẹn.</p>
<?php endif; ?>

<section class="panel list-panel" aria-labelledby="list-title">
    <h2 id="list-title"><?= $staffFilters['name'] !== '' ? 'Lịch của ' . escape($staffFilters['name']) : 'Danh sách lịch khách đã đặt' ?></h2>
    <form class="booking-form staff-filters" method="get" action="index.php">
        <input type="hidden" name="page" value="staff">
        <?php if ($staffFilters['phone'] !== ''): ?>
            <input type="hidden" name="phone" value="<?= escape($staffFilters['phone']) ?>">
            <input type="hidden" name="name" value="<?= escape($staffFilters['name']) ?>">
        <?php endif; ?>
        <label>Tìm lịch hoặc bệnh nhân<input name="q" maxlength="100" placeholder="Tên, số điện thoại, mã lịch" value="<?= escape($staffFilters['q']) ?>"></label>
        <label>Chuyên khoa<select name="department"><option value="">Tất cả chuyên khoa</option>
            <?php foreach (DEPARTMENTS as $key => [$name]): ?>
                <option value="<?= escape($key) ?>" <?= $staffFilters['department'] === $key ? 'selected' : '' ?>><?= escape($name) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Trạng thái<select name="status"><option value="">Tất cả trạng thái</option>
            <?php foreach (APPOINTMENT_STATUSES + ['overdue' => 'Quá giờ, chưa xác nhận'] as $key => $label): ?>
                <option value="<?= escape($key) ?>" <?= $staffFilters['status'] === $key ? 'selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Ngày khám<input type="date" name="date" value="<?= escape($staffFilters['date']) ?>"></label>
        <button class="button button-outline" type="submit">Lọc lịch</button>
    </form>
    <?php if (!$appointments): ?>
        <p>Không có lịch hẹn phù hợp. <a class="text-link" href="index.php?page=staff">Xem tất cả lịch</a></p>
    <?php else: ?>
        <div class="table-scroll" role="region" tabindex="0" aria-label="Bảng lịch hẹn">
            <table>
                <thead><tr><th>Mã lịch</th><th>Bệnh nhân</th><th>Chuyên khoa</th><th>Giờ khám</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    <?php foreach ($appointments as $row): ?>
                        <tr>
                            <td><?= escape($row['code']) ?></td>
                            <td><?= escape($row['patient_name']) ?><small class="staff-phone"><?= escape($row['phone']) ?></small></td>
                            <td><?= escape(DEPARTMENTS[$row['department']][0]) ?></td>
                            <td><?= escape(formatSchedule($row['scheduled_at'])) ?></td>
                            <td><span class="status <?= escape($row['status']) ?>"><?= escape(appointmentStatusLabel($row)) ?></span></td>
                            <td><a class="text-link" href="index.php?<?= escape(http_build_query(['page' => 'staff', 'code' => $row['code']] + $staffListParams)) ?>">Mở lịch</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php $pagingParams = ['page' => 'staff'] + array_filter($staffFilters); require __DIR__ . '/staff-pagination.php'; ?>
</section>

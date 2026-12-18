<h1>Danh sách bệnh nhân</h1>
<p class="subtitle">Tra cứu theo họ tên và số điện thoại đã dùng khi đặt lịch.</p>

<section class="panel list-panel" aria-label="Tra cứu bệnh nhân">
    <form class="booking-form staff-filters patient-filters" method="get" action="index.php">
        <input type="hidden" name="page" value="staff-patients">
        <label>Tìm bệnh nhân<input name="q" maxlength="100" placeholder="Họ tên hoặc số điện thoại" value="<?= escape($patientSearch) ?>"></label>
        <button class="button button-outline" type="submit">Tìm kiếm</button>
    </form>
    <?php if (!$patients): ?>
        <p>Không có bệnh nhân phù hợp. <a class="text-link" href="index.php?page=staff-patients">Xem tất cả</a></p>
    <?php else: ?>
        <div class="table-scroll" role="region" tabindex="0" aria-label="Danh sách bệnh nhân">
            <table>
                <thead><tr><th>Bệnh nhân</th><th>Số lịch đã đặt</th><th>Đã hoàn tất</th><th>Lịch khám mới nhất</th><th>Lịch sử</th></tr></thead>
                <tbody>
                    <?php foreach ($patients as $patient): ?>
                        <tr>
                            <td><?= escape($patient['patient_name']) ?><small class="staff-phone"><?= escape($patient['phone']) ?></small></td>
                            <td><?= (int) $patient['appointment_count'] ?></td>
                            <td><?= (int) $patient['completed_count'] ?></td>
                            <td><?= escape(formatSchedule($patient['latest_scheduled_at'])) ?></td>
                            <td><a class="text-link" href="index.php?<?= escape(http_build_query(['page' => 'staff', 'name' => $patient['patient_name'], 'phone' => $patient['phone']])) ?>">Xem các lịch</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php $pagingParams = ['page' => 'staff-patients', 'q' => $patientSearch]; require __DIR__ . '/staff-pagination.php'; ?>
</section>

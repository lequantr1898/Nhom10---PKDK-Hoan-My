<?php
$upcoming = [];
$past = [];
$rejected = [];
$now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
foreach ($history ?? [] as $entry) {
    if ($entry['status'] === 'rejected') {
        $rejected[] = $entry;
    } elseif ($entry['scheduled_at'] > $now && $entry['status'] !== 'completed') {
        $upcoming[] = $entry;
    } else {
        $past[] = $entry;
    }
}
$groups = [
    'upcoming' => ['Lịch sắp tới', array_reverse($upcoming)],
    'past' => ['Lịch đã qua', $past],
    'rejected' => ['Lịch đã từ chối', $rejected],
];
?>

<h1>Lịch hẹn của tôi</h1>
<p class="subtitle">Xem lịch đã đặt hoặc đã tra cứu trên trình duyệt này.</p>

<div class="history-content">
    <?php if ($history === []): ?>
        <div class="panel history-empty">
            <p>Chưa có lịch hẹn trên trình duyệt này.</p>
            <a class="button button-next button-accent" href="index.php?page=booking">Đặt lịch khám</a>
        </div>
    <?php endif; ?>

    <?php foreach ($groups as $group => [$heading, $entries]): ?>
        <?php if (!$entries) continue; ?>
        <section class="panel history-section" aria-labelledby="history-<?= $group ?>">
            <h2 id="history-<?= $group ?>"><?= escape($heading) ?></h2>
            <ul class="history-list" role="list">
                <?php foreach ($entries as $entry): ?>
                    <li class="history-entry">
                        <div>
                            <h3><?= escape(DEPARTMENTS[$entry['department']][0]) ?></h3>
                            <p><time datetime="<?= escape(str_replace(' ', 'T', $entry['scheduled_at'])) ?>"><?= escape(formatSchedule($entry['scheduled_at'])) ?></time></p>
                            <p class="history-meta"><?= escape($entry['patient_name']) ?> · <span class="history-code"><?= escape($entry['code']) ?></span></p>
                        </div>
                        <div class="history-entry-actions">
                            <span class="status <?= escape($entry['status']) ?>"><?= escape(appointmentStatusLabel($entry)) ?></span>
                            <a class="text-link" href="index.php?page=receipt&amp;code=<?= escape($entry['code']) ?>" aria-label="Xem chi tiết lịch <?= escape($entry['code']) ?>">Xem chi tiết</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>

    <section class="panel history-lookup" id="tra-cuu" aria-labelledby="lookup-title">
        <h2 id="lookup-title">Tra cứu lịch hẹn</h2>
        <p>Nhập mã lịch hẹn và số điện thoại đã dùng khi đặt để thêm lịch vào danh sách trên trình duyệt này.</p>
        <form class="booking-form" method="post" action="index.php?page=history">
            <?= csrfField() ?><input type="hidden" name="action" value="lookup-appointment">
            <div class="form-row">
                <label>Mã lịch hẹn<input required name="code" maxlength="11" autocapitalize="characters" spellcheck="false" placeholder="HM-1234ABCD" value="<?= escape($lookup['code']) ?>"></label>
                <label>Số điện thoại<input required name="phone" type="tel" inputmode="numeric" maxlength="14" placeholder="0900000001" value="<?= escape($lookup['phone']) ?>"></label>
            </div>
            <button class="button button-outline" type="submit">Tra cứu lịch hẹn</button>
        </form>
    </section>
</div>

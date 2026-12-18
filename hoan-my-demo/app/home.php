<?php
$slides = [
    ['Đặt lịch khám tại Hoàn Mỹ', 'Chọn chuyên khoa và giờ khám phù hợp với bạn.', 'Đặt lịch khám', 'index.php?page=booking', 'hero-booking.jpg', 'Bác sĩ tại khu vực tiếp đón'],
    ['Tìm chuyên khoa phù hợp', 'Xem các chuyên khoa có lịch khám và chọn nơi bạn muốn thăm khám.', 'Xem chuyên khoa', '#chuyen-khoa', 'hero-specialties.jpg', 'Đội ngũ y tế trao đổi tại hành lang bệnh viện'],
    ['Chuẩn bị cho buổi khám', 'Xem thông tin cần chuẩn bị và cách theo dõi lịch hẹn trước khi đến.', 'Xem hướng dẫn', '#thong-tin', 'hero-guide.jpg', 'Nhân viên hướng dẫn người đến khám tại quầy tiếp đón'],
];
?>

<section id="hospital-carousel" class="hero" data-carousel aria-roledescription="carousel" aria-label="Thông tin đặt lịch và thăm khám">
    <div class="carousel-inner" aria-live="polite">
        <?php foreach ($slides as $index => [$heading, $description, $label, $target, $image, $alt]): ?>
            <div class="carousel-item" <?= $index === 0 ? '' : 'hidden' ?> role="group" aria-roledescription="slide" aria-label="<?= $index + 1 ?> trên <?= count($slides) ?>">
                <div class="hero-slide">
                    <div class="frame hero-copy">
                        <?php if ($index === 0): ?>
                            <h1><?= escape($heading) ?></h1>
                        <?php else: ?>
                            <h2><?= escape($heading) ?></h2>
                        <?php endif; ?>
                        <p><?= escape($description) ?></p>
                        <a class="button button-next<?= $index === 0 ? ' button-accent' : '' ?>" href="<?= escape($target) ?>"><?= escape($label) ?></a>
                    </div>
                    <div class="hero-photo"><img src="assets/<?= escape($image) ?>" alt="<?= escape($alt) ?>" <?= $index ? 'loading="lazy"' : 'fetchpriority="high"' ?>></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="frame hero-controls" hidden>
        <button class="carousel-arrow" type="button" data-step="-1" aria-label="Slide trước"></button>
        <div class="carousel-indicators" aria-label="Chọn slide">
            <?php foreach ($slides as $index => [$heading]): ?>
                <button type="button" data-slide="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>" <?= $index === 0 ? 'aria-current="true"' : '' ?> aria-label="<?= escape($heading) ?>"></button>
            <?php endforeach; ?>
        </div>
        <button class="carousel-arrow" type="button" data-step="1" aria-label="Slide tiếp theo"></button>
    </div>
</section>

<nav class="frame home-shortcuts" aria-label="Lối tắt cho người đến khám">
    <a href="#dat-lich"><span><strong>Xem giờ trống</strong><small>Chọn khoa và ngày khám</small></span><span class="shortcut-arrow" aria-hidden="true"></span></a>
    <a href="#chuyen-khoa"><span><strong>Chuyên khoa</strong><small>Tìm khoa phù hợp</small></span><span class="shortcut-arrow" aria-hidden="true"></span></a>
    <a href="#thong-tin"><span><strong>Hướng dẫn đi khám</strong><small>Chuẩn bị trước khi đến</small></span><span class="shortcut-arrow" aria-hidden="true"></span></a>
</nav>

<section class="frame hospital-overview" id="benh-vien" aria-labelledby="hospital-title">
    <div class="hospital-overview-body">
        <div class="hospital-intro">
            <h2 id="hospital-title">Về Hoàn Mỹ</h2>
            <img class="hospital-intro-mark" src="assets/hoan-my-mark.png" alt="" width="48" height="48" decoding="async">
            <p>Hoàn Mỹ là <strong>bệnh viện giả lập</strong> trong đồ án quản lý đặt lịch khám. Bạn có thể thử đặt lịch, theo dõi xác nhận và xem lại các lượt đã hoàn tất.</p>
            <ul class="hospital-intro-departments" aria-label="Các chuyên khoa trong bản demo" role="list">
                <?php foreach (DEPARTMENTS as $key => [$name]): ?>
                    <li><a href="index.php?page=specialty&amp;department=<?= escape($key) ?>"><?= escape($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <section class="hospital-flow" aria-labelledby="hospital-flow-title">
            <h3 id="hospital-flow-title">Quy trình đặt lịch</h3>
            <ol class="hospital-flow-list" role="list">
                <li><strong>Chọn khoa và giờ khám</strong><p>Chọn khung giờ còn trống rồi gửi yêu cầu.</p></li>
                <li><strong>Chờ nhân viên xác nhận</strong><p>Xem trạng thái trong <a class="text-link" href="index.php?page=history">Lịch hẹn của tôi</a>.</p></li>
                <li><strong>Đến quầy tiếp đón</strong><p>Cung cấp mã lịch hẹn để nhân viên kiểm tra.</p></li>
            </ol>
        </section>
    </div>
</section>

<section class="frame specialties" id="chuyen-khoa" aria-labelledby="specialties-title">
    <h2 id="specialties-title">Khám theo chuyên khoa</h2>
    <p class="section-intro">Xem các nhu cầu khám thường gặp và thông tin cần chuẩn bị trước khi đặt lịch.</p>
    <div class="specialty-grid">
        <?php foreach (DEPARTMENTS as $key => [$name, $description]): ?>
            <article class="specialty-card" aria-labelledby="specialty-<?= escape($key) ?>">
                <img src="assets/specialty-<?= escape($key) ?>.jpg" alt="" width="800" height="450" loading="lazy" decoding="async">
                <div class="specialty-content">
                    <h3 id="specialty-<?= escape($key) ?>"><?= escape($name) ?></h3>
                    <p><?= escape($description) ?></p>
                    <div class="specialty-actions">
                        <a class="text-link" href="index.php?page=specialty&amp;department=<?= escape($key) ?>" aria-label="Xem chi tiết <?= escape($name) ?>">Xem chi tiết</a>
                        <a class="button button-outline button-next" href="index.php?page=booking&amp;department=<?= escape($key) ?>" aria-label="Đặt lịch <?= escape($name) ?>">Đặt lịch</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<div class="visit-band">
    <section class="frame visit" id="thong-tin" aria-labelledby="visit-title">
        <h2 id="visit-title">Hướng dẫn đi khám</h2>
        <div class="visit-photo"><img src="assets/hero-guide.jpg" alt="Nhân viên hướng dẫn người đến khám tại quầy tiếp đón" width="1360" height="765" loading="lazy" decoding="async"></div>
        <div class="visit-guide">
            <details open>
                <summary>Trước buổi khám</summary>
                <ul class="visit-checklist">
                    <li>Kiểm tra ngày, giờ và chuyên khoa trong <a class="text-link" href="index.php?page=history">Lịch hẹn của tôi</a>.</li>
                    <li>Chuẩn bị mã lịch hẹn, giấy tờ tùy thân, kết quả khám trước đây và danh sách thuốc đang dùng nếu có.</li>
                    <li>Nếu dự định làm xét nghiệm, hỏi cơ sở khám về danh mục và cách chuẩn bị cho buổi lấy mẫu.</li>
                </ul>
            </details>
            <details>
                <summary>Khi đến bệnh viện</summary>
                <p>Đọc mã lịch hẹn và xác nhận thông tin đăng ký tại quầy tiếp đón. Nhân viên sẽ kiểm tra giờ hẹn, hướng dẫn đến chuyên khoa đã đặt và giải đáp các câu hỏi về quy trình tiếp nhận.</p>
            </details>
            <details>
                <summary>Nhắc lịch qua Zalo</summary>
                <p>Lịch đã xác nhận được nhắc trước giờ khám 24 giờ. Mở hộp thư Zalo mô phỏng từ chi tiết lịch để xem tin nhắc và mã lịch hẹn.</p>
            </details>
            <details>
                <summary>Sau buổi khám</summary>
                <p>Mở Lịch hẹn của tôi để xem trạng thái và tìm lại mã lịch. Khi cần hỏi nhân viên về lượt khám hoặc lịch tái khám, bạn có thể cung cấp mã đó trong Chat tư vấn.</p>
            </details>
        </div>
    </section>
</div>

<section class="frame quick-book" id="dat-lich" aria-labelledby="quick-book-title">
    <div>
        <h2 id="quick-book-title">Đặt lịch khám nhanh</h2>
        <p>Chọn chuyên khoa và ngày để xem giờ khám còn trống.</p>
    </div>
    <form class="booking-form quick-book-form" method="get" action="index.php">
        <input type="hidden" name="page" value="booking">
        <?php appointmentDepartmentField(); ?>
        <?php appointmentDateField(); ?>
        <button class="button button-next button-accent" type="submit">Xem giờ trống</button>
    </form>
</section>

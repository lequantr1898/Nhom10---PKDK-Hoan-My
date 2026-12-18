<?php
$details = [
    'noi-tong-quat' => [
        'intro' => 'Nội tổng quát là lựa chọn khi bạn muốn kiểm tra sức khỏe định kỳ hoặc trao đổi về những thay đổi sức khỏe chưa rõ nguyên nhân. Buổi khám cũng là dịp để xem lại kết quả cũ và trao đổi với bác sĩ về kế hoạch theo dõi.',
        'topics' => [
            'Kiểm tra sức khỏe định kỳ' => 'Trao đổi về tiền sử bệnh, những thay đổi gần đây và các hạng mục cần kiểm tra. Bạn có thể hỏi bác sĩ về ý nghĩa của kết quả đã có và những điểm cần theo dõi ở lần khám sau.',
            'Theo dõi vấn đề sức khỏe đã biết' => 'Nếu đang theo dõi huyết áp, đường huyết hoặc mỡ máu, mang theo kết quả gần nhất để bác sĩ có thêm thông tin khi đánh giá diễn tiến.',
            'Khám kèm xét nghiệm máu và nước tiểu' => 'Trong bản demo, bạn có thể chọn Nội tổng quát rồi nhắn qua Chat tư vấn về nhu cầu xét nghiệm. Nhân viên có thể hướng dẫn cách xác nhận danh mục và thông tin cần chuẩn bị trong tình huống mô phỏng.',
        ],
        'preparation' => [
            'Mang kết quả xét nghiệm, đơn thuốc gần đây và danh sách thuốc bạn đang dùng nếu có.',
            'Nếu dự định lấy mẫu, hỏi cơ sở khám xem xét nghiệm nào cần chuẩn bị trước và cần đến lúc nào.',
        ],
    ],
    'nhi-khoa' => [
        'intro' => 'Nhi khoa tiếp nhận các nhu cầu khám sức khỏe cho trẻ em. Phụ huynh có thể đưa trẻ đến kiểm tra định kỳ, trao đổi về ăn uống và tăng trưởng hoặc tái khám theo lịch được hẹn.',
        'topics' => [
            'Khám định kỳ và theo dõi phát triển' => 'Trao đổi về chiều cao, cân nặng và những thay đổi trong sinh hoạt của trẻ. Kết quả đo hoặc ghi chép từ lần khám trước giúp bác sĩ có thêm thông tin để theo dõi theo thời gian.',
            'Trao đổi về những biểu hiện gần đây' => 'Phụ huynh có thể mô tả những thay đổi như ho, khó chịu về tiêu hóa, ăn uống kém hoặc những dấu hiệu dị ứng đã quan sát được. Ghi lại thời điểm bắt đầu và những gì đã thay đổi từ lúc đó.',
            'Tái khám sau đợt điều trị' => 'Mang giấy hẹn và đơn thuốc cũ nếu có. Báo cho bác sĩ biết các biểu hiện còn lại và những thay đổi trong ăn uống, giấc ngủ hoặc sinh hoạt của trẻ.',
        ],
        'preparation' => [
            'Mang sổ khám, sổ tiêm chủng hoặc hồ sơ theo dõi tăng trưởng của trẻ nếu có.',
            'Ghi lại tên các thuốc trẻ đã dùng và những dị ứng đã biết để trao đổi trong buổi khám.',
        ],
    ],
    'tai-mui-hong' => [
        'intro' => 'Tai Mũi Họng tiếp nhận các vấn đề về tai, thính giác, mũi xoang, họng và giọng nói. Bạn có thể đặt lịch cho lần khám đầu hoặc khám lại để trao đổi về những triệu chứng còn kéo dài hay thường xuyên tái diễn.',
        'topics' => [
            'Tai và thính giác' => 'Trao đổi về đau tai, ù tai hoặc nghe kém. Bạn có thể ghi lại triệu chứng xảy ra ở một hay cả hai tai và mang kết quả đo thính lực trước đó nếu có.',
            'Mũi và xoang' => 'Mô tả tình trạng nghẹt mũi, chảy mũi hoặc thay đổi khả năng ngửi. Cho bác sĩ biết triệu chứng xuất hiện vào thời điểm nào và có thường xuyên lặp lại hay không.',
            'Họng và giọng nói' => 'Trao đổi về đau họng, nuốt vướng hoặc khàn tiếng. Nếu tái khám sau điều trị, mang giấy hẹn và các kết quả liên quan để bác sĩ xem lại.',
        ],
        'preparation' => [
            'Ghi lại thời điểm triệu chứng bắt đầu, tần suất xảy ra và các thuốc hoặc bình xịt đã sử dụng.',
            'Mang kết quả nội soi, phim chụp hoặc đo thính lực nếu đã làm ở lần khám trước.',
        ],
    ],
];
$detail = $details[$specialtyDepartment];
?>

<header class="specialty-hero">
    <div class="specialty-hero-copy">
        <h1><?= escape($title) ?></h1>
        <p class="specialty-intro"><?= escape($detail['intro']) ?></p>
        <a class="button button-next button-accent" href="index.php?page=booking&amp;department=<?= escape($specialtyDepartment) ?>">Đặt lịch khám</a>
    </div>
    <img src="assets/specialty-<?= escape($specialtyDepartment) ?>.jpg" alt="" width="800" height="450" decoding="async" fetchpriority="high">
</header>

<div class="specialty-details">
    <section aria-labelledby="specialty-topics-title">
        <h2 id="specialty-topics-title">Nhu cầu khám thường gặp</h2>
        <dl class="specialty-topics">
            <?php foreach ($detail['topics'] as $topic => $description): ?>
                <div><dt><?= escape($topic) ?></dt><dd><?= escape($description) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <aside class="specialty-preparation" aria-labelledby="specialty-preparation-title">
        <h2 id="specialty-preparation-title">Chuẩn bị trước khi khám</h2>
        <ul>
            <?php foreach ($detail['preparation'] as $item): ?>
                <li><?= escape($item) ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="text-link" href="index.php#thong-tin">Xem hướng dẫn đi khám</a>
    </aside>
</div>

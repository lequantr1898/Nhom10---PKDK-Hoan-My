USE hoan_my_demo;
SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET @demo_today = CURRENT_DATE();

CREATE TEMPORARY TABLE hoan_my_demo_samples (
    code CHAR(11) PRIMARY KEY,
    patient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    department VARCHAR(24) NOT NULL,
    scheduled_at DATETIME NOT NULL,
    status ENUM('pending', 'confirmed') NOT NULL,
    include_reminder BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

INSERT INTO hoan_my_demo_samples VALUES
    ('HM-DE000001', 'Nguyễn Minh An',  '0900000001', 'noi-tong-quat', TIMESTAMP(@demo_today + INTERVAL 2 DAY, '09:00:00'), 'confirmed', TRUE),
    ('HM-DE000002', 'Nguyễn Minh An',  '0900000001', 'noi-tong-quat', TIMESTAMP(@demo_today - INTERVAL 9 DAY, '09:30:00'), 'confirmed', TRUE),
    ('HM-DE000003', 'Nguyễn Minh An',  '0900000001', 'nhi-khoa',     TIMESTAMP(@demo_today - INTERVAL 4 DAY, '14:00:00'), 'pending',   FALSE),
    ('HM-DE000004', 'Trần Gia Linh',   '0900000002', 'nhi-khoa',     TIMESTAMP(@demo_today + INTERVAL 1 DAY, '09:00:00'), 'pending',   FALSE),
    ('HM-DE000005', 'Lê Thu Phương',   '0900000003', 'tai-mui-hong', TIMESTAMP(@demo_today + INTERVAL 1 DAY, '10:00:00'), 'confirmed', FALSE),
    ('HM-DE000006', 'Phạm Quang Huy',  '0900000004', 'noi-tong-quat', TIMESTAMP(@demo_today + INTERVAL 3 DAY, '08:30:00'), 'pending',   FALSE),
    ('HM-DE000007', 'Vũ Hoàng Nam',    '0900000005', 'tai-mui-hong', TIMESTAMP(@demo_today + INTERVAL 3 DAY, '14:30:00'), 'confirmed', TRUE),
    ('HM-DE000008', 'Đỗ Minh Châu',    '0900000006', 'nhi-khoa',     TIMESTAMP(@demo_today + INTERVAL 4 DAY, '16:00:00'), 'confirmed', FALSE),
    ('HM-DE000009', 'Bùi Thanh Hà',    '0900000007', 'noi-tong-quat', TIMESTAMP(@demo_today + INTERVAL 4 DAY, '10:30:00'), 'pending',   FALSE),
    ('HM-DE00000A', 'Hồ Gia Bảo',      '0900000008', 'nhi-khoa',     TIMESTAMP(@demo_today - INTERVAL 12 DAY, '08:00:00'), 'confirmed', TRUE),
    ('HM-DE00000B', 'Võ Khánh Vy',     '0900000009', 'tai-mui-hong', TIMESTAMP(@demo_today + INTERVAL 5 DAY, '15:00:00'), 'pending',   FALSE),
    ('HM-DE00000C', 'Đặng Hải Yến',    '0900000010', 'tai-mui-hong', TIMESTAMP(@demo_today + INTERVAL 7 DAY, '13:30:00'), 'confirmed', FALSE);

START TRANSACTION;

INSERT INTO appointments (code, patient_name, phone, department, scheduled_at, status, created_at)
SELECT code, patient_name, phone, department, scheduled_at, status,
       LEAST(NOW(), scheduled_at - INTERVAL 3 DAY)
FROM hoan_my_demo_samples
ORDER BY code
ON DUPLICATE KEY UPDATE id = appointments.id;

INSERT INTO reminders (appointment_id, appointment_revision, body, simulated_at)
SELECT a.id, a.revision, CONCAT(
    'Hoàn Mỹ nhắc lịch khám', CHAR(10, 10),
    'Chào ', a.patient_name, ', bạn có lịch khám ',
    CASE a.department
        WHEN 'noi-tong-quat' THEN 'Nội tổng quát'
        WHEN 'nhi-khoa' THEN 'Nhi khoa'
        WHEN 'tai-mui-hong' THEN 'Tai Mũi Họng'
    END,
    ' lúc ', DATE_FORMAT(a.scheduled_at, '%H:%i ngày %d/%m/%Y'), '.', CHAR(10),
    'Mã lịch hẹn: ', a.code
), a.scheduled_at - INTERVAL 24 HOUR
FROM hoan_my_demo_samples d
JOIN appointments a ON a.code = d.code
    AND a.patient_name = d.patient_name
    AND a.phone = d.phone
    AND a.department = d.department
    AND a.scheduled_at = d.scheduled_at
WHERE d.include_reminder AND a.status = 'confirmed' AND a.revision = 1
ON DUPLICATE KEY UPDATE id = reminders.id;

COMMIT;

DROP TEMPORARY TABLE hoan_my_demo_samples;

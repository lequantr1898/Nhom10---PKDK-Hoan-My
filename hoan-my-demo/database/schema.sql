CREATE DATABASE IF NOT EXISTS hoan_my_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hoan_my_demo;

CREATE TABLE IF NOT EXISTS appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code CHAR(11) NOT NULL UNIQUE,
    patient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    department VARCHAR(24) NOT NULL,
    scheduled_at DATETIME NOT NULL,
    status ENUM('pending', 'confirmed') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_department_slot (department, scheduled_at)
) ENGINE=InnoDB;

-- Upgrade databases created before the staff workflow was added.
SET @appointment_upgrade = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'reserved_at'),
    'SELECT 1',
    'ALTER TABLE appointments
        MODIFY status ENUM(''pending'', ''confirmed'', ''rejected'', ''checked_in'', ''completed'') NOT NULL DEFAULT ''pending'',
        ADD rejection_reason VARCHAR(300) NOT NULL DEFAULT '''',
        ADD checked_in_at DATETIME NULL,
        ADD completed_at DATETIME NULL,
        ADD reserved_at DATETIME GENERATED ALWAYS AS (CASE WHEN status = ''rejected'' THEN NULL ELSE scheduled_at END) STORED,
        DROP INDEX unique_department_slot,
        ADD UNIQUE KEY unique_department_slot (department, reserved_at)'
);
PREPARE upgrade_appointments FROM @appointment_upgrade;
EXECUTE upgrade_appointments;
DEALLOCATE PREPARE upgrade_appointments;

CREATE TABLE IF NOT EXISTS appointment_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NOT NULL,
    action ENUM('confirmed', 'rescheduled', 'rejected', 'checked_in', 'completed') NOT NULL,
    previous_scheduled_at DATETIME NOT NULL,
    scheduled_at DATETIME NOT NULL,
    occurred_at DATETIME NOT NULL,
    KEY appointment_timeline (appointment_id, id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reminders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NOT NULL,
    appointment_revision INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    simulated_at DATETIME NOT NULL,
    opened_at DATETIME NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_reminder_per_revision (appointment_id, appointment_revision),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

SET @reminder_upgrade = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reminders' AND COLUMN_NAME = 'opened_at'),
    'SELECT 1',
    'ALTER TABLE reminders ADD opened_at DATETIME NULL AFTER simulated_at'
);
PREPARE upgrade_reminders FROM @reminder_upgrade;
EXECUTE upgrade_reminders;
DEALLOCATE PREPARE upgrade_reminders;

CREATE TABLE IF NOT EXISTS support_conversations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    browser_hash BINARY(32) NOT NULL UNIQUE,
    state ENUM('bot', 'waiting', 'staff') NOT NULL DEFAULT 'bot',
    updated_at DATETIME NOT NULL,
    KEY support_queue (state, updated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender ENUM('visitor', 'bot', 'staff') NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY support_thread (conversation_id, id),
    FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET @install_support_reads = NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_reads'
);

CREATE TABLE IF NOT EXISTS support_reads (
    conversation_id BIGINT UNSIGNED NOT NULL,
    reader ENUM('visitor', 'staff') NOT NULL,
    last_message_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (conversation_id, reader),
    FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Preserve the prior inbox state when enabling notifications on an existing demo.
INSERT INTO support_reads (conversation_id, reader, last_message_id)
SELECT latest.conversation_id, readers.reader, latest.message_id
FROM (SELECT conversation_id, MAX(id) AS message_id FROM support_messages GROUP BY conversation_id) latest
CROSS JOIN (SELECT 'visitor' AS reader UNION ALL SELECT 'staff') readers
WHERE @install_support_reads
ON DUPLICATE KEY UPDATE last_message_id = support_reads.last_message_id;

CREATE TABLE IF NOT EXISTS appointment_history (
    browser_hash BINARY(32) NOT NULL,
    appointment_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (browser_hash, appointment_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

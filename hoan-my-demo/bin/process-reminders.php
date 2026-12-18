<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/appointments.php';
require __DIR__ . '/../app/reminders.php';

$watch = in_array('--watch', $argv, true);
do {
    try {
        db(true);
        $count = processDueReminders(new DateTimeImmutable());
        if (!$watch || $count > 0) {
            echo "Delivered $count simulated reminder(s).\n";
        }
    } catch (PDOException $exception) {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        if (!$watch) {
            exit(1);
        }
    }
    if ($watch) {
        sleep(5);
    }
} while ($watch);

<?php

declare(strict_types=1);

const SUPPORT_STATES = ['bot' => 'Trợ lý tự động', 'waiting' => 'Đang chờ nhân viên', 'staff' => 'Nhân viên đang tư vấn'];
const SUPPORT_SENDERS = ['visitor' => 'Khách', 'bot' => 'Trợ lý', 'staff' => 'Nhân viên'];
const SUPPORT_PROMPTS = ['Cách đặt lịch khám', 'Xem lại lịch hẹn', 'Chuẩn bị khi đi khám', 'Nhắc lịch qua Zalo'];

function supportConversation(string $token, bool $lock = false): ?array
{
    $statement = db()->prepare('SELECT id, state FROM support_conversations WHERE browser_hash = UNHEX(?)'
        . ($lock ? ' FOR UPDATE' : ''));
    $statement->execute([hash('sha256', $token)]);
    return $statement->fetch() ?: null;
}

function staffSupportConversation(string $id, bool $lock = false): ?array
{
    $statement = db()->prepare("SELECT id, state FROM support_conversations WHERE id = ? AND state <> 'bot'"
        . ($lock ? ' FOR UPDATE' : ''));
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function supportMessages(int|string $id): array
{
    $statement = db()->prepare('SELECT id, sender, body, created_at FROM support_messages WHERE conversation_id = ? ORDER BY id');
    $statement->execute([$id]);
    return $statement->fetchAll();
}

function supportQueue(): array
{
    $unread = supportUnreadCondition('staff');
    return db()->query("SELECT c.id, c.state, c.updated_at, $unread AS unread
        FROM support_conversations c LEFT JOIN support_reads r ON r.conversation_id = c.id AND r.reader = 'staff'
        WHERE c.state <> 'bot' ORDER BY c.state = 'waiting' DESC, c.updated_at DESC, c.id DESC")->fetchAll();
}

function supportUnreadCondition(string $reader): string
{
    $sender = $reader === 'staff' ? "'staff'" : "'visitor'";
    return "EXISTS (SELECT 1 FROM support_messages m WHERE m.conversation_id = c.id
        AND m.id > COALESCE(r.last_message_id, 0) AND m.sender <> $sender)";
}

function supportHasUnread(?string $visitorToken = null): bool
{
    if ($visitorToken === '') {
        return false;
    }
    $reader = $visitorToken === null ? 'staff' : 'visitor';
    $filter = $visitorToken === null ? "c.state <> 'bot'" : 'c.browser_hash = UNHEX(?)';
    $unread = supportUnreadCondition($reader);
    $statement = db()->prepare("SELECT 1 FROM support_conversations c
        LEFT JOIN support_reads r ON r.conversation_id = c.id AND r.reader = ?
        WHERE $filter AND $unread LIMIT 1");
    $statement->execute($visitorToken === null ? [$reader] : [$reader, hash('sha256', $visitorToken)]);
    return (bool) $statement->fetchColumn();
}

function markSupportRead(int|string $conversationId, string $reader, string $messageId): void
{
    $statement = db()->prepare('INSERT INTO support_reads (conversation_id, reader, last_message_id)
        SELECT conversation_id, ?, id FROM support_messages WHERE conversation_id = ? AND id = ?
        ON DUPLICATE KEY UPDATE last_message_id = GREATEST(support_reads.last_message_id, VALUES(last_message_id))');
    $statement->execute([$reader, $conversationId, $messageId]);
}

function appendSupportMessage(int|string $id, string $sender, string $message): void
{
    $statement = db()->prepare('INSERT INTO support_messages (conversation_id, sender, body, created_at) VALUES (?, ?, ?, ?)');
    $statement->execute([$id, $sender, $message, date('Y-m-d H:i:s')]);
}

function updateSupportState(int|string $id, string $state): void
{
    $statement = db()->prepare('UPDATE support_conversations SET state = ?, updated_at = ? WHERE id = ?');
    $statement->execute([$state, date('Y-m-d H:i:s'), $id]);
}

function supportAnswer(string $message): string
{
    $text = mb_strtolower($message, 'UTF-8');
    return match (true) {
        str_contains($text, 'nhắc') || str_contains($text, 'zalo') || str_contains($text, 'sms')
            => 'Lịch đã xác nhận được nhắc trước giờ khám 24 giờ. Vào chi tiết lịch hẹn rồi mở hộp thư Zalo mô phỏng để xem tin.',
        str_contains($text, 'lịch hẹn') || str_contains($text, 'tra cứu') || str_contains($text, 'mã lịch')
            => 'Vào Lịch hẹn của tôi. Nếu dùng trình duyệt khác, hãy tra cứu bằng mã lịch hẹn và số điện thoại đã dùng khi đặt.',
        str_contains($text, 'chuẩn bị') || str_contains($text, 'giấy tờ')
            => 'Bạn có thể chuẩn bị giấy tờ tùy thân, mã lịch hẹn và hồ sơ khám trước đây nếu có. Khi đến, cung cấp mã tại quầy tiếp đón.',
        str_contains($text, 'đặt lịch') || str_contains($text, 'giờ trống')
            => 'Vào Đặt lịch khám, chọn chuyên khoa, ngày và giờ còn trống, rồi gửi yêu cầu để nhân viên xác nhận.',
        default => 'Mình có thể hướng dẫn đặt lịch, tra cứu lịch hẹn hoặc chuẩn bị đi khám. Chọn Gặp nhân viên nếu bạn cần hỏi thêm.',
    };
}

function supportMessageText(string $message): string
{
    if ($message === '' || mb_strlen($message, 'UTF-8') > 600) {
        throw new DomainException('Vui lòng nhập tin nhắn dài từ 1 đến 600 ký tự.');
    }
    return $message;
}

function sendSupportMessage(string $token, string $message, bool $handoff): void
{
    if (!$handoff) {
        $message = supportMessageText($message);
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('INSERT INTO support_conversations (browser_hash, updated_at) VALUES (UNHEX(?), ?)
            ON DUPLICATE KEY UPDATE id = support_conversations.id');
        $statement->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
        $conversation = supportConversation($token, true);
        $id = $conversation['id'];
        $state = $conversation['state'];
        if ($handoff && $state === 'bot') {
            $state = 'waiting';
            appendSupportMessage($id, 'bot', 'Đã chuyển cuộc trò chuyện tới nhân viên. Bạn có thể gửi thêm câu hỏi trong lúc chờ phản hồi.');
        } elseif (!$handoff) {
            appendSupportMessage($id, 'visitor', $message);
            if ($state === 'bot') {
                appendSupportMessage($id, 'bot', supportAnswer($message));
            }
        }
        updateSupportState($id, $state);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function replySupportMessage(string $id, string $message): void
{
    $message = supportMessageText($message);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!staffSupportConversation($id, true)) {
            throw new DomainException('Không tìm thấy yêu cầu tư vấn.');
        }
        appendSupportMessage($id, 'staff', $message);
        updateSupportState($id, 'staff');
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

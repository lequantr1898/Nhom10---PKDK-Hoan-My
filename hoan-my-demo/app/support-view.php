<?php
$staffThread = $page === 'staff-support';
$showBotActions = !$staffThread && ($conversation['state'] ?? 'bot') === 'bot';
?>
<?php if ($staffThread): ?>
    <h1>Hộp thư tư vấn</h1>
    <p class="subtitle">Mở yêu cầu đã chuyển từ trợ lý và trao đổi trực tiếp với khách.</p>
    <div class="support-layout">
        <section class="panel support-queue" aria-labelledby="queue-title">
            <h2 id="queue-title">Yêu cầu tư vấn</h2>
            <div data-chat-refresh="queue">
                <?php if (!$queue): ?><p>Chưa có khách yêu cầu gặp nhân viên.</p><?php endif; ?>
                <?php foreach ($queue as $ticket): ?>
                    <a class="queue-item" href="index.php?page=staff-support&amp;chat=<?= escape((string) $ticket['id']) ?>" <?= $conversation && $conversation['id'] === $ticket['id'] ? 'aria-current="page"' : '' ?>>
                        <strong>Khách #<?= escape((string) $ticket['id']) ?><?php if ($ticket['unread']): ?><span class="chat-unread-dot" role="img" aria-label="Có tin nhắn chưa đọc"></span><?php endif; ?></strong>
                        <span><?= escape(SUPPORT_STATES[$ticket['state']]) ?></span>
                        <small><?= escape(formatSchedule($ticket['updated_at'])) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
<?php elseif (!$supportEmbed): ?>
    <h1>Chat tư vấn</h1>
    <p class="subtitle">Hỏi về đặt lịch, tra cứu lịch hẹn hoặc nhờ nhân viên hỗ trợ.</p>
<?php endif; ?>

<?php if (!$staffThread || $conversation): ?>
    <section class="panel chat-panel" <?= $supportEmbed ? 'aria-label="Cuộc trò chuyện"' : 'aria-labelledby="thread-title"' ?>>
        <div class="chat-heading">
            <?php if (!$supportEmbed): ?><h2 id="thread-title"><?= $staffThread ? 'Khách #' . escape((string) $conversation['id']) : 'Hỗ trợ Hoàn Mỹ' ?></h2><?php endif; ?>
            <span class="chat-state" data-chat-refresh="state"><?= escape(SUPPORT_STATES[$conversation['state'] ?? 'bot']) ?></span>
        </div>
        <div class="chat-log" role="log" aria-label="Tin nhắn tư vấn" tabindex="0" data-chat-refresh="messages" data-chat-last-message="<?= escape((string) ($chatMessages[array_key_last($chatMessages)]['id'] ?? '')) ?>">
            <?php if (!$staffThread): ?>
                <div class="chat-message bot"><strong>Trợ lý</strong><p>Chào bạn! Mình hỗ trợ các câu hỏi về đặt lịch, xem lịch hẹn và chuẩn bị trước khi đến khám.</p></div>
            <?php endif; ?>
            <?php foreach ($chatMessages as $message): ?>
                <div class="chat-message <?= escape($message['sender']) ?>">
                    <strong><?= $message['sender'] === 'visitor' && !$staffThread ? 'Bạn' : escape(SUPPORT_SENDERS[$message['sender']]) ?></strong>
                    <p><?= escape($message['body']) ?></p>
                    <small><?= escape(formatSchedule($message['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="chat-compose" <?= $supportEmbed ? 'data-chat-compose' : '' ?>>
            <?php if ($supportEmbed || $showBotActions): ?>
                <form class="chat-prompts" data-chat-bot-action <?= $showBotActions ? '' : 'hidden' ?> method="post" action="<?= escape($supportUrl) ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="support-send">
                    <?php foreach (SUPPORT_PROMPTS as $prompt): ?>
                        <button class="button button-outline" type="submit" name="message" value="<?= escape($prompt) ?>"><?= escape($prompt) ?></button>
                    <?php endforeach; ?>
                </form>
            <?php endif; ?>
            <?php if ($supportEmbed): ?><p class="feedback error" data-chat-send-error role="alert" hidden></p><?php endif; ?>
            <form class="booking-form chat-form" method="post" action="<?= $staffThread ? 'index.php?page=staff-support' : escape($supportUrl) ?>">
                <?= csrfField() ?><input type="hidden" name="action" value="<?= $staffThread ? 'support-reply' : 'support-send' ?>">
                <?php if ($staffThread): ?><input type="hidden" name="chat" value="<?= escape((string) $conversation['id']) ?>"><?php endif; ?>
                <label><?= $staffThread ? 'Phản hồi cho khách' : 'Tin nhắn' ?><textarea name="message" required maxlength="600" rows="2"><?= escape($chatDraft) ?></textarea></label>
                <button class="button" type="submit"><?= $staffThread ? 'Gửi phản hồi' : 'Gửi tin nhắn' ?></button>
            </form>
            <?php if ($supportEmbed || $showBotActions): ?>
                <form class="chat-handoff" data-chat-bot-action <?= $showBotActions ? '' : 'hidden' ?> method="post" action="<?= escape($supportUrl) ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="support-handoff">
                    <button class="button button-outline" type="submit">Gặp nhân viên</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <div class="panel"><p><?= $chatId !== '' ? 'Không tìm thấy yêu cầu tư vấn.' : 'Chọn một yêu cầu để mở cuộc trò chuyện.' ?></p></div>
<?php endif; ?>
<?php if ($staffThread): ?></div><?php endif; ?>

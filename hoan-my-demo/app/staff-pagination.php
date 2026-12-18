<?php if ($staffPage > 1 || $hasMore): ?>
    <nav class="staff-pagination" aria-label="Phân trang">
        <?php if ($staffPage > 1): ?>
            <a class="text-link" href="index.php?<?= escape(http_build_query($pagingParams + ['p' => $staffPage - 1])) ?>">Trang trước</a>
        <?php endif; ?>
        <span>Trang <?= $staffPage ?></span>
        <?php if ($hasMore): ?>
            <a class="text-link" href="index.php?<?= escape(http_build_query($pagingParams + ['p' => $staffPage + 1])) ?>">Trang sau</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="container" style="margin-top: 40px; height: 85vh; display: flex; flex-direction: column;">
    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <a href="javascript:void(0)" onclick="goBackOrClose()" class="btn btn-outline">&larr; Back</a>
        <script>
        function goBackOrClose() {
            if (window.history.length > 1 && document.referrer) {
                window.history.back();
            } else {
                window.close();
                setTimeout(function() {
                    window.location.href = "<?= APP_URL ?>/dashboard";
                }, 300);
            }
        }
        </script>
        <h2 style="margin: 0; font-size: 1.2rem;">
            <?= htmlspecialchars($title ?? 'Document Preview') ?>
        </h2>
        <?php if (isset($downloadUrl)): ?>
            <a href="<?= $downloadUrl ?>" download class="btn btn-primary">Download Order</a>
        <?php endif; ?>
    </div>

    <div style="flex: 1; background: #e2e8f0; border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1;">
        <?php if ($fileType === 'pdf'): ?>
            <iframe src="<?= $fileUrl ?>" style="width: 100%; height: 100%; border: none;"></iframe>
        <?php elseif (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])): ?>
            <div
                style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; overflow: auto;">
                <img src="<?= $fileUrl ?>" alt="Preview" style="max-width: 100%; max-height: 100%; object-fit: contain;">
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 80px 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; background: #f8fafc;">
                <div style="width: 80px; height: 80px; background: rgba(37, 99, 235, 0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); margin-bottom: 24px;">
                    <i data-feather="file" style="width: 36px; height: 36px;"></i>
                </div>
                <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--accent); margin-bottom: 12px;">Interactive Preview Unavailable</h3>
                <p style="font-size: 1rem; color: var(--text-muted); max-width: 480px; line-height: 1.6; margin-bottom: 30px;">
                    This file type (<strong><?= strtoupper($fileType) ?></strong>) cannot be rendered directly in the browser preview. Please download the document to view and interact with its full contents.
                </p>
                <a href="<?= $fileUrl ?>" class="btn btn-primary" style="padding: 14px 32px; font-size: 1rem; font-weight: 600; text-decoration: none;">
                    <i data-feather="download" style="width: 18px; height: 18px; margin-right: 8px; vertical-align: middle;"></i> Download Document
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>
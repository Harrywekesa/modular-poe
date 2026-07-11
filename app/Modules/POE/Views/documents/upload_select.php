<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="container" style="margin-top: 40px; max-width: 800px;">
    <h1>Professional Documents Upload</h1>
    <p class="text-secondary">Please select one of your allocated units and classes below to upload professional documents.</p>

    <div style="background: white; padding: 25px; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 20px;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; text-align: left;">
                    <th style="padding: 12px 10px;">Class Code</th>
                    <th style="padding: 12px 10px;">Unit</th>
                    <th style="padding: 12px 10px; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($allocations as $a): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px 10px; font-weight: 600; color: #1e293b;"><?= htmlspecialchars($a['class_code']) ?></td>
                    <td style="padding: 12px 10px;">
                        <span style="font-weight: 500; color: #334155;"><?= htmlspecialchars($a['unit_code']) ?></span><br>
                        <span style="font-size: 0.85rem; color: #64748b;"><?= htmlspecialchars($a['unit_title']) ?></span>
                    </td>
                    <td style="padding: 12px 10px; text-align: right;">
                        <a href="<?= APP_URL ?>/documents/upload?class_id=<?= $a['class_id'] ?>&unit_id=<?= $a['unit_id'] ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.85rem;">Select & Upload</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($allocations)): ?>
                    <tr>
                        <td colspan="3" style="padding: 30px; text-align: center; color: #94a3b8;">
                            <i data-feather="info" style="width: 36px; height: 36px; stroke-width: 1.5; margin-bottom: 10px; color: #cbd5e1;"></i>
                            <p style="margin: 0;">You have no allocated units or classes. Please ask an Administrator or HOD to assign you to classes.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>

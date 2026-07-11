<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="row">
    <div class="col-md-8">
        <!-- Backups List -->
        <div class="card mb-4" style="border-top: 4px solid var(--primary); padding: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                <h3 style="margin: 0; font-size: 1.3rem; display: flex; align-items: center; gap: 10px; color: var(--text-primary);">
                    <i data-feather="database" style="color: var(--primary);"></i> Available Archives
                </h3>
                <form action="<?= APP_URL ?>/settings/backup/generate" method="POST" onsubmit="showLoadingState()">
                    <?= csrf_field() ?>
                    <button type="submit" id="generateBtn" class="btn btn-primary" style="display: flex; align-items: center; gap: 8px; font-weight: 600; padding: 10px 18px;">
                        <i data-feather="plus-circle" style="width: 18px;"></i> Generate Backup
                    </button>
                </form>
            </div>

            <!-- Loading Spinner -->
            <div id="loadingState" style="display: none; text-align: center; padding: 30px; background: #f8fafc; border-radius: 8px; margin-bottom: 20px; border: 1px dashed var(--border-color);">
                <div class="spinner-border text-primary" role="status" style="margin-bottom: 12px; width: 2.5rem; height: 2.5rem; border: 3px solid rgba(37,99,235,0.1); border-top-color: var(--primary); border-radius: 50%; display: inline-block; animation: spin 1s linear infinite;"></div>
                <h5 style="margin: 0; font-weight: 600; color: var(--text-primary);">Packaging System Assets...</h5>
                <p style="margin: 5px 0 0 0; font-size: 0.85rem; color: var(--text-muted);">Please wait, dumping database schema, data, and compressing uploads directory.</p>
            </div>

            <?php if (empty($files)): ?>
                <div class="text-center" style="padding: 50px 20px; background: #f8fafc; border-radius: 8px; border: 1px dashed var(--border-color);">
                    <i data-feather="package" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 15px;"></i>
                    <p style="color: var(--text-muted); margin: 0; font-style: italic;">No backups generated yet.<br>Click the "Generate Backup" button above to capture a system baseline.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.95rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--border-color); text-align: left;">
                                <th style="padding: 12px 10px; color: var(--text-secondary); font-weight: 600;">Filename</th>
                                <th style="padding: 12px 10px; color: var(--text-secondary); font-weight: 600;">Archive Size</th>
                                <th style="padding: 12px 10px; color: var(--text-secondary); font-weight: 600;">Created At</th>
                                <th style="padding: 12px 10px; color: var(--text-secondary); font-weight: 600; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $f): ?>
                                <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s;" onmouseover="this.style.background='#fbfcfd'" onmouseout="this.style.background='transparent'">
                                    <td style="padding: 15px 10px; font-family: monospace; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                                        <i data-feather="file" style="color: #64748b; width: 18px; height: 18px; flex-shrink: 0;"></i>
                                        <?= htmlspecialchars($f['name']) ?>
                                    </td>
                                    <td style="padding: 15px 10px; color: var(--text-primary); font-weight: 500;"><?= $f['size'] ?></td>
                                    <td style="padding: 15px 10px; color: var(--text-muted);"><?= $f['created_at'] ?></td>
                                    <td style="padding: 15px 10px; text-align: right;">
                                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                            <a href="<?= APP_URL ?>/settings/backup/download/<?= urlencode($f['name']) ?>" class="btn btn-sm btn-outline-primary" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; font-size: 0.85rem; border: 1px solid var(--primary); color: var(--primary); background: transparent; border-radius: 6px; text-decoration: none; font-weight: 500;" onmouseover="this.style.background='rgba(37,99,235,0.05)'" onmouseout="this.style.background='transparent'">
                                                <i data-feather="download" style="width: 14px; height: 14px;"></i> Download
                                            </a>
                                            <form action="<?= APP_URL ?>/settings/backup/delete/<?= urlencode($f['name']) ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to permanently delete this backup?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; font-size: 0.85rem; border: 1px solid var(--danger); color: var(--danger); background: transparent; border-radius: 6px; font-weight: 500;" onmouseover="this.style.background='rgba(239,68,68,0.05)'" onmouseout="this.style.background='transparent'">
                                                    <i data-feather="trash-2" style="width: 14px; height: 14px;"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-4">
        <!-- System Stats Panel -->
        <div class="card mb-4" style="border-top: 4px solid var(--secondary); padding: 24px; background: white;">
            <h3 style="margin-bottom: 20px; font-size: 1.15rem; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                <i data-feather="hard-drive" style="color: var(--secondary);"></i> Storage Analytics
            </h3>
            
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Database Source</span>
                    <span style="font-weight: 700; color: var(--text-primary); font-family: monospace; font-size: 0.95rem;"><?= htmlspecialchars($db_name) ?></span>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Database Size</span>
                    <span style="font-weight: 700; color: var(--text-primary);"><?= $db_size ?></span>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Portfolios Uploads</span>
                    <span style="font-weight: 700; color: var(--text-primary);"><?= $uploads_size ?></span>
                </div>
            </div>
        </div>

        <!-- Restoration Guide Panel -->
        <div class="card" style="border-top: 4px solid var(--warning); padding: 24px; background: white; border-radius: 8px;">
            <h3 style="margin-bottom: 15px; font-size: 1.15rem; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                <i data-feather="help-circle" style="color: var(--warning);"></i> Recovery Guidelines
            </h3>
            <p style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 15px;">
                To restore your system on a hosting site (Truehost, Plesk, or XAMPP) using one of these archives:
            </p>
            <ol style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.6; padding-left: 20px; margin: 0;">
                <li style="margin-bottom: 8px;">Download the selected backup <code>.zip</code> file to your computer.</li>
                <li style="margin-bottom: 8px;">Extract the archive locally. You will obtain a <code>database_backup.sql</code> script and an <code>uploads</code> folder.</li>
                <li style="margin-bottom: 8px;">Import the <code>database_backup.sql</code> script via phpMyAdmin or the database dashboard of your hosting panel.</li>
                <li style="margin-bottom: 8px;">Upload the contents of the extracted <code>uploads</code> folder directly into the server's <code>public/uploads/</code> directory.</li>
            </ol>
        </div>
    </div>
</div>

<script>
    function showLoadingState() {
        document.getElementById('loadingState').style.display = 'block';
        const generateBtn = document.getElementById('generateBtn');
        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i data-feather="loader" style="width: 18px; animation: spin 1s linear infinite;"></i> Compressing...';
        feather.replace();
    }
</script>

<style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>

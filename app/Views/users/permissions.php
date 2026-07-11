<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="container" style="margin-top: 40px; max-width: 800px;">
    <div style="margin-bottom: 20px;">
        <a href="<?= APP_URL ?>/users" class="btn btn-outline">&larr; Back to Directory</a>
    </div>

    <h1>Manage Trainer Permissions</h1>
    <p class="text-secondary">
        Configure cross-department class visibility permissions for Trainer: <strong><?= htmlspecialchars($trainer['full_name']) ?></strong>
    </p>

    <!-- Trainer Info Card -->
    <div class="card" style="margin-top: 20px; display: flex; align-items: center; justify-content: space-between;">
        <div>
            <h4 style="margin: 0; font-size: 1.1rem;"><?= htmlspecialchars($trainer['full_name']) ?></h4>
            <p style="color: var(--text-muted); font-size: 0.85rem; margin: 4px 0 0 0;">
                Email: <?= htmlspecialchars($trainer['email']) ?> | 
                Home Department: <strong><?= htmlspecialchars($trainerDept['name'] ?? 'Unassigned') ?></strong>
            </p>
        </div>
        <div>
            <span class="badge badge-success">Active Trainer</span>
        </div>
    </div>

    <!-- Grant Permission Form -->
    <div class="card" style="margin-top: 20px;">
        <h3>Grant Department Access</h3>
        <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 15px;">
            Allowing access grants this Trainer permission to view classes and self-allocate units within the selected department.
        </p>

        <?php if (!empty($departments)): ?>
            <form action="<?= APP_URL ?>/users/permissions/grant" method="POST" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="trainer_id" value="<?= $trainer['id'] ?>">

                <div style="flex: 1; min-width: 250px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">Target Department</label>
                    <select name="department_id" required class="form-control">
                        <option value="">Select Department...</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Grant Access</button>
            </form>
        <?php else: ?>
            <div style="padding: 12px; background: #f8fafc; border-radius: 6px; border: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.9rem;">
                No other departments available to grant access to.
            </div>
        <?php endif; ?>
    </div>

    <!-- Granted Permissions List -->
    <div class="card" style="margin-top: 20px; padding: 0; overflow: hidden;">
        <div style="padding: 20px 25px; background: #f8fafc; border-bottom: 1px solid var(--border-color);">
            <h3 style="margin: 0;">Granted Department Permissions</h3>
        </div>
        
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; text-align: left; border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted);">Department</th>
                    <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted);">Granted By</th>
                    <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted);">Granted At</th>
                    <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permissions as $p): ?>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 15px 25px; font-weight: 600; color: var(--text-primary);">
                            <?= htmlspecialchars($p['department_name']) ?>
                        </td>
                        <td style="padding: 15px 25px; color: var(--text-secondary); font-size: 0.9rem;">
                            <?= htmlspecialchars($p['granter_name']) ?>
                        </td>
                        <td style="padding: 15px 25px; color: var(--text-muted); font-size: 0.85rem;">
                            <?= date('M d, Y h:i A', strtotime($p['created_at'])) ?>
                        </td>
                        <td style="padding: 15px 25px; text-align: right;">
                            <form action="<?= APP_URL ?>/users/permissions/revoke" method="POST" style="display: inline-block; margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="permission_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="trainer_id" value="<?= $trainer['id'] ?>">
                                <button type="submit" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem; color: #ef4444; border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.02);" onclick="return confirm('Are you sure you want to revoke this department access permission?')">Revoke</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($permissions)): ?>
                    <tr>
                        <td colspan="4" style="padding: 30px; text-align: center; color: var(--text-muted); font-style: italic;">
                            No additional department permissions granted. This trainer is limited to their home department.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>

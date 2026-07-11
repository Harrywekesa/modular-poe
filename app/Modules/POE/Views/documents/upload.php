<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="container" style="margin-top: 40px;">
    <div style="margin-bottom: 20px;">
        <a href="<?= APP_URL ?>/academic/class/<?= $class['id'] ?>" class="btn btn-outline">&larr; Back to Class</a>
    </div>

    <h1>Professional Documents</h1>
    <p class="text-secondary">
        Class: <strong><?= htmlspecialchars($class['class_code']) ?></strong> | 
        Unit: <strong><?= htmlspecialchars($unit['unit_title']) ?></strong>
    </p>

    <!-- Upload Form -->
    <div style="background: white; padding: 25px; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 20px;">
        <h3>Upload New Document</h3>
        <?php
        $allTypes = ["Course Outline", "Class Attendance", "Marksheet", "Curriculum", "PC Weighting", "Occupational Standards"];
        $uploadedTypes = array_column($docs, 'type');
        $remainingTypes = array_diff($allTypes, $uploadedTypes);
        ?>
        <?php if (!empty($remainingTypes)): ?>
        <form action="<?= APP_URL ?>/documents/store" method="POST" enctype="multipart/form-data" class="form-grid-3" style="margin-top: 15px;">
            <?= csrf_field() ?>
            <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
            <input type="hidden" name="unit_id" value="<?= $unit['id'] ?>">
            
            <div>
                <label style="display: block; margin-bottom: 5px;">Document Type</label>
                <select name="type" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
                    <?php foreach ($remainingTypes as $type): ?>
                        <option value="<?= $type ?>"><?= $type ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 5px;">File (PDF, Docx, Images)</label>
                <input type="file" name="doc_file" required accept=".pdf,.doc,.docx,.jpg,.png" style="width: 100%; padding: 5px; border: 1px solid #cbd5e1; border-radius: 4px;">
            </div>

            <button type="submit" class="btn btn-primary" style="align-self: flex-end;">Upload</button>
        </form>
        <?php else: ?>
            <div style="margin-top: 15px; color: #16a34a; font-weight: 600; padding: 15px; background: #f0fdf4; border-radius: 6px; border: 1px solid #bbf7d0; text-align: center;">
                All required professional documents (Course Outline, Class Attendance, Marksheet, Curriculum, PC Weighting, Occupational Standards) have been uploaded for this unit and class.
            </div>
        <?php endif; ?>
    </div>

    <!-- History -->
    <div style="background: white; padding: 25px; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 20px;">
        <h3>Upload History</h3>
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background: #f8fafc; text-align: left;">
                    <th style="padding: 10px;">Type</th>
                    <th style="padding: 10px;">Date</th>
                    <th style="padding: 10px;">Status</th>
                    <th style="padding: 10px;">Comments</th>
                    <th style="padding: 10px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($docs as $d): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 10px; font-weight: 500;"><?= htmlspecialchars($d['type']) ?></td>
                    <td style="padding: 10px; color: #64748b; font-size: 0.9rem;"><?= $d['created_at'] ?></td>
                    <td style="padding: 10px;">
                        <?php 
                            $color = $d['status'] === 'Approved' ? 'green' : ($d['status'] === 'Rejected' ? 'red' : 'orange');
                        ?>
                        <span style="color: <?= $color ?>; font-weight: 600;"><?= $d['status'] ?></span>
                    </td>
                    <td style="padding: 10px; font-style: italic; color: #475569;"><?= htmlspecialchars($d['comments'] ?? '-') ?></td>
                    <td style="padding: 10px; display: flex; gap: 10px; align-items: center;">
                        <a href="<?= APP_URL ?>/preview/document?file=docs/<?= $d['file_path'] ?>" target="_blank" style="color: #2563eb; font-weight: 500;">View</a>
                        <?php if ($d['status'] !== 'Approved'): ?>
                            <form action="<?= APP_URL ?>/documents/reupload" method="POST" enctype="multipart/form-data" style="display: inline-block; margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="doc_id" value="<?= $d['id'] ?>">
                                <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
                                <input type="hidden" name="unit_id" value="<?= $unit['id'] ?>">
                                <input type="file" name="doc_file" required accept=".pdf,.doc,.docx,.jpg,.png" onchange="this.form.submit()" style="display: none;" id="reupload_<?= $d['id'] ?>">
                                <button type="button" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; font-weight: 500;" onclick="document.getElementById('reupload_<?= $d['id'] ?>').click()">Re-upload</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($docs)): ?>
                    <tr><td colspan="5" style="padding: 20px; text-align: center; color: #94a3b8;">No documents uploaded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>

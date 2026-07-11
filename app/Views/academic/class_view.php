<?php require_once __DIR__ . '/../partials/header.php'; ?>

<div class="container mt-4" style="max-width: 1650px;">
    
    <!-- Breadcrumb -->
    <div style="margin-bottom: 20px;">
        <?php if ($_SESSION['role'] !== 'Trainer'): ?>
            <a href="<?= APP_URL ?>/academic" style="display: inline-flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
                <i data-feather="arrow-left" style="width: 16px;"></i> All Cohorts & Classes
            </a>
        <?php else: ?>
            <a href="<?= APP_URL ?>/dashboard" style="display: inline-flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
                <i data-feather="arrow-left" style="width: 16px;"></i> Back to Dashboard
            </a>
        <?php endif; ?>
    </div>

    <!-- Header Block -->
    <div class="flex-between align-center mb-4" style="flex-wrap: wrap; gap: 15px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                <span class="badge badge-primary">Classroom Sandbox</span>
                <span style="font-size: 0.8rem; color: var(--text-muted);">&bull;</span>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500; font-family: monospace;"><?= htmlspecialchars($class['cohort_name']) ?></span>
            </div>
            <h1 class="page-title" style="margin-bottom: 5px;">Class: <?= htmlspecialchars($class['class_code']) ?></h1>
            <p class="text-muted" style="margin: 0; font-size: 1.05rem;"><?= htmlspecialchars($course['title']) ?> (<?= htmlspecialchars($course['code']) ?>)</p>
        </div>
        <div>
            <a href="<?= APP_URL ?>/review/unit/<?= htmlspecialchars($units[0]['id'] ?? 0) ?>/<?= htmlspecialchars($class['id']) ?>" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px;">
                <i data-feather="shield" style="width: 16px;"></i> Review All Evidence
            </a>
        </div>
    </div>

    <div class="grid-main-side" style="align-items: start; gap: 30px;">

        <!-- Main: Unit Allocations -->
        <div class="card" style="padding: 0; overflow: hidden;">
            <div style="padding: 20px 25px; background: #f8fafc; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin: 0; font-size: 1.2rem; color: var(--text-primary);">Unit Allocations</h3>
                    <p class="text-muted" style="font-size: 0.85rem; margin: 4px 0 0 0;">Assign Trainers and Verifiers to units for this class.</p>
                </div>
            </div>

            <?php if ($_SESSION['role'] === 'Trainer'): ?>
                <div style="margin: 20px 25px; padding: 15px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: var(--radius-md);">
                    <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" onclick="document.getElementById('quick-add-unit').classList.toggle('hidden')">
                        <span style="font-weight: 600; color: #1e40af; font-size: 0.9rem;"><i data-feather="plus-circle" style="width:16px; margin-right:5px; vertical-align:-3px;"></i> Create New Unit & Self Allocate</span>
                        <span style="font-size: 0.8rem; color: #1e40af;">Toggle ▼</span>
                    </div>
                    <div id="quick-add-unit" class="hidden" style="margin-top: 20px;">
                        <form action="<?= APP_URL ?>/institution/unit" method="POST" class="grid-4" style="align-items: end; gap: 10px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="course_id" value="<?= htmlspecialchars($class['course_id']) ?>">
                            <input type="hidden" name="context_class_id" value="<?= htmlspecialchars($class['id']) ?>">

                            <?= component('input', ['name' => 'unit_code', 'label' => 'Code', 'placeholder' => 'Code', 'required' => true]) ?>
                            <?= component('input', ['name' => 'unit_title', 'label' => 'Title', 'placeholder' => 'Title', 'required' => true]) ?>
                            
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label" style="font-size: 0.8rem;">Category</label>
                                <select name="category" class="form-control" required style="font-size: 0.85rem;">
                                    <option value="Core">Core</option>
                                    <option value="Basic">Basic</option>
                                    <option value="Common">Common</option>
                                </select>
                            </div>
                            
                            <?= component('button', ['type' => 'submit', 'label' => 'Create Unit', 'class' => 'w-100']) ?>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= APP_URL ?>/academic/allocate" method="POST" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="class_id" value="<?= htmlspecialchars($class['id']) ?>">

                <div class="table-responsive">
                    <table class="table" style="min-width: 800px; width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color); text-align: left;">
                                <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 35%;">Unit of Competency</th>
                                <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 25%;">Trainer</th>
                                <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 25%;">Verifier (IV)</th>
                                <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 15%; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($units as $u): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 15px 25px;">
                                        <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 4px; font-size: 0.95rem;">
                                            <?= htmlspecialchars($u['unit_title']) ?>
                                        </div>
                                        <span style="font-family: monospace; font-size: 0.75rem; color: var(--text-muted); background: var(--bg-app); padding: 2px 6px; border-radius: 4px; border: 1px solid var(--border-color);">
                                            <?= htmlspecialchars($u['unit_code']) ?>
                                        </span>
                                    </td>

                                    <td style="padding: 15px 25px;">
                                        <select name="allocations[<?= $u['id'] ?>][trainer_id]" class="form-control" style="font-size: 0.85rem; padding: 6px 10px;" <?= (!in_array($_SESSION['role'], ['Admin', 'HOD'])) ? 'disabled' : '' ?>>
                                            <option value="">-- Select Trainer --</option>
                                            <?php foreach ($trainers as $t): ?>
                                                <option value="<?= htmlspecialchars($t['id']) ?>" <?= ($u['trainer_user_id'] ?? '') == $t['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($t['full_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>

                                    <td style="padding: 15px 25px;">
                                        <select name="allocations[<?= $u['id'] ?>][verifier_id]" class="form-control" style="font-size: 0.85rem; padding: 6px 10px;" <?= (!in_array($_SESSION['role'], ['Admin', 'HOD'])) ? 'disabled' : '' ?>>
                                            <option value="">-- Select IV --</option>
                                            <?php foreach ($verifiers as $v): ?>
                                                <option value="<?= htmlspecialchars($v['id']) ?>" <?= ($u['verifier_user_id'] ?? '') == $v['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($v['full_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>

                                    <td style="padding: 15px 25px; text-align: right;">
                                        <div style="display: flex; gap: 4px; justify-content: flex-end;">
                                            <?php if ($_SESSION['role'] === 'Trainer' && ($u['trainer_user_id'] ?? '') == $_SESSION['user_id']): ?>
                                                <a href="<?= APP_URL ?>/documents/upload?class_id=<?= htmlspecialchars($class['id']) ?>&unit_id=<?= htmlspecialchars($u['id']) ?>" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.75rem; display: inline-flex; align-items: center;" title="Upload Professional Docs (PDF)">
                                                    <i data-feather="folder" style="width: 12px; height: 12px;"></i>
                                                </a>
                                                <a href="<?= APP_URL ?>/review/unit/<?= htmlspecialchars($u['id']) ?>/<?= htmlspecialchars($class['id']) ?>" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.75rem; display: inline-flex; align-items: center;" title="Review Portfolios">
                                                    <i data-feather="eye" style="width: 12px; height: 12px;"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if (in_array($_SESSION['role'], ['Admin', 'HOD', 'InternalVerifier'])): ?>
                                                <a href="<?= APP_URL ?>/marks/marksheet/<?= htmlspecialchars($u['id']) ?>/<?= htmlspecialchars($class['id']) ?>" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.75rem; display: inline-flex; align-items: center;" title="View Marksheet">
                                                    <i data-feather="file-text" style="width: 12px; height: 12px;"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (in_array($_SESSION['role'], ['Admin', 'HOD'])): ?>
                    <div style="padding: 20px 25px; background: #f8fafc; border-top: 1px solid var(--border-color); text-align: right;">
                        <button type="submit" class="btn btn-primary" style="padding: 10px 20px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                            <i data-feather="check" style="width: 16px;"></i> Save Allocations
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Sidebar: Students & Actions -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <!-- Transcripts Shortcut -->
            <div class="card">
                <h3 style="margin-bottom: 5px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="printer" style="color: var(--primary);"></i> Transcripts
                </h3>
                <p class="text-muted mb-4" style="font-size: 0.85rem;">View and batch print academic transcripts.</p>
                <?= component('button', ['href' => APP_URL . "/marks/class_transcripts/{$class['id']}", 'label' => 'Transcripts Hub', 'class' => 'w-100']) ?>
            </div>

            <!-- Enrolled Students -->
            <div class="card">
                <h3 style="margin-bottom: 5px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="users" style="color: var(--secondary);"></i> Enrolled Students
                </h3>
                <p class="text-muted mb-4" style="font-size: 0.85rem;">Manage the class registry.</p>

                <?php if (in_array($_SESSION['role'], ['Admin', 'HOD'])): ?>
                    <form action="<?= APP_URL ?>/academic/enroll" method="POST" style="margin-bottom: 20px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="class_id" value="<?= htmlspecialchars($class['id']) ?>">
                        <div class="form-group mb-2">
                            <select name="user_id" class="form-control" required style="font-size: 0.85rem;">
                                <option value="">-- Select Student to Enroll --</option>
                                <?php foreach ($available_students as $s): ?>
                                    <option value="<?= htmlspecialchars($s['id']) ?>">
                                        <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?= component('button', ['type' => 'submit', 'label' => 'Enroll Student', 'class' => 'w-100 btn-sm']) ?>
                    </form>

                    <div style="border-top: 1px dashed var(--border-color); padding-top: 15px; margin-bottom: 20px;">
                        <p style="font-size: 0.8rem; font-weight: 600; margin-bottom: 10px; color: var(--text-primary);">Bulk Enrollment (CSV)</p>
                        <form action="<?= APP_URL ?>/academic/import_enrollment" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="class_id" value="<?= htmlspecialchars($class['id']) ?>">
                            <input type="file" name="csv_file" required style="font-size: 0.8rem; width: 100%; margin-bottom: 12px; padding: 6px; border: 1px solid var(--border-color); border-radius: 4px;">
                            
                            <div style="display: flex; gap: 8px;">
                                <button type="submit" class="btn btn-primary btn-sm" style="flex: 1; padding: 8px;">Upload</button>
                                <a href="<?= APP_URL ?>/academic/template/enrollment" class="btn btn-outline btn-sm" style="flex: 1; padding: 8px; text-align: center;">Template</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div style="margin-bottom: 15px;">
                    <div style="position: relative;">
                        <i data-feather="filter" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--text-muted); width: 12px;"></i>
                        <input type="text" id="studentSearch" onkeyup="searchList('studentSearch', 'enrolledList')" placeholder="Filter students..." class="form-control" style="font-size: 0.8rem; padding-left: 28px; padding-top: 6px; padding-bottom: 6px;">
                    </div>
                </div>

                <ul id="enrolledList" style="list-style: none; padding: 0; margin: 0; max-height: 300px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($enrolled_students as $est): ?>
                        <li style="padding: 10px 12px; background: #fafafa; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.85rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <span style="font-weight: 600; color: var(--text-primary); display: block; margin-bottom: 2px;">
                                    <?= htmlspecialchars($est['full_name']) ?>
                                </span>
                                <span style="font-family: monospace; color: var(--text-muted); font-size: 0.75rem;">
                                    <?= htmlspecialchars($est['identifier']) ?>
                                </span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    <?php if (empty($enrolled_students)): ?>
                        <li style="color: var(--text-muted); padding: 20px 0; text-align: center; font-size: 0.85rem; font-style: italic;">No students enrolled.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    function searchList(inputId, listId) {
        const query = document.getElementById(inputId).value.toLowerCase().trim();
        const listItems = document.querySelectorAll('#' + listId + ' li');
        
        listItems.forEach(item => {
            const text = item.textContent.toLowerCase();
            if (text.includes(query)) {
                item.style.setProperty('display', 'flex', 'important');
            } else {
                item.style.setProperty('display', 'none', 'important');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Initial setup for feather icons
        if (typeof feather !== 'undefined') feather.replace();
    });
</script>

<style>
    .hidden { display: none !important; }
    .grid-main-side {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
    }
    @media (max-width: 1024px) {
        .grid-main-side {
            grid-template-columns: 1fr;
        }
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-label {
        display: block;
        margin-bottom: .5rem;
        font-weight: 500;
        color: var(--text-primary);
    }
</style>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
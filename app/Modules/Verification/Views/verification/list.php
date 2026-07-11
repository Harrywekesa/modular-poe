<?php require_once CORE_VIEWS_PATH . '/partials/header.php'; ?>

<div class="container mt-4" style="max-width: 1100px;">
    <div class="flex-between align-center" style="margin-bottom: 24px;">
        <div>
            <h1 class="page-title" style="margin: 0; font-size: 1.8rem; font-weight: 800; letter-spacing: -0.5px;">IQS Verification</h1>
            <p class="text-muted" style="margin: 4px 0 0 0;">
                Review approved submissions for class <strong style="color: var(--text-primary);"><?= htmlspecialchars($unit['unit_title']) ?></strong>
            </p>
        </div>
        <div>
            <?= component('button', ['href' => APP_URL . '/dashboard', 'label' => '&larr; Return to Dashboard', 'variant' => 'outline']) ?>
        </div>
    </div>
    
    <!-- Bulk Action Toolbar -->
    <div class="bulk-toolbar" id="bulkToolbar" style="display: none; background: white; border: 1px solid var(--border-color); padding: 18px 24px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin-bottom: 20px; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(37,99,235,0.05); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 800;" id="bulkBadge">0</div>
            <div>
                <div style="font-size: 0.9rem; font-weight: 700; color: var(--text-primary);">Selected Candidate Records</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">Perform a bulk QA action on selected items.</div>
            </div>
        </div>
        
        <div style="display: flex; gap: 12px; align-items: center;">
            <input type="text" id="bulkComments" class="form-control" placeholder="Optional bulk review notes..." style="font-size: 0.85rem; width: 260px; height: 38px;">
            <button onclick="executeBulk('Accept')" class="btn btn-success" style="background: var(--success); border-color: var(--success); color: white; display: inline-flex; align-items: center; gap: 6px; font-weight: 700; height: 38px;">
                <i data-feather="check" style="width: 16px;"></i> Verify Selected
            </button>
            <button onclick="executeBulk('Flag')" class="btn btn-outline" style="color: var(--danger); border-color: var(--danger); display: inline-flex; align-items: center; gap: 6px; font-weight: 700; height: 38px; background: transparent;">
                <i data-feather="flag" style="width: 16px;"></i> Reject Selected
            </button>
        </div>
    </div>

    <div class="card p-0" style="border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border-color); background: rgba(248, 250, 252, 1); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                <i data-feather="shield" style="color: var(--primary); width: 20px; height: 20px;"></i>
                Evidence Verification Registry
            </h3>
            <span style="font-size: 0.85rem; color: var(--text-muted);">
                Total: <strong><?= count($samples) ?></strong> item(s) to verify
            </span>
        </div>
        
        <?php if (empty($samples)): ?>
            <div class="text-center text-muted" style="padding: 60px 40px; background: white;">
                <i data-feather="check-circle" style="width: 48px; height: 48px; color: var(--success); margin-bottom: 15px;"></i>
                <h4 style="color: var(--text-primary); margin-bottom: 4px;">Queue Clear</h4>
                <p style="margin: 0; font-size: 0.9rem;">No approved POE submissions are waiting for internal verification.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="margin: 0;">
                    <thead style="background: white; border-bottom: 2px solid var(--border-color);">
                        <tr>
                            <th style="width: 50px; text-align: center; padding: 16px 24px; vertical-align: middle;">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" style="width: 16px; height: 16px; cursor: pointer;">
                            </th>
                            <th style="width: 25%; padding: 16px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px;">Student / Candidate</th>
                            <th style="width: 30%; padding: 16px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px;">Assessment Details</th>
                            <th style="width: 15%; padding: 16px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; text-align: center;">Evidence</th>
                            <th style="width: 30%; padding: 16px 24px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; text-align: right;">QA Evaluation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($samples as $s): 
                            $isVerified = ($s['verification_status'] === 'Verified');
                            $isRejected = ($s['verification_status'] === 'IV_Rejected');
                            
                            $rowBg = $isVerified ? 'rgba(16,185,129,0.02)' : ($isRejected ? 'rgba(239,68,68,0.02)' : 'white');
                            $borderLeftColor = $isVerified ? 'var(--success)' : ($isRejected ? 'var(--danger)' : 'transparent');
                        ?>
                        <tr id="row-<?= $s['id'] ?>" style="background: <?= $rowBg ?>; border-left: 4px solid <?= $borderLeftColor ?>; border-bottom: 1px solid var(--border-color); transition: background 0.2s;">
                            <td style="text-align: center; padding: 16px 24px; vertical-align: middle;">
                                <input type="checkbox" class="row-chk" value="<?= $s['id'] ?>" onchange="updateCheckedState()" style="width: 16px; height: 16px; cursor: pointer;">
                            </td>
                            <td style="padding: 16px; vertical-align: middle;">
                                <strong style="color: var(--text-primary); font-size: 0.95rem; display: block;">
                                    <?= htmlspecialchars($s['student_name']) ?>
                                </strong>
                            </td>
                            <td style="padding: 16px; vertical-align: middle;">
                                <div style="font-size: 0.9rem; font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars($s['slot_title']) ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    Submitted status: <span class="badge" style="background: #f1f5f9; color: var(--text-primary); padding: 2px 6px; font-size: 0.7rem; font-weight: 600;"><?= htmlspecialchars($s['status']) ?></span>
                                </div>
                            </td>
                            <td style="padding: 16px; text-align: center; vertical-align: middle;">
                                 <a href="<?= APP_URL ?>/preview/submission/<?= htmlspecialchars($s['id']) ?>" target="_blank" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 4px; font-weight: 600; font-size: 0.8rem; padding: 6px 12px; background: white;">
                                    <i data-feather="external-link" style="width: 14px; height: 14px;"></i> View File
                                 </a>
                            </td>
                            <td style="padding: 16px 24px; vertical-align: middle; text-align: right;">
                                <div id="action-area-<?= $s['id'] ?>" style="display: inline-flex; align-items: center; gap: 12px; justify-content: flex-end; width: 100%;">
                                    
                                    <div style="display: flex; gap: 8px; align-items: center;">
                                        <input type="text" id="comments-<?= $s['id'] ?>" class="form-control" placeholder="Comments..." style="font-size: 0.8rem; padding: 6px 10px; width: 180px; height: 32px;" value="<?= htmlspecialchars($s['comments'] ?? '') ?>">
                                        <button type="button" onclick="verifySingle(<?= $s['id'] ?>, 'Accept')" class="btn btn-sm" style="background: var(--success); border-color: var(--success); color: white; font-weight: 700; height: 32px; font-size: 0.8rem; padding: 0 12px;">
                                            Accept
                                        </button>
                                        <button type="button" onclick="verifySingle(<?= $s['id'] ?>, 'Flag')" class="btn btn-sm btn-outline" style="color: var(--danger); border-color: var(--danger); font-weight: 700; height: 32px; font-size: 0.8rem; padding: 0 12px; background: transparent;">
                                            Reject
                                        </button>
                                    </div>
                                    
                                    <div id="badge-area-<?= $s['id'] ?>">
                                        <?php if ($isVerified): ?>
                                            <span class="badge" style="background: rgba(16,185,129,0.1); color: var(--success); border: 1px solid rgba(16,185,129,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">Verified</span>
                                        <?php elseif ($isRejected): ?>
                                            <span class="badge" style="background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">IV Rejected</span>
                                        <?php endif; ?>
                                    </div>
                                    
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

<script>
    function toggleSelectAll(source) {
        const checkboxes = document.querySelectorAll('.row-chk');
        checkboxes.forEach(cb => cb.checked = source.checked);
        updateCheckedState();
    }

    function updateCheckedState() {
        const checked = document.querySelectorAll('.row-chk:checked');
        const toolbar = document.getElementById('bulkToolbar');
        const badge = document.getElementById('bulkBadge');
        
        badge.innerText = checked.length;
        if (checked.length > 0) {
            toolbar.style.display = 'flex';
        } else {
            toolbar.style.display = 'none';
        }
    }

    function verifySingle(submissionId, decision) {
        const comments = document.getElementById('comments-' + submissionId).value;
        const row = document.getElementById('row-' + submissionId);
        const badgeArea = document.getElementById('badge-area-' + submissionId);

        fetch('<?= APP_URL ?>/verification/submit_ajax', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `csrf_token=<?= $_SESSION['csrf_token'] ?>&submission_id=${submissionId}&decision=${decision}&comments=${encodeURIComponent(comments)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Visual row transitions
                if (decision === 'Accept') {
                    row.style.background = 'rgba(16,185,129,0.02)';
                    row.style.borderLeftColor = 'var(--success)';
                    badgeArea.innerHTML = '<span class="badge" style="background: rgba(16,185,129,0.1); color: var(--success); border: 1px solid rgba(16,185,129,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">Verified</span>';
                } else {
                    row.style.background = 'rgba(239,68,68,0.02)';
                    row.style.borderLeftColor = 'var(--danger)';
                    badgeArea.innerHTML = '<span class="badge" style="background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">IV Rejected</span>';
                }
            } else {
                alert('Verification submit failed: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error submitting QA verification.');
        });
    }

    function executeBulk(decision) {
        const checked = document.querySelectorAll('.row-chk:checked');
        const comments = document.getElementById('bulkComments').value || (decision === 'Accept' ? 'Bulk Verified' : 'Bulk Rejected');
        
        const ids = Array.from(checked).map(cb => cb.value);
        if (ids.length === 0) return;

        const bodyParams = ids.map(id => `submission_ids[]=${id}`).join('&') + 
                           `&decision=${decision}&comments=${encodeURIComponent(comments)}&csrf_token=<?= $_SESSION['csrf_token'] ?>`;

        fetch('<?= APP_URL ?>/verification/bulk_ajax', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: bodyParams
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Apply update visual rows locally
                ids.forEach(id => {
                    const row = document.getElementById('row-' + id);
                    const commentsInput = document.getElementById('comments-' + id);
                    const badgeArea = document.getElementById('badge-area-' + id);
                    
                    commentsInput.value = comments;
                    
                    if (decision === 'Accept') {
                        row.style.background = 'rgba(16,185,129,0.02)';
                        row.style.borderLeftColor = 'var(--success)';
                        badgeArea.innerHTML = '<span class="badge" style="background: rgba(16,185,129,0.1); color: var(--success); border: 1px solid rgba(16,185,129,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">Verified</span>';
                    } else {
                        row.style.background = 'rgba(239,68,68,0.02)';
                        row.style.borderLeftColor = 'var(--danger)';
                        badgeArea.innerHTML = '<span class="badge" style="background: rgba(239,68,68,0.1); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); padding: 5px 10px; font-weight: 700; font-size: 0.75rem;">IV Rejected</span>';
                    }
                    
                    // Uncheck box
                    document.querySelector(`.row-chk[value="${id}"]`).checked = false;
                });
                
                document.getElementById('selectAll').checked = false;
                updateCheckedState();
            } else {
                alert('Bulk operation failed: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error running bulk verification.');
        });
    }
</script>

<?php require_once CORE_VIEWS_PATH . '/partials/footer.php'; ?>

<?php require_once __DIR__ . '/../partials/header.php'; ?>

<div class="container mt-4" style="max-width: 1650px;">
    
    <!-- Breadcrumb / Back Navigation -->
    <div style="margin-bottom: 20px;">
        <a href="<?= APP_URL ?>/dashboard" style="display: inline-flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
            <i data-feather="arrow-left" style="width: 16px;"></i> Back to Dashboard
        </a>
    </div>

    <!-- Layout Header -->
    <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 15px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                <span class="badge badge-primary">Institutional Core</span>
                <span style="font-size: 0.8rem; color: var(--text-muted);">&bull;</span>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500; font-family: monospace;">Access Management</span>
            </div>
            <h1 class="page-title" style="margin-bottom: 5px;">User Directory</h1>
            <p class="text-muted" style="margin: 0; font-size: 1.05rem;">Provision roles and manage institutional access privileges.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <?php if ($_SESSION['role'] === 'Admin'): ?>
                <button onclick="openUserModal()" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                    <i data-feather="user-plus" style="width: 16px;"></i> Add User
                </button>
                <button onclick="openImportModal()" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px;">
                    <i data-feather="upload" style="width: 16px;"></i> Import CSV Defaults
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Directory Search & Tabs Roster Card -->
    <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 24px;">
        
        <!-- Search and Filters bar -->
        <div style="padding: 20px 25px; background: #f8fafc; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
            <!-- Tabs Navigation -->
            <div class="tab-container" style="display: flex; gap: 5px; margin: 0;">
                <?php if ($_SESSION['role'] === 'HOD'): ?>
                    <button onclick="filterUserRoleTab('Trainer')" id="tab-btn-Trainer" class="tab-btn active">Trainers</button>
                    <button onclick="filterUserRoleTab('Student')" id="tab-btn-Student" class="tab-btn">Students</button>
                    <button onclick="filterUserRoleTab('All')" id="tab-btn-All" class="tab-btn">All Department Staff</button>
                <?php else: ?>
                    <button onclick="filterUserRoleTab('All')" id="tab-btn-All" class="tab-btn active">All Users</button>
                    <button onclick="filterUserRoleTab('Admin')" id="tab-btn-Admin" class="tab-btn">Administrators</button>
                    <button onclick="filterUserRoleTab('HOD')" id="tab-btn-HOD" class="tab-btn">HODs</button>
                    <button onclick="filterUserRoleTab('Trainer')" id="tab-btn-Trainer" class="tab-btn">Trainers</button>
                    <button onclick="filterUserRoleTab('InternalVerifier')" id="tab-btn-InternalVerifier" class="tab-btn">Internal Verifiers</button>
                    <button onclick="filterUserRoleTab('Student')" id="tab-btn-Student" class="tab-btn">Students</button>
                <?php endif; ?>
            </div>
            
            <!-- Quick Search Input -->
            <div style="position: relative; max-width: 350px; flex: 1; min-width: 200px;">
                <i data-feather="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); width: 14px;"></i>
                <input type="text" id="userDirectorySearch" onkeyup="filterUserListSearch()" class="form-control" placeholder="Search name, ID, email..." style="padding-left: 32px; border-radius: var(--radius-sm); font-size: 0.85rem; padding-top: 6px; padding-bottom: 6px;">
            </div>
        </div>

        <!-- Table Grid List -->
        <div class="table-responsive">
            <table class="table" style="width: 100%; border-collapse: collapse; min-width: 1000px;" id="userRosterTable">
                <thead>
                    <tr style="background: #fafbfe; text-align: left; border-bottom: 1px solid var(--border-color);">
                        <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 35%;">Name / Identifier</th>
                        <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 20%;">Security Role</th>
                        <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 25%;">Affiliation (Dept/Class)</th>
                        <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 10%;">Status</th>
                        <th style="padding: 12px 25px; font-size: 0.85rem; color: var(--text-muted); width: 10%; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody id="userRosterTableBody">
                    <!-- Populated dynamically via AJAX -->
                </tbody>
            </table>
        </div>
        
        <div id="noUsersFoundMessage" class="hidden text-center text-muted" style="padding: 40px 20px;">
            <i data-feather="users" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 10px;"></i>
            <p style="font-style: italic; margin: 0;">No matching users found in the roster.</p>
        </div>

        <!-- Pagination Footer Controls -->
        <div id="rosterPagination" style="padding: 15px 25px; border-top: 1px solid var(--border-color); background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <div style="font-size: 0.85rem; color: var(--text-muted);" id="paginationInfo">
                Showing 0 to 0 of 0 entries
            </div>
            <div style="display: flex; gap: 5px;" id="paginationButtons">
                <!-- Pagination buttons are dynamically generated -->
            </div>
        </div>
    </div>
</div>

<!-- Modal Dialog: Provision User Account -->
<?php if ($_SESSION['role'] === 'Admin'): ?>
    <div id="addUserModal" class="modal-overlay hidden">
        <div class="modal-card">
            <div class="modal-header">
                <h3 style="margin: 0; font-size: 1.2rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="user-plus" style="color: var(--primary);"></i> Provision User Account
                </h3>
                <button onclick="closeUserModal()" class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <form action="<?= APP_URL ?>/users/store" method="POST">
                    <?= csrf_field() ?>
                    
                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Full Legal Name</label>
                        <input type="text" name="full_name" class="form-control" placeholder="Johnathan Doe" required style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Email Address (Login ID)</label>
                        <input type="email" name="email" class="form-control" placeholder="staff@institution.edu" required style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Institutional Identifier</label>
                        <input type="text" name="identifier" class="form-control" placeholder="PF No / Reg No (e.g. ST/001/24)" required style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Secure Password" required style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Security Clearance Role <span style="color:var(--danger)">*</span></label>
                        <select name="role_id" required onchange="toggleFormDept(this)" class="form-control" style="font-size: 0.85rem;">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Department field, toggled by role select -->
                    <div id="deptField" class="form-group mb-3" style="display: none;">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Branch / Department (Optional)</label>
                        <select name="department_id" class="form-control" style="font-size: 0.85rem;">
                            <option value="">Select Department...</option>
                            <?php
                            $deptModel = new \App\Models\InstitutionModel();
                            $depts = $deptModel->getAllDepartments();
                            foreach ($depts as $d):
                            ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Class field for Students, toggled by role select -->
                    <div id="classField" class="form-group mb-4" style="display: none;">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Initial Class Enrollment (Optional)</label>
                        <select name="class_id" class="form-control" style="font-size: 0.85rem;">
                            <option value="">Select Class...</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_code']) ?> - <?= htmlspecialchars($c['course_title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="text-align: right; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" onclick="closeUserModal()" class="btn btn-outline">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Dialog: Bulk Import Users (CSV) -->
<?php if ($_SESSION['role'] === 'Admin'): ?>
    <div id="importCsvModal" class="modal-overlay hidden">
        <div class="modal-card" style="max-width: 480px;">
            <div class="modal-header">
                <h3 style="margin: 0; font-size: 1.2rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="upload" style="color: var(--primary);"></i> Bulk Import Users
                </h3>
                <button onclick="closeImportModal()" class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-4" style="font-size: 0.85rem; line-height: 1.5;">
                    Upload a CSV file containing user details. Columns should include:<br>
                    <strong>Full Name, Email, Role, Identifier, Phone, Department, Class Code</strong>.
                </p>
                <div style="margin-bottom: 20px;">
                    <a href="<?= APP_URL ?>/users/template" download class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.8rem;">
                        <i data-feather="download" style="width: 14px;"></i> Download CSV Template
                    </a>
                </div>
                <form action="<?= APP_URL ?>/users/import" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="form-group mb-4">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Select CSV File</label>
                        <input type="file" name="csv_file" accept=".csv" required class="form-control" style="font-size: 0.85rem; padding: 8px 10px;">
                    </div>
                    <div style="text-align: right; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" onclick="closeImportModal()" class="btn btn-outline">Cancel</button>
                        <button type="submit" class="btn btn-primary">Preview & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Suspend Modal Form (Triggers POST to users/suspend) -->
<div id="suspendModal" class="modal-overlay hidden">
    <div class="modal-card" style="max-width: 450px;">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem; color: var(--danger);"><i data-feather="alert-triangle" style="width: 18px; margin-right: 5px; vertical-align: -2px;"></i> Suspend Account</h3>
            <button onclick="closeSuspendModal()" class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <p class="text-muted mb-4" style="font-size: 0.9rem;">Please enter a reason for suspending this user's institutional login access privileges.</p>
            <form action="<?= APP_URL ?>/users/suspend" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="suspend_user_id">
                
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Reason for Suspension</label>
                    <textarea name="reason" class="form-control" placeholder="e.g. Administrative leave / Fees pending / Terminated contract" required rows="3" style="font-size: 0.85rem;"></textarea>
                </div>

                <div style="text-align: right; display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeSuspendModal()" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Suspension</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let currentPage = 1;
    let activeRoleTab = 'All';
    <?php if ($_SESSION['role'] === 'HOD'): ?>
        activeRoleTab = 'Trainer';
    <?php endif; ?>

    let searchTimeout = null;

    function filterUserRoleTab(roleName) {
        activeRoleTab = roleName;
        currentPage = 1;
        
        const buttons = document.querySelectorAll('.tab-container .tab-btn');
        buttons.forEach(btn => {
            if (btn.id === 'tab-btn-' + roleName) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        fetchUserRoster();
    }

    function filterUserListSearch() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentPage = 1;
            fetchUserRoster();
        }, 300);
    }

    function goToPage(page) {
        currentPage = page;
        fetchUserRoster();
    }

    function fetchUserRoster() {
        const query = document.getElementById('userDirectorySearch').value.trim();
        const tbody = document.getElementById('userRosterTableBody');
        const noUsersMsg = document.getElementById('noUsersFoundMessage');
        const pagInfo = document.getElementById('paginationInfo');
        const pagButtons = document.getElementById('paginationButtons');

        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center" style="padding: 40px; color: var(--text-muted);">
                    <div style="display: inline-block; width: 24px; height: 24px; border: 3px solid #e2e8f0; border-top-color: var(--primary); border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 8px;"></div>
                    <div style="font-size: 0.85rem;">Retrieving catalog records...</div>
                </td>
            </tr>
        `;

        const url = `<?= APP_URL ?>/users/search?search=${encodeURIComponent(query)}&role=${activeRoleTab}&page=${currentPage}`;
        
        fetch(url)
            .then(res => res.json())
            .then(data => {
                const users = data.users;
                const totalPages = data.total_pages;
                const totalRecords = data.total_records;
                const pageLimit = 25;
                
                tbody.innerHTML = '';
                
                if (users.length === 0) {
                    noUsersMsg.classList.remove('hidden');
                    pagInfo.textContent = 'Showing 0 to 0 of 0 entries';
                    pagButtons.innerHTML = '';
                    return;
                }
                
                noUsersMsg.classList.add('hidden');
                
                users.forEach(u => {
                    const tr = document.createElement('tr');
                    tr.style.borderBottom = '1px solid var(--border-color)';
                    tr.style.background = 'white';
                    
                    const firstChar = (u.full_name || 'U').substring(0, 1).toUpperCase();
                    const statusColor = u.is_active == 1 ? 'var(--success)' : 'var(--danger)';
                    const statusText = u.is_active == 1 ? 'Active' : 'Suspended';
                    const badgeClass = u.is_active == 1 ? 'badge-success' : 'badge-danger';
                    
                    let roleBadgeClass = 'badge-secondary';
                    if (u.role_name === 'Admin') roleBadgeClass = 'badge-primary';
                    else if (u.role_name === 'Trainer') roleBadgeClass = 'badge-info';

                    let affiliation = htmlEscape(u.dept_name || 'Institutional Staff');
                    if (u.role_name === 'Student' && u.class_code) {
                        affiliation = `<span class="badge badge-secondary" style="font-size: 0.75rem;"><i data-feather="home" style="width: 10px; margin-right: 4px; vertical-align:-1px;"></i> ${htmlEscape(u.class_code)}</span>`;
                    } else if (u.role_name === 'Trainer' && u.class_code) {
                        affiliation = `<span class="badge badge-secondary" style="font-size: 0.75rem;"><i data-feather="home" style="width: 10px; margin-right: 4px; vertical-align:-1px;"></i> Class: ${htmlEscape(u.class_code)}</span>`;
                    }
                    
                    let actionHtml = '';
                    if (data.logged_in_role === 'HOD') {
                        if (u.role_name === 'Trainer') {
                            actionHtml = `<a href="<?= APP_URL ?>/users/permissions/${u.id}" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;"><i data-feather="lock" style="width: 12px; margin-right: 3px; vertical-align:-1px;"></i> Permissions</a>`;
                        } else {
                            actionHtml = `<a href="<?= APP_URL ?>/users/edit/${u.id}" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;"><i data-feather="edit-2" style="width: 12px; margin-right: 3px; vertical-align:-1px;"></i> Update</a>`;
                        }
                    } else {
                        let extraActions = '';
                        if (u.id != data.logged_in_user_id) {
                            if (u.is_active == 1) {
                                extraActions += `<button onclick="openSuspendModal(${u.id})" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; color: var(--warning); border-color: rgba(245,158,11,0.2); background: rgba(245,158,11,0.02); display: inline-flex; align-items: center;" title="Suspend Access"><i data-feather="pause" style="width: 12px; height: 12px;"></i></button>`;
                            } else {
                                extraActions += `<a href="<?= APP_URL ?>/users/activate/${u.id}" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; color: var(--success); border-color: rgba(16,185,129,0.2); background: rgba(16,185,129,0.02); display: inline-flex; align-items: center;" title="Restore Access"><i data-feather="play" style="width: 12px; height: 12px;"></i></a>`;
                            }
                            extraActions += `<a href="<?= APP_URL ?>/users/delete/${u.id}" onclick="return confirm('CRITICAL WARNING: Are you sure you want to hard delete this user? Their records, evidence portfolios, and historical assessments will become orphaned! Suspension is heavily advised instead. Proceed with Delete?');" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; color: var(--danger); border-color: rgba(239,68,68,0.2); display: inline-flex; align-items: center;" title="Hard Delete Data"><i data-feather="trash-2" style="width: 12px; height: 12px;"></i></a>`;
                        }
                        actionHtml = `
                            <div style="display: flex; gap: 4px; justify-content: flex-end;">
                                <a href="<?= APP_URL ?>/users/edit/${u.id}" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; display: inline-flex; align-items: center;" title="Edit details"><i data-feather="edit-2" style="width: 12px; height: 12px;"></i></a>
                                ${extraActions}
                            </div>
                        `;
                    }

                    tr.innerHTML = `
                        <td style="padding: 15px 25px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="position: relative;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #fafafa; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--primary); font-size: 1rem; box-shadow: var(--shadow-sm);">
                                        ${firstChar}
                                    </div>
                                    <div style="position: absolute; bottom: 0px; right: 0px; width: 12px; height: 12px; border-radius: 50%; background: ${statusColor}; border: 2px solid white;"></div>
                                </div>
                                <div>
                                    <h4 style="margin: 0; font-size: 0.95rem; color: var(--text-primary); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                                        ${htmlEscape(u.full_name)}
                                        ${u.is_active == 0 ? '<span class="badge" style="background: #fef2f2; color: var(--danger); font-size: 0.65rem; border: 1px solid #fecaca; padding: 1px 5px;">Suspended</span>' : ''}
                                    </h4>
                                    <small class="text-muted" style="font-family: monospace; font-size: 0.75rem;">${htmlEscape(u.email)}</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 15px 25px;">
                            <span class="badge ${roleBadgeClass}" style="font-size: 0.75rem;"><i data-feather="shield" style="width: 10px; margin-right:4px; vertical-align:-1px;"></i> ${htmlEscape(u.role_name)}</span>
                        </td>
                        <td style="padding: 15px 25px;">
                            ${affiliation}
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; font-family: monospace; font-weight: 600;">${htmlEscape(u.identifier || 'NO-REG')}</div>
                        </td>
                        <td style="padding: 15px 25px;">
                            <span class="badge ${badgeClass}" style="font-size: 0.75rem;">${statusText}</span>
                        </td>
                        <td style="padding: 15px 25px; text-align: right;">
                            ${actionHtml}
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                // Update pagination info
                const startEnt = (currentPage - 1) * pageLimit + 1;
                const endEnt = Math.min(currentPage * pageLimit, totalRecords);
                pagInfo.textContent = `Showing ${startEnt} to ${endEnt} of ${totalRecords} entries`;

                // Update pagination buttons
                let buttonsHtml = '';
                if (currentPage > 1) {
                    buttonsHtml += `<button onclick="goToPage(${currentPage - 1})" class="btn btn-outline btn-sm" style="padding: 4px 10px;"><i data-feather="chevron-left" style="width: 12px; height: 12px; vertical-align:-2px;"></i> Previous</button>`;
                }
                
                const startPage = Math.max(1, currentPage - 2);
                const endPage = Math.min(totalPages, currentPage + 2);
                for (let p = startPage; p <= endPage; p++) {
                    const activeStyle = p === currentPage ? 'style="background: var(--primary); color: white; border-color: var(--primary); font-weight: bold;"' : '';
                    buttonsHtml += `<button onclick="goToPage(${p})" class="btn btn-outline btn-sm" ${activeStyle} style="padding: 4px 10px;">${p}</button>`;
                }

                if (currentPage < totalPages) {
                    buttonsHtml += `<button onclick="goToPage(${currentPage + 1})" class="btn btn-outline btn-sm" style="padding: 4px 10px;">Next <i data-feather="chevron-right" style="width: 12px; height: 12px; vertical-align:-2px;"></i></button>`;
                }
                pagButtons.innerHTML = buttonsHtml;

                if (typeof feather !== 'undefined') feather.replace();
            })
            .catch(err => {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding: 30px; color: var(--danger);">
                            Error loading directory records. Please refresh and try again.
                        </td>
                    </tr>
                `;
            });
    }

    function htmlEscape(str) {
        if (!str) return '';
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Modal Control
    function openUserModal() {
        const modal = document.getElementById('addUserModal');
        if (modal) modal.classList.remove('hidden');
    }
    
    function closeUserModal() {
        const modal = document.getElementById('addUserModal');
        if (modal) modal.classList.add('hidden');
    }

    function openImportModal() {
        const modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.remove('hidden');
    }
    
    function closeImportModal() {
        const modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.add('hidden');
    }

    function openSuspendModal(userId) {
        document.getElementById('suspend_user_id').value = userId;
        document.getElementById('suspendModal').classList.remove('hidden');
    }

    function closeSuspendModal() {
        document.getElementById('suspendModal').classList.add('hidden');
    }

    function toggleFormDept(selectElement) {
        const roleText = selectElement.options[selectElement.selectedIndex].text;
        const deptField = document.getElementById('deptField');
        const classField = document.getElementById('classField');
        
        if (roleText === 'Trainer' || roleText === 'HOD' || roleText === 'InternalVerifier') {
            deptField.style.display = 'block';
            classField.style.display = 'none';
        } else if (roleText === 'Student') {
            deptField.style.display = 'none';
            classField.style.display = 'block';
        } else {
            deptField.style.display = 'none';
            classField.style.display = 'none';
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        // Initial Fetch
        fetchUserRoster();
    });
</script>

<style>
    .hidden { display: none !important; }
    
    .tab-btn {
        background: none;
        border: none;
        padding: 8px 12px;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        border-radius: var(--radius-sm);
        transition: all 0.2s ease;
    }
    .tab-btn:hover {
        color: var(--primary);
        background: rgba(37,99,235,0.04);
    }
    .tab-btn.active {
        color: var(--primary);
        background: rgba(37,99,235,0.08);
    }

    /* Modal Styling */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        animation: fadeIn 0.2s ease-out;
    }
    .modal-card {
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        width: 100%;
        max-width: 550px;
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        border: 1px solid var(--border-color);
        animation: slideUp 0.3s ease-out;
    }
    .modal-header {
        padding: 18px 24px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
    }
    .modal-body {
        padding: 24px;
    }
    .close-btn {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--text-muted);
        line-height: 1;
    }
    .close-btn:hover {
        color: var(--accent);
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

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
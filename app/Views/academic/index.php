<?php 
$cohorts = is_array($cohorts ?? []) ? $cohorts : [];
$classes = is_array($classes ?? []) ? $classes : [];
require_once __DIR__ . '/../partials/header.php'; 
?>

<div class="container mt-4" style="max-width: 1650px;">
    
    <!-- Breadcrumb -->
    <div style="margin-bottom: 20px;">
        <a href="<?= APP_URL ?>/dashboard" style="display: inline-flex; align-items: center; gap: 6px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
            <i data-feather="arrow-left" style="width: 16px;"></i> Back to Dashboard
        </a>
    </div>

    <!-- Header Block -->
    <div style="margin-bottom: 30px;">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
            <span class="badge badge-primary">Institutional Core</span>
            <span style="font-size: 0.8rem; color: var(--text-muted);">&bull;</span>
            <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500; font-family: monospace;">Registrar Settings</span>
        </div>
        <h1 class="page-title" style="margin-bottom: 5px;">Cohort & Class Registry</h1>
        <p class="text-muted" style="margin: 0; font-size: 1.05rem;">Manage academic intakes, intakes-nested classes, unit allocations, and rosters.</p>
    </div>

    <div class="grid-main-side" style="align-items: start; gap: 30px;">
        <!-- Left Pane: Tabs and Lists -->
        <div>
            <!-- Tab buttons -->
            <div class="tab-container" style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 1px;">
                <button onclick="switchAcademicTab('classes-tab', 'cohorts-tab')" id="btn-classes-tab" class="tab-btn active">
                    <i data-feather="grid" style="width: 16px; height: 16px;"></i> Active Class Registry
                </button>
                <button onclick="switchAcademicTab('cohorts-tab', 'classes-tab')" id="btn-cohorts-tab" class="tab-btn">
                    <i data-feather="calendar" style="width: 16px; height: 16px;"></i> Intake Baselines
                </button>
            </div>

            <!-- Active Classes Tab View -->
            <div id="classes-tab" class="tab-content card" style="padding: 0; overflow: hidden;">
                <div style="padding: 20px; background: #f8fafc; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <h3 style="margin: 0; font-size: 1.15rem; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                        <i data-feather="home" style="color: var(--primary);"></i> Active Course Programs
                    </h3>
                    <div style="position: relative; max-width: 300px; flex: 1; min-width: 200px;">
                        <i data-feather="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); width: 14px;"></i>
                        <input type="text" id="classSearch" onkeyup="filterClassesList()" class="form-control" placeholder="Search class code or course..." style="padding-left: 32px; border-radius: var(--radius-sm); font-size: 0.85rem; padding-top: 6px; padding-bottom: 6px;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column;" id="classesListContainer">
                    <!-- Populated dynamically via AJAX -->
                </div>
                
                <div id="noClassesFoundMessage" class="hidden text-center" style="padding: 40px 20px;">
                    <i data-feather="monitor" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 15px;"></i>
                    <p style="color: var(--text-muted); margin: 0; font-style: italic;">No active course programs found matching the search criteria.</p>
                </div>

                <!-- Classes Pagination Footer -->
                <div id="classesPagination" style="padding: 15px 20px; border-top: 1px solid var(--border-color); background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 0.85rem; color: var(--text-muted);" id="classesPaginationInfo">
                        Showing 0 to 0 of 0 entries
                    </div>
                    <div style="display: flex; gap: 5px;" id="classesPaginationButtons">
                        <!-- Buttons dynamically generated -->
                    </div>
                </div>
            </div>

            <!-- Cohort Baselines Tab View -->
            <div id="cohorts-tab" class="tab-content card hidden" style="padding: 0; overflow: hidden;">
                <div style="padding: 20px; background: #f8fafc; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <h3 style="margin: 0; font-size: 1.15rem; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                        <i data-feather="calendar" style="color: var(--secondary);"></i> Intake / Cohort baselines
                    </h3>
                    <div style="position: relative; max-width: 300px; flex: 1; min-width: 200px;">
                        <i data-feather="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); width: 14px;"></i>
                        <input type="text" id="cohortSearch" onkeyup="filterCohortsList()" class="form-control" placeholder="Search intake name..." style="padding-left: 32px; border-radius: var(--radius-sm); font-size: 0.85rem; padding-top: 6px; padding-bottom: 6px;">
                    </div>
                </div>

                <?php if (empty($cohorts)): ?>
                    <div class="text-center" style="padding: 40px 20px;">
                        <i data-feather="inbox" style="width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 15px;"></i>
                        <p style="color: var(--text-muted); margin: 0; font-style: italic;">No cohorts configured yet.<br>Create a new baseline intake to begin processing enrollments.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column;" id="cohortsListContainer">
                        <?php foreach ($cohorts as $i => $c): ?>
                            <div class="cohort-list-row" data-search="<?= strtolower(htmlspecialchars($c['name'])) ?>" style="padding: 15px 20px; border-bottom: <?= $i === count($cohorts) - 1 ? 'none' : '1px solid var(--border-color)' ?>; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; transition: background 0.2s; background: white;" onmouseover="this.style.background='#fbfcfd'" onmouseout="this.style.background='white'">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(37,99,235,0.05); border: 1px solid rgba(37,99,235,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                                        <i data-feather="calendar" style="width: 18px;"></i>
                                    </div>
                                    <div>
                                        <span style="font-weight: 700; font-size: 1.05rem; display: block; color: var(--text-primary); margin-bottom: 4px;">
                                            <?= htmlspecialchars($c['name']) ?>
                                        </span>
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <span class="badge" style="background: var(--bg-app); border: 1px solid var(--border-color); font-size: 0.75rem;"><i data-feather="clock" style="width: 10px; margin-right: 4px; vertical-align: -1px;"></i> <?= htmlspecialchars($c['start_date']) ?> to <?= htmlspecialchars($c['end_date'] ?? 'Ongoing') ?></span>
                                            <?php if ($c['is_active'] == 1): ?>
                                                <span class="badge badge-success" style="font-size: 0.75rem; background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary" style="font-size: 0.75rem; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">Closed</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <?= component('button', [
                                        'href' => APP_URL . "/academic/cohort/{$c['id']}", 
                                        'label' => 'Manage Classes',
                                        'class' => 'btn-outline',
                                        'style' => 'font-size: 0.85rem;'
                                    ]) ?>

                                    <?php if ($_SESSION['role'] === 'Admin' && $c['is_active'] == 1): ?>
                                        <form action="<?= APP_URL ?>/academic/cohort/close/<?= $c['id'] ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to close this cohort? This will deactivate class baselines.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-danger" style="font-size: 0.85rem; padding: 6px 12px; border-radius: 6px; display: flex; align-items: center; gap: 4px;">
                                                <i data-feather="lock" style="width: 14px; height: 14px;"></i> Close Cohort
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Pane: Add Cohort / Provision Class Forms -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            
            <!-- Provision Class Form (Only active if active cohort exists) -->
            <?php if (!empty($activeCohort)): ?>
                <div class="card" style="border-top: 4px solid var(--primary); padding: 24px;">
                    <h3 style="margin-bottom: 5px; font-size: 1.25rem; display: flex; align-items: center; gap: 8px;">
                        <i data-feather="plus-circle" style="color: var(--primary);"></i> Provision Class
                    </h3>
                    <p class="text-muted mb-4" style="font-size: 0.85rem;">Target Intake: <strong style="color: var(--text-primary);"><?= htmlspecialchars($activeCohort['name']) ?></strong></p>

                    <form action="<?= APP_URL ?>/academic/class" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="cohort_id" value="<?= htmlspecialchars($activeCohort['id']) ?>">
                        <input type="hidden" name="redirect_to" value="/academic">
                        
                        <div class="form-group mb-3">
                            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Core Program Track <span style="color:var(--danger)">*</span></label>
                            <select name="course_id" class="form-control" required style="font-weight: 600; font-size: 0.85rem;">
                                <option value="">Select Parent Course...</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['title']) ?> (<?= htmlspecialchars($c['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Unique Class Code / Roster Hash <span style="color:var(--danger)">*</span></label>
                            <select id="class_code_select" class="form-control" style="font-weight: 600; font-size: 0.85rem;" required disabled>
                                <option value="">Select Course first...</option>
                            </select>
                            
                            <input type="text" id="class_code_custom" class="form-control" placeholder="Type new class code..." style="display:none; font-family: monospace; font-weight: 700; margin-top: 10px; font-size: 0.85rem;">
                            <input type="hidden" name="class_code" id="class_code_hidden">
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100" style="padding: 10px; font-weight: 600;">
                            <i data-feather="save" style="width: 16px; margin-right: 5px; vertical-align: -1px;"></i> Commit Class
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="card p-4 text-center" style="background: rgba(245,158,11,0.05); border: 1px dashed rgba(245,158,11,0.3); border-radius: var(--radius-lg);">
                    <i data-feather="alert-circle" style="width: 32px; height: 32px; color: var(--warning); margin: 0 auto 10px auto;"></i>
                    <h4 style="color: #b45309; font-size: 0.95rem; margin-bottom: 4px;">Class Provision Locked</h4>
                    <p class="text-muted" style="font-size: 0.8rem; margin: 0;">An active Intake Baseline is required before classes can be provisioned.</p>
                </div>
            <?php endif; ?>

            <!-- Initialize Cohort Form (Only Admin, when no active cohort is set) -->
            <?php if ($_SESSION['role'] === 'Admin'): ?>
                <?php if (empty($activeCohort)): ?>
                    <div class="card" style="border-top: 4px solid var(--warning); padding: 24px;">
                        <h3 style="margin-bottom: 10px; font-size: 1.25rem; display: flex; align-items: center; gap: 8px;">
                            <i data-feather="plus-circle" style="color: var(--warning);"></i> Initialize Cohort
                        </h3>
                        <p class="text-muted mb-4" style="font-size: 0.85rem;">Establish a new active intake timeline.</p>

                        <form action="<?= APP_URL ?>/academic/cohort" method="POST">
                            <?= csrf_field() ?>
                            
                            <div class="form-group mb-3">
                                <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Cohort Label</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Jan 2024 Intake" required style="font-size: 0.85rem;">
                            </div>
                            
                            <div class="grid-2 mb-4" style="gap: 15px;">
                                <div class="form-group m-0">
                                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Start Date</label>
                                    <input type="date" name="start_date" class="form-control" required style="font-size: 0.85rem;">
                                </div>
                                <div class="form-group m-0">
                                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; justify-content: space-between;">End Date <span style="color:var(--text-muted); font-size: 0.7rem; font-weight: normal;">Optional</span></label>
                                    <input type="date" name="end_date" class="form-control" style="font-size: 0.85rem;">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100" style="padding: 10px; font-weight: 600; color: white;">
                                <i data-feather="check" style="width: 16px; margin-right: 5px; vertical-align: -1px;"></i> Create Cohort
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function switchAcademicTab(activeId, inactiveId) {
        document.getElementById(activeId).classList.remove('hidden');
        document.getElementById(inactiveId).classList.add('hidden');
        
        document.getElementById('btn-' + activeId).classList.add('active');
        document.getElementById('btn-' + inactiveId).classList.remove('active');
    }

    let currentClassPage = 1;
    let classSearchTimeout = null;

    function filterClassesList() {
        clearTimeout(classSearchTimeout);
        classSearchTimeout = setTimeout(() => {
            currentClassPage = 1;
            fetchClassesRoster();
        }, 300);
    }

    function filterCohortsList() {
        const query = document.getElementById('cohortSearch').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.cohort-list-row');
        
        rows.forEach(row => {
            const searchText = row.getAttribute('data-search');
            if (searchText.includes(query)) {
                row.style.display = 'flex';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function goToClassPage(page) {
        currentClassPage = page;
        fetchClassesRoster();
    }

    function fetchClassesRoster() {
        const query = document.getElementById('classSearch').value.trim();
        const container = document.getElementById('classesListContainer');
        const noClassesMsg = document.getElementById('noClassesFoundMessage');
        const pagInfo = document.getElementById('classesPaginationInfo');
        const pagButtons = document.getElementById('classesPaginationButtons');

        container.innerHTML = `
            <div class="text-center" style="padding: 40px; color: var(--text-muted);">
                <div style="display: inline-block; width: 24px; height: 24px; border: 3px solid #e2e8f0; border-top-color: var(--primary); border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 8px;"></div>
                <div style="font-size: 0.85rem;">Retrieving course programs...</div>
            </div>
        `;

        const url = `<?= APP_URL ?>/academic/classes/search?search=${encodeURIComponent(query)}&page=${currentClassPage}`;
        
        fetch(url)
            .then(res => res.json())
            .then(data => {
                const classes = data.classes;
                const totalPages = data.total_pages;
                const totalRecords = data.total_records;
                const pageLimit = 20;

                container.innerHTML = '';
                
                if (classes.length === 0) {
                    noClassesMsg.classList.remove('hidden');
                    pagInfo.textContent = 'Showing 0 to 0 of 0 entries';
                    pagButtons.innerHTML = '';
                    return;
                }
                
                noClassesMsg.classList.add('hidden');
                
                classes.forEach((cl, index) => {
                    const isLast = index === classes.length - 1;
                    const rowDiv = document.createElement('div');
                    rowDiv.className = 'class-list-row';
                    rowDiv.style.padding = '15px 20px';
                    rowDiv.style.borderBottom = isLast ? 'none' : '1px solid var(--border-color)';
                    rowDiv.style.display = 'flex';
                    rowDiv.style.justifyContent = 'space-between';
                    rowDiv.style.alignItems = 'center';
                    rowDiv.style.flexWrap = 'wrap';
                    rowDiv.style.gap = '15px';
                    rowDiv.style.transition = 'background 0.2s';
                    rowDiv.style.background = 'white';
                    
                    rowDiv.onmouseover = function() { this.style.background = '#fbfcfd'; };
                    rowDiv.onmouseout = function() { this.style.background = 'white'; };
                    
                    rowDiv.innerHTML = `
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 42px; height: 42px; border-radius: 8px; background: rgba(37,99,235,0.05); border: 1px solid rgba(37,99,235,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                                <i data-feather="home" style="width: 20px; height: 20px;"></i>
                            </div>
                            <div>
                                <span style="font-weight: 700; font-size: 1.1rem; display: block; color: var(--text-primary); margin-bottom: 4px;">
                                    ${htmlEscape(cl.class_code)}
                                </span>
                                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                    <span class="badge" style="background: var(--bg-app); border: 1px solid var(--border-color); font-size: 0.75rem;"><i data-feather="book-open" style="width: 10px; margin-right: 4px; vertical-align: -1px;"></i> ${htmlEscape(cl.course_title)}</span>
                                    <span style="color: var(--text-muted); font-size: 0.8rem;">&bull;</span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500;">${htmlEscape(cl.cohort_name)}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 15px; align-items: center;">
                            <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 4px;">
                                <span class="badge" style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 0.75rem;"><i data-feather="users" style="width: 10px; margin-right: 4px; vertical-align: -1px;"></i> ${cl.enrolled_count} Students</span>
                                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">${cl.total_units} Units of Competency</span>
                            </div>
                            <a href="<?= APP_URL ?>/academic/class/${cl.id}" class="btn btn-outline" style="font-size: 0.85rem;">Manage</a>
                        </div>
                    `;
                    
                    container.appendChild(rowDiv);
                });

                // Update pagination info
                const startEnt = (currentClassPage - 1) * pageLimit + 1;
                const endEnt = Math.min(currentClassPage * pageLimit, totalRecords);
                pagInfo.textContent = `Showing ${startEnt} to ${endEnt} of ${totalRecords} entries`;

                // Update pagination buttons
                let buttonsHtml = '';
                if (currentClassPage > 1) {
                    buttonsHtml += `<button onclick="goToClassPage(${currentClassPage - 1})" class="btn btn-outline btn-sm" style="padding: 4px 10px;"><i data-feather="chevron-left" style="width: 12px; height: 12px; vertical-align:-2px;"></i> Previous</button>`;
                }
                
                const startPage = Math.max(1, currentClassPage - 2);
                const endPage = Math.min(totalPages, currentClassPage + 2);
                for (let p = startPage; p <= endPage; p++) {
                    const activeStyle = p === currentClassPage ? 'style="background: var(--primary); color: white; border-color: var(--primary); font-weight: bold;"' : '';
                    buttonsHtml += `<button onclick="goToClassPage(${p})" class="btn btn-outline btn-sm" ${activeStyle} style="padding: 4px 10px;">${p}</button>`;
                }

                if (currentClassPage < totalPages) {
                    buttonsHtml += `<button onclick="goToClassPage(${currentClassPage + 1})" class="btn btn-outline btn-sm" style="padding: 4px 10px;">Next <i data-feather="chevron-right" style="width: 12px; height: 12px; vertical-align:-2px;"></i></button>`;
                }
                pagButtons.innerHTML = buttonsHtml;

                if (typeof feather !== 'undefined') feather.replace();
            })
            .catch(err => {
                container.innerHTML = `
                    <div class="text-center text-muted" style="padding: 30px; color: var(--danger);">
                        Error loading active course programs.
                    </div>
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

    document.addEventListener("DOMContentLoaded", () => {
        const classMap = <?= json_encode($classMap ?? []) ?>;
        const courses = <?= json_encode($courses ?? []) ?>;
        
        // Initial Fetch
        fetchClassesRoster();
        
        const courseSelect = document.querySelector('select[name="course_id"]');
        const classSelect = document.getElementById('class_code_select');
        const classCustomInput = document.getElementById('class_code_custom');
        const classHiddenInput = document.getElementById('class_code_hidden');
        
        if (courseSelect && classSelect && classCustomInput && classHiddenInput) {
            function updateHiddenValue() {
                if (classSelect.value === '__NEW__') {
                    classHiddenInput.value = classCustomInput.value.trim();
                } else {
                    classHiddenInput.value = classSelect.value;
                }
            }

            courseSelect.addEventListener('change', function() {
                const courseId = this.value;
                classSelect.innerHTML = ''; // Clear previous options
                
                if (!courseId) {
                    classSelect.disabled = true;
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = 'Select Course first...';
                    classSelect.appendChild(opt);
                    classSelect.value = '';
                    classCustomInput.style.display = 'none';
                    classCustomInput.required = false;
                    updateHiddenValue();
                    return;
                }

                classSelect.disabled = false;
                
                // Add default placeholder
                const optPlaceholder = document.createElement('option');
                optPlaceholder.value = '';
                optPlaceholder.textContent = 'Select Class Code...';
                classSelect.appendChild(optPlaceholder);

                // Populate existing class codes for this course
                if (classMap[courseId]) {
                    classMap[courseId].forEach(code => {
                        const opt = document.createElement('option');
                        opt.value = code;
                        opt.textContent = code;
                        classSelect.appendChild(opt);
                    });
                }

                // Add Option to create new
                const optNew = document.createElement('option');
                optNew.value = '__NEW__';
                optNew.textContent = '+ Create New Class Code...';
                classSelect.appendChild(optNew);
                
                classSelect.value = '';
                classCustomInput.style.display = 'none';
                classCustomInput.required = false;
                updateHiddenValue();
            });

            classSelect.addEventListener('change', function() {
                if (this.value === '__NEW__') {
                    classCustomInput.style.display = 'block';
                    classCustomInput.required = true;
                    classCustomInput.value = '';
                    classCustomInput.focus();
                } else {
                    classCustomInput.style.display = 'none';
                    classCustomInput.required = false;
                    classCustomInput.value = '';
                }
                updateHiddenValue();
            });

            classCustomInput.addEventListener('input', updateHiddenValue);
        }

        // Run feather icons replacement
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
    
    .tab-btn {
        background: none;
        border: none;
        padding: 12px 16px;
        font-size: 0.95rem;
        font-weight: 500;
        color: var(--text-muted);
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 2px solid transparent;
        transition: all 0.2s ease;
    }
    .tab-btn:hover {
        color: var(--primary);
    }
    .tab-btn.active {
        color: var(--primary);
        font-weight: 600;
        border-bottom: 2px solid var(--primary);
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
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
                <span class="badge badge-primary">Curricular Engine</span>
                <span style="font-size: 0.8rem; color: var(--text-muted);">&bull;</span>
                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500; font-family: monospace;">Setup Registry</span>
            </div>
            <h1 class="page-title" style="margin-bottom: 5px;">Institution Setup</h1>
            <p class="text-muted" style="margin: 0; font-size: 1.05rem;">Manage departments, qualifications, courses, and baseline units of competency.</p>
        </div>
    </div>

    <div class="grid-main-side" style="align-items: start; gap: 30px;">
        <!-- Left Pane: Interactive Curriculum Tree View -->
        <div>
            <!-- Curriculum Tree Header with Search -->
            <div class="card" style="padding: 20px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <h3 style="margin: 0; font-size: 1.25rem; display: flex; align-items: center; gap: 8px;">
                        <i data-feather="git-merge" style="color: var(--primary);"></i> Curricular Tree
                    </h3>
                    <div style="position: relative; max-width: 350px; flex: 1; min-width: 200px;">
                        <i data-feather="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); width: 14px;"></i>
                        <input type="text" id="treeSearch" onkeyup="filterCurriculumTree()" class="form-control" placeholder="Search departments, courses, units..." style="padding-left: 32px; border-radius: var(--radius-sm); font-size: 0.85rem; padding-top: 6px; padding-bottom: 6px;">
                    </div>
                </div>
            </div>

            <!-- Add Department Form -->
            <div class="card mb-4" style="border-left: 4px solid var(--primary); padding: 18px 24px;">
                <h4 style="margin-bottom: 12px; font-size: 1rem; display: flex; align-items: center; gap: 6px;">
                    <i data-feather="plus" style="width:16px; color: var(--primary);"></i> Add New Department
                </h4>
                <form action="<?= APP_URL ?>/institution/department" method="POST" style="display: flex; gap: 10px;">
                    <?= csrf_field() ?>
                    <input type="text" name="name" placeholder="Department Name (e.g. Mechanical Engineering)" required class="form-control" style="flex: 1; font-size: 0.9rem;">
                    <?= component('button', ['type' => 'submit', 'label' => 'Create', 'variant' => 'primary']) ?>
                </form>
            </div>

            <!-- Curriculum Tree -->
            <div class="tree-container">
                <?php foreach ($departments as $dept): ?>
                    <div class="tree-dept-node card mb-3" data-name="<?= strtolower(htmlspecialchars($dept['name'])) ?>" style="padding: 0; overflow: hidden; border-left: 4px solid var(--secondary); box-shadow: var(--shadow-sm);">
                        <!-- Dept Row -->
                        <div class="tree-node-header dept-header" onclick="toggleTreeNode(this)" style="padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; cursor: pointer; transition: background 0.2s;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i class="chevron-icon" data-feather="chevron-right" style="width: 18px; color: var(--text-muted); transition: transform 0.2s;"></i>
                                <span style="font-weight: 700; font-size: 1.1rem; color: var(--text-primary);"><?= htmlspecialchars($dept['name']) ?></span>
                                <span class="badge badge-secondary" style="font-size: 0.75rem; background: var(--border-color); color: var(--text-muted);"><?= count($dept['courses'] ?? []) ?> Courses</span>
                            </div>
                            <div class="node-actions" onclick="event.stopPropagation();" style="display: flex; align-items: center; gap: 8px;">
                                <!-- Quick Add Course Button -->
                                <button onclick="openAddCourseForm(<?= $dept['id'] ?>, this)" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-feather="plus" style="width: 12px;"></i> Add Course
                                </button>
                                <!-- Delete Dept Button -->
                                <form action="<?= APP_URL ?>/institution/department/delete" method="POST" onsubmit="return confirm('Are you sure? This will delete the department and cascade if empty.');" style="margin: 0; display: inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $dept['id'] ?>">
                                    <button type="submit" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; color: var(--danger); border-color: rgba(239,68,68,0.15); background: rgba(239,68,68,0.02);" title="Delete Department">
                                        <i data-feather="trash-2" style="width: 12px;"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Inner Content: Courses -->
                        <div class="tree-node-content dept-content hidden" style="padding: 15px 20px 20px 20px; border-top: 1px solid var(--border-color); background: white;">
                            <!-- Inline Add Course Form -->
                            <div id="add-course-form-<?= $dept['id'] ?>" class="hidden" style="margin-bottom: 20px; padding: 15px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                                <h4 style="margin-bottom: 12px; font-size: 0.95rem; font-weight: 600;">Add Course to <?= htmlspecialchars($dept['name']) ?></h4>
                                <form action="<?= APP_URL ?>/institution/course" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="department_id" value="<?= $dept['id'] ?>">
                                    <input type="hidden" name="redirect_to" value="/institution">
                                    
                                    <div class="grid-3" style="gap: 12px;">
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Course Title</label>
                                            <input type="text" name="title" class="form-control" placeholder="e.g. Diploma in ICT" required style="font-size: 0.85rem; width: 100%;">
                                        </div>
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Course Code</label>
                                            <input type="text" name="code" class="form-control" placeholder="e.g. DICT/2024" required style="font-size: 0.85rem; width: 100%;">
                                        </div>
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem; font-weight: 600;">Level</label>
                                            <select name="level" class="form-control" required style="font-size: 0.85rem; width: 100%;">
                                                <option value="Level 6 (Diploma)">Diploma (Level 6)</option>
                                                <option value="Level 5 (Certificate)">Certificate (Level 5)</option>
                                                <option value="Level 4 (Artisan)">Artisan (Level 4)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div style="text-align: right; margin-top: 8px; display: flex; justify-content: flex-end; gap: 8px;">
                                        <button type="button" onclick="toggleInlineForm('add-course-form-<?= $dept['id'] ?>')" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 0.8rem;">Cancel</button>
                                        <button type="submit" class="btn btn-primary btn-sm" style="padding: 6px 12px; font-size: 0.8rem;">Save Course</button>
                                    </div>
                                </form>
                            </div>

                            <!-- Course List -->
                            <div class="courses-list" style="display: flex; flex-direction: column; gap: 12px;">
                                <?php if (empty($dept['courses'])): ?>
                                    <div class="text-center text-muted" style="font-size: 0.85rem; font-style: italic; padding: 15px;">No courses defined. Click "Add Course" above.</div>
                                <?php else: ?>
                                    <?php foreach ($dept['courses'] as $course): ?>
                                        <div class="tree-course-node card" data-name="<?= strtolower(htmlspecialchars($course['title']) . ' ' . htmlspecialchars($course['code'])) ?>" style="padding: 0; box-shadow: none; border: 1px solid var(--border-color); overflow: hidden; border-radius: var(--radius-sm);">
                                            <!-- Course Row -->
                                            <div class="tree-node-header course-header" onclick="toggleTreeNode(this)" style="padding: 12px 15px; display: flex; justify-content: space-between; align-items: center; background: #fafafa; cursor: pointer; transition: background 0.2s;">
                                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                    <i class="chevron-icon" data-feather="chevron-right" style="width: 16px; color: var(--text-muted); transition: transform 0.2s;"></i>
                                                    <strong style="color: var(--text-primary); font-size: 0.95rem;"><?= htmlspecialchars($course['title']) ?></strong>
                                                    <span style="font-family: monospace; font-size: 0.8rem; color: var(--primary); font-weight: 600;">(<?= htmlspecialchars($course['code']) ?>)</span>
                                                    <span class="badge" style="font-size: 0.7rem; background: rgba(37,99,235,0.06); color: var(--primary); padding: 2px 6px; border: 1px solid rgba(37,99,235,0.15);"><?= htmlspecialchars($course['level']) ?></span>
                                                    <span class="badge badge-secondary" style="font-size: 0.7rem;"><?= count($course['units'] ?? []) ?> Units</span>
                                                </div>
                                                <div class="node-actions" onclick="event.stopPropagation();" style="display: flex; align-items: center; gap: 6px;">
                                                    <button onclick="openAddUnitForm(<?= $course['id'] ?>, this)" class="btn btn-outline" style="padding: 2px 6px; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 3px;">
                                                        <i data-feather="plus" style="width: 10px;"></i> Add Unit
                                                    </button>
                                                    <a href="<?= APP_URL ?>/institution/course/edit/<?= $course['id'] ?>?redirect_to=/institution" class="btn btn-outline" style="padding: 2px 6px; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 3px;">
                                                        <i data-feather="edit-2" style="width: 10px;"></i> Edit
                                                    </a>
                                                </div>
                                            </div>

                                            <!-- Inner Content: Units -->
                                            <div class="tree-node-content course-content hidden" style="padding: 15px; border-top: 1px solid var(--border-color); background: white;">
                                                <!-- Inline Add Unit Form -->
                                                <div id="add-unit-form-<?= $course['id'] ?>" class="hidden" style="margin-bottom: 15px; padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                                                    <h4 style="margin-bottom: 10px; font-size: 0.9rem; font-weight: 600;">Add Unit to <?= htmlspecialchars($course['code']) ?></h4>
                                                    <form action="<?= APP_URL ?>/institution/unit" method="POST" style="display: flex; flex-direction: column; gap: 10px;">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                                        <input type="hidden" name="redirect_to" value="/institution">
                                                        
                                                        <div class="grid-3" style="gap: 10px;">
                                                            <div>
                                                                <label class="form-label" style="font-size: 0.75rem; font-weight: 600;">Unit Code</label>
                                                                <input type="text" name="unit_code" class="form-control" placeholder="e.g. ICT/CU/001" required style="font-size: 0.8rem; padding: 6px 10px;">
                                                            </div>
                                                            <div>
                                                                <label class="form-label" style="font-size: 0.75rem; font-weight: 600;">Unit Title</label>
                                                                <input type="text" name="unit_title" class="form-control" placeholder="Operating Systems" required style="font-size: 0.8rem; padding: 6px 10px;">
                                                            </div>
                                                            <div>
                                                                <label class="form-label" style="font-size: 0.75rem; font-weight: 600;">Category</label>
                                                                <select name="category" class="form-control" required style="font-size: 0.8rem; padding: 6px 10px;">
                                                                    <option value="Core">Core</option>
                                                                    <option value="Basic">Basic</option>
                                                                    <option value="Common">Common</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="form-label" style="font-size: 0.75rem; font-weight: 600;">Description (Optional)</label>
                                                            <input type="text" name="description" class="form-control" placeholder="Description context..." style="font-size: 0.8rem; padding: 6px 10px;">
                                                        </div>
                                                        <div style="text-align: right; margin-top: 6px; display: flex; justify-content: flex-end; gap: 6px;">
                                                            <button type="button" onclick="toggleInlineForm('add-unit-form-<?= $course['id'] ?>')" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.75rem;">Cancel</button>
                                                            <button type="submit" class="btn btn-primary btn-sm" style="padding: 4px 10px; font-size: 0.75rem;">Save Unit</button>
                                                        </div>
                                                    </form>
                                                </div>

                                                <!-- Units list -->
                                                <div class="units-list" style="display: flex; flex-direction: column; gap: 8px;">
                                                    <?php if (empty($course['units'])): ?>
                                                        <div class="text-center text-muted" style="font-size: 0.8rem; font-style: italic; padding: 10px 0;">No units defined. Click "Add Unit" above.</div>
                                                    <?php else: ?>
                                                        <?php foreach ($course['units'] as $unit): ?>
                                                            <div class="tree-unit-node" data-name="<?= strtolower(htmlspecialchars($unit['unit_title']) . ' ' . htmlspecialchars($unit['unit_code'])) ?>" style="padding: 8px 12px; background: #fafafa; border-radius: var(--radius-sm); border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; transition: all 0.2s;">
                                                                <div>
                                                                    <span style="font-family: monospace; font-size: 0.8rem; font-weight: 700; color: var(--secondary); background: #e2e8f0; padding: 2px 6px; border-radius: 4px; margin-right: 8px; border: 1px solid var(--border-color);"><?= htmlspecialchars($unit['unit_code']) ?></span>
                                                                    <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars($unit['unit_title']) ?></span>
                                                                    <span class="badge" style="font-size: 0.65rem; padding: 1px 5px; margin-left: 6px; border: 1px solid transparent; background: <?= ($unit['category'] === 'Core') ? '#dbeafe; color: #1e40af; border-color: #bfdbfe;' : '#f1f5f9; color: #475569; border-color: #e2e8f0;' ?>"><?= htmlspecialchars($unit['category']) ?></span>
                                                                </div>
                                                                <div style="display: flex; gap: 4px;">
                                                                    <a href="<?= APP_URL ?>/assessment/manage/<?= $unit['id'] ?>" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.7rem; display: inline-flex; align-items: center;" title="Manage Assessments">
                                                                        <i data-feather="check-square" style="width: 12px; height: 12px;"></i>
                                                                    </a>
                                                                    <a href="<?= APP_URL ?>/institution/unit/edit/<?= $unit['id'] ?>?redirect_to=/institution" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.7rem; display: inline-flex; align-items: center;" title="Edit Unit">
                                                                        <i data-feather="edit-2" style="width: 12px; height: 12px;"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($departments)): ?>
                    <div class="card text-center text-muted p-4">No departments found. Use the quick add form above to configure a department.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Pane: Setup Details & Bulk Imports -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            
            <!-- Bulk Actions -->
            <div class="card" style="background: var(--bg-card); border-top: 1px solid var(--border-color);">
                <h3 class="mb-3" style="font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="upload-cloud" style="color: var(--primary);"></i> Bulk CSV Import
                </h3>
                <p class="text-muted mb-4" style="font-size: 0.85rem;">Download template and upload bulk CSV records.</p>
                
                <details style="margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <summary style="cursor: pointer; font-weight: 600; font-size: 0.9rem; color: var(--text-primary); outline: none;">📂 Import Departments</summary>
                    <div style="padding-top: 12px;">
                        <a href="<?= APP_URL ?>/institution/template/department" download class="text-muted" style="font-size: 0.8rem; display: block; margin-bottom: 12px; text-decoration: underline;">Download Template</a>
                        <form action="<?= APP_URL ?>/institution/import" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="department">
                            <input type="file" name="csv_file" required style="font-size: 0.85rem; width: 100%; margin-bottom: 12px;">
                            <?= component('button', ['type' => 'submit', 'label' => 'Upload CSV', 'variant' => 'primary', 'class' => 'w-100 btn-sm']) ?>
                        </form>
                    </div>
                </details>

                <details style="margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <summary style="cursor: pointer; font-weight: 600; font-size: 0.9rem; color: var(--text-primary); outline: none;">📂 Import Courses</summary>
                    <div style="padding-top: 12px;">
                        <a href="<?= APP_URL ?>/institution/template/course" download class="text-muted" style="font-size: 0.8rem; display: block; margin-bottom: 12px; text-decoration: underline;">Download Template</a>
                        <form action="<?= APP_URL ?>/institution/import" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="course">
                            <input type="file" name="csv_file" required style="font-size: 0.85rem; width: 100%; margin-bottom: 12px;">
                            <?= component('button', ['type' => 'submit', 'label' => 'Upload CSV', 'variant' => 'primary', 'class' => 'w-100 btn-sm']) ?>
                        </form>
                    </div>
                </details>

                <details>
                    <summary style="cursor: pointer; font-weight: 600; font-size: 0.9rem; color: var(--text-primary); outline: none;">📂 Import Units</summary>
                    <div style="padding-top: 12px;">
                        <a href="<?= APP_URL ?>/institution/template/unit" download class="text-muted" style="font-size: 0.8rem; display: block; margin-bottom: 12px; text-decoration: underline;">Download Template</a>
                        <form action="<?= APP_URL ?>/institution/import" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="unit">
                            <input type="file" name="csv_file" required style="font-size: 0.85rem; width: 100%; margin-bottom: 12px;">
                            <?= component('button', ['type' => 'submit', 'label' => 'Upload CSV', 'variant' => 'primary', 'class' => 'w-100 btn-sm']) ?>
                        </form>
                    </div>
                </details>
            </div>

            <!-- Institution Details Form -->
            <div class="card" style="border-top: 4px solid var(--primary);">
                <h3 class="mb-3" style="font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="info" style="color: var(--primary);"></i> Institution Profile
                </h3>
                <p class="text-muted mb-4" style="font-size: 0.85rem;">Modify active branding, logos, and contacts.</p>

                <form action="<?= APP_URL ?>/institution/update" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    
                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Institution Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($institution['name'] ?? '') ?>" required style="font-size: 0.85rem;">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">TVET / CBET Code</label>
                        <input type="text" name="tvet_code" class="form-control" value="<?= htmlspecialchars($institution['tvet_code'] ?? '') ?>" style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Address</label>
                        <textarea name="address" class="form-control" rows="2" style="font-size: 0.85rem;"><?= htmlspecialchars($institution['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">System Branding Name</label>
                        <input type="text" name="system_name" class="form-control" value="<?= htmlspecialchars($institution['system_name'] ?? 'CBET POE System') ?>" style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">System Logo</label>
                        <?php if (!empty($institution['logo_path'])): ?>
                            <div style="margin-bottom: 8px; padding: 8px; background: #F8FAFC; border-radius: var(--radius-sm); display: inline-block; border: 1px solid var(--border-color);">
                                <img src="<?= APP_URL . $institution['logo_path'] ?>" alt="Logo" style="height: 30px; object-fit: contain;">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="logo" accept="image/*" class="form-control" style="font-size: 0.8rem; padding: 6px 10px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Hero Image (Landing Page)</label>
                        <?php if (!empty($institution['hero_image_path'])): ?>
                            <div style="margin-bottom: 8px; padding: 4px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); display: inline-block;">
                                <img src="<?= APP_URL . $institution['hero_image_path'] ?>" alt="Hero" style="height: 50px; width: auto; object-fit: cover; border-radius: 4px;">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="hero_image" accept="image/*" class="form-control" style="font-size: 0.8rem; padding: 6px 10px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($institution['contact_email'] ?? '') ?>" style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Contact Phone</label>
                        <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars($institution['contact_phone'] ?? '') ?>" style="font-size: 0.85rem;">
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">About / Footer Text</label>
                        <textarea name="about_text" rows="2" class="form-control" style="font-size: 0.85rem;"><?= htmlspecialchars($institution['about_text'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Save Configuration</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleTreeNode(headerElement) {
        const content = headerElement.nextElementSibling;
        const chevron = headerElement.querySelector('.chevron-icon');
        
        content.classList.toggle('hidden');
        
        if (content.classList.contains('hidden')) {
            chevron.style.transform = 'rotate(0deg)';
        } else {
            chevron.style.transform = 'rotate(90deg)';
        }
        
        // Re-run feather to update icons if any new ones render
        if (typeof feather !== 'undefined') feather.replace();
    }

    function toggleInlineForm(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.classList.toggle('hidden');
        }
    }

    function openAddCourseForm(deptId, buttonElement) {
        // Toggle the form
        const form = document.getElementById('add-course-form-' + deptId);
        if (form) {
            form.classList.toggle('hidden');
        }
        
        // Find the dept content card and expand it if it's hidden
        const deptNode = buttonElement.closest('.tree-dept-node');
        if (deptNode) {
            const content = deptNode.querySelector('.dept-content');
            const chevron = deptNode.querySelector('.chevron-icon');
            if (content && content.classList.contains('hidden')) {
                content.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(90deg)';
            }
        }
        
        if (typeof feather !== 'undefined') feather.replace();
    }

    function openAddUnitForm(courseId, buttonElement) {
        // Toggle the form
        const form = document.getElementById('add-unit-form-' + courseId);
        if (form) {
            form.classList.toggle('hidden');
        }
        
        // Find the course content card and expand it if it's hidden
        const courseNode = buttonElement.closest('.tree-course-node');
        if (courseNode) {
            const content = courseNode.querySelector('.course-content');
            const chevron = courseNode.querySelector('.chevron-icon');
            if (content && content.classList.contains('hidden')) {
                content.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(90deg)';
            }
        }
        
        if (typeof feather !== 'undefined') feather.replace();
    }

    function filterCurriculumTree() {
        const query = document.getElementById('treeSearch').value.toLowerCase().trim();
        const depts = document.querySelectorAll('.tree-dept-node');
        
        depts.forEach(dept => {
            const deptName = dept.getAttribute('data-name');
            const courses = dept.querySelectorAll('.tree-course-node');
            let deptMatch = deptName.includes(query);
            let anyCourseMatch = false;
            
            courses.forEach(course => {
                const courseName = course.getAttribute('data-name');
                const units = course.querySelectorAll('.tree-unit-node');
                let courseMatch = courseName.includes(query);
                let anyUnitMatch = false;
                
                units.forEach(unit => {
                    const unitName = unit.getAttribute('data-name');
                    const unitMatch = unitName.includes(query);
                    
                    if (unitMatch) {
                        unit.style.display = 'flex';
                        anyUnitMatch = true;
                    } else if (query !== '') {
                        unit.style.display = 'none';
                    } else {
                        unit.style.display = 'flex';
                    }
                });
                
                if (courseMatch || anyUnitMatch) {
                    course.style.display = 'block';
                    anyCourseMatch = true;
                    // Expand course node content if it matched
                    if (query !== '') {
                        const content = course.querySelector('.course-content');
                        const chevron = course.querySelector('.chevron-icon');
                        if (content && content.classList.contains('hidden')) {
                            content.classList.remove('hidden');
                            if (chevron) chevron.style.transform = 'rotate(90deg)';
                        }
                    }
                } else if (query !== '') {
                    course.style.display = 'none';
                } else {
                    course.style.display = 'block';
                }
            });
            
            if (deptMatch || anyCourseMatch) {
                dept.style.display = 'block';
                // Expand dept node content if it matched
                if (query !== '') {
                    const content = dept.querySelector('.dept-content');
                    const chevron = dept.querySelector('.chevron-icon');
                    if (content && content.classList.contains('hidden')) {
                        content.classList.remove('hidden');
                        if (chevron) chevron.style.transform = 'rotate(90deg)';
                    }
                }
            } else if (query !== '') {
                dept.style.display = 'none';
            } else {
                dept.style.display = 'block';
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
    .tree-node-header:hover {
        background: #f1f5f9 !important;
    }
    .tree-unit-node:hover {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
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
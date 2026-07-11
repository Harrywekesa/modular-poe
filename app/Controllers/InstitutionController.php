<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\InstitutionModel;

class InstitutionController extends Controller
{
    private $model;

    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Trainer' && $_SESSION['role'] !== 'HOD')) {
            $this->redirect('/login');
        }
        $this->model = new InstitutionModel();
    }

    private function checkAdmin()
    {
        if ($_SESSION['role'] !== 'Admin') {
            $_SESSION['flash_error'] = 'Access denied: Admin privileges required.';
            $this->redirect('/dashboard');
        }
    }

    public function index()
    {
        $inst = $this->model->getInstitutionDetails();
        $depts = $this->model->getAllDepartments();

        // Nest courses and units inside departments for the tree view
        foreach ($depts as &$dept) {
            $courses = $this->model->getCoursesByDept($dept['id']);
            foreach ($courses as &$course) {
                $course['units'] = $this->model->getUnitsByCourse($course['id']);
            }
            $dept['courses'] = $courses;
        }

        $this->view('institution/index', [
            'institution' => $inst,
            'departments' => $depts,
            'title' => 'Institution Management'
        ]);
    }

    public function updateDetails()
    {
        $this->checkAdmin();
        $name = $_POST['name'];
        $code = $_POST['tvet_code'];
        $address = $_POST['address'];
        $systemName = $_POST['system_name'] ?? 'CBET POE System';
        $email = $_POST['contact_email'] ?? '';
        $phone = $_POST['contact_phone'] ?? '';
        $about = $_POST['about_text'] ?? '';
        $twitterUrl = $_POST['twitter_url'] ?? '';
        $githubUrl = $_POST['github_url'] ?? '';
        $websiteUrl = $_POST['website_url'] ?? '';

        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $result = \App\Services\UploadService::handleUpload('logo', 'settings', ['jpg', 'jpeg', 'png']);
            if ($result['success']) {
                $logoPath = $result['path'];
            } else {
                $_SESSION['flash_error'] = 'Logo Upload Failed: ' . $result['error'];
            }
        }

        $heroPath = null;
        if (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
            $result = \App\Services\UploadService::handleUpload('hero_image', 'settings', ['jpg', 'jpeg', 'png']);
            if ($result['success']) {
                $heroPath = $result['path'];
            } else {
                $_SESSION['flash_error'] = 'Hero Upload Failed: ' . $result['error'];
            }
        }

        $oldInst = $this->model->getInstitutionDetails();
        
        $this->model->updateInstitution($name, $code, $address, $systemName, $email, $phone, $about, $logoPath, $heroPath, $twitterUrl, $githubUrl, $websiteUrl);
        
        $newInst = $this->model->getInstitutionDetails();

        $changes = [];
        $fields = [
            'name' => 'Name',
            'tvet_code' => 'TVET Code',
            'address' => 'Address',
            'system_name' => 'System Name',
            'contact_email' => 'Contact Email',
            'contact_phone' => 'Contact Phone',
            'about_text' => 'About Text',
            'logo_path' => 'Logo Path',
            'hero_image_path' => 'Hero Image Path',
            'twitter_url' => 'Twitter URL',
            'github_url' => 'GitHub URL',
            'website_url' => 'Website URL'
        ];

        foreach ($fields as $key => $label) {
            $oldVal = $oldInst[$key] ?? '';
            $newVal = $newInst[$key] ?? '';
            if ($oldVal !== $newVal) {
                $changes[] = "$label changed from '{$oldVal}' to '{$newVal}'";
            }
        }

        $changeStr = !empty($changes) ? ". Changes: " . implode(', ', $changes) : " (No changes detected)";
        \App\Core\Audit::log('Institution Updated', "Updated institution settings" . $changeStr);

        $_SESSION['flash_success'] = 'Institution details updated.';
        $this->redirect('/institution');
    }

    public function storeDepartment()
    {
        $this->checkAdmin();
        $name = $_POST['name'];
        if ($name) {
            try {
                $this->model->addDepartment($name);
                \App\Core\Audit::log('Department Created', "Created department: $name");
                $_SESSION['flash_success'] = 'Department added successfully.';
            } catch (\Exception $e) {
                // handle duplicate
                $_SESSION['flash_error'] = 'Error adding department.';
            }
        }
        $this->redirect('/institution');
    }

    public function deleteDepartment()
    {
        $this->checkAdmin();
        $id = $_POST['id'];
        $dept = $this->model->getDepartmentById($id);
        $name = $dept ? $dept['name'] : "Unknown";
        try {
            $this->model->deleteDepartment($id);
            \App\Core\Audit::log('Department Deleted', "Deleted department: $name [ID $id]");
            $_SESSION['flash_success'] = 'Department deleted.';
        } catch (\Exception $e) {
            $_SESSION['flash_error'] = 'Cannot delete department. It may have associated courses or users.';
        }
        $this->redirect('/institution');
    }

    public function viewDepartment($id)
    {
        // Here we show courses for this dept
        $courses = $this->model->getCoursesByDept($id);

        $this->view('institution/department_view', [
            'dept_id' => $id,
            'courses' => $courses,
            'title' => 'Department Details' // In real app, fetch Dept Name
        ]);
    }

    public function downloadTemplate($type)
    {
        $this->checkAdmin();
        // Clear any previous output to prevent HTML corruption
        if (ob_get_level())
            ob_end_clean();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $type . '_template.csv"');

        $out = fopen('php://output', 'w');

        if ($type === 'department') {
            fputcsv($out, ['Department Name']);
            fputcsv($out, ['ICT Department']);
        } elseif ($type === 'course') {
            fputcsv($out, ['Title', 'Code', 'Level', 'Department Name']);
            fputcsv($out, ['Diploma in ICT', 'DICT/2024', '6', 'ICT Department']);
        } elseif ($type === 'unit') {
            fputcsv($out, ['Unit Code', 'Unit Title', 'Course Code', 'Category', 'Description']);
            fputcsv($out, ['ICT/CU/001', 'Operating Systems', 'DICT/2024', 'Core', 'Intro to OS']);
        }

        fclose($out);
        exit;
    }

    public function storeCourse()
    {
        $this->checkAdmin();
        $deptId = $_POST['department_id'];
        $title = $_POST['title'];
        $code = $_POST['code'];
        $level = $_POST['level'];

        if ($title && $deptId) {
            $this->model->addCourse($title, $code, $deptId, $level);
            \App\Core\Audit::log('Course Created', "Created course $code - $title");
            $_SESSION['flash_success'] = 'Course created successfully.';
        }
        $redirectUrl = $_POST['redirect_to'] ?? ('/institution/department/' . $deptId);
        $this->redirect($redirectUrl);
    }

    public function viewCourse($id)
    {
        $course = $this->model->getCourseById($id);
        $units = $this->model->getUnitsByCourseSafe($id);

        $this->view('institution/course_view', [
            'course' => $course,
            'units' => $units,
            'title' => $course['code'] . ' - Units'
        ]);
    }

    public function editCourse($id)
    {
        $this->checkAdmin();
        $course = $this->model->getCourseById($id);
        $depts = $this->model->getAllDepartments();

        $this->view('institution/course_edit', [
            'course' => $course,
            'departments' => $depts,
            'title' => 'Edit Course'
        ]);
    }

    public function updateCourse()
    {
        $this->checkAdmin();
        $id = $_POST['id'];
        $title = $_POST['title'];
        $code = $_POST['code'];
        $level = $_POST['level'];
        $deptId = $_POST['department_id'];

        if ($id) {
            $oldCourse = $this->model->getCourseById($id);
            $this->model->updateCourse($id, $title, $code, $level, $deptId);
            $newCourse = $this->model->getCourseById($id);

            $changes = [];
            if ($oldCourse['title'] !== $newCourse['title']) {
                $changes[] = "Title changed from '{$oldCourse['title']}' to '{$newCourse['title']}'";
            }
            if ($oldCourse['code'] !== $newCourse['code']) {
                $changes[] = "Code changed from '{$oldCourse['code']}' to '{$newCourse['code']}'";
            }
            if ($oldCourse['level'] !== $newCourse['level']) {
                $changes[] = "Level changed from '{$oldCourse['level']}' to '{$newCourse['level']}'";
            }
            if ($oldCourse['department_id'] != $newCourse['department_id']) {
                $oldDept = $this->model->getDepartmentById($oldCourse['department_id'])['name'] ?? $oldCourse['department_id'];
                $newDept = $this->model->getDepartmentById($newCourse['department_id'])['name'] ?? $newCourse['department_id'];
                $changes[] = "Department changed from '{$oldDept}' to '{$newDept}'";
            }
            $changeStr = !empty($changes) ? ". Changes: " . implode(', ', $changes) : " (No changes detected)";
            \App\Core\Audit::log('Course Updated', "Updated course $code - $title" . $changeStr);

            $_SESSION['flash_success'] = 'Course updated successfully.';
        }
        $redirectUrl = $_POST['redirect_to'] ?? ('/institution/department/' . $deptId);
        $this->redirect($redirectUrl);
    }

    public function storeUnit()
    {
        $courseId = $_POST['course_id'];
        $code = $_POST['unit_code'];
        $title = $_POST['unit_title'];
        $category = $_POST['category'];
        $desc = $_POST['description'];

        // Optional: Context Class ID passed if creating from inside a class view
        $classId = $_POST['context_class_id'] ?? null;

        $unitId = $this->model->addUnit($courseId, $code, $title, $category, $desc);
        \App\Core\Audit::log('Unit Created', "Created unit $code - $title");
        $_SESSION['flash_success'] = 'Unit created successfully.';

        // If Trainer created it and context Class ID exists, auto-allocate
        if ($_SESSION['role'] === 'Trainer' && $classId) {
            $acadModel = new \App\Models\AcademicModel();
            $acadModel->upsertAllocation($classId, $unitId, $_SESSION['user_id'], null);
            $this->redirect('/academic/class/' . $classId); // Go back to class
            return;
        }

        $redirectUrl = $_POST['redirect_to'] ?? ('/institution/course/' . $courseId);
        $this->redirect($redirectUrl);
    }

    public function editUnit($id)
    {
        $this->checkAdmin();
        $unit = $this->model->getUnitById($id);
        $this->view('institution/unit_edit', [
            'unit' => $unit,
            'title' => 'Edit Unit'
        ]);
    }

    public function updateUnit()
    {
        $this->checkAdmin();
        $id = $_POST['id'];
        $courseId = $_POST['course_id'];
        $code = $_POST['unit_code'];
        $title = $_POST['unit_title'];
        $category = $_POST['category'];
        $desc = $_POST['description'];

        $oldUnit = $this->model->getUnitById($id);
        $this->model->updateUnit($id, $code, $title, $category, $desc);
        $newUnit = $this->model->getUnitById($id);

        $changes = [];
        if ($oldUnit['unit_code'] !== $newUnit['unit_code']) {
            $changes[] = "Code changed from '{$oldUnit['unit_code']}' to '{$newUnit['unit_code']}'";
        }
        if ($oldUnit['unit_title'] !== $newUnit['unit_title']) {
            $changes[] = "Title changed from '{$oldUnit['unit_title']}' to '{$newUnit['unit_title']}'";
        }
        if ($oldUnit['category'] !== $newUnit['category']) {
            $changes[] = "Category changed from '{$oldUnit['category']}' to '{$newUnit['category']}'";
        }
        if ($oldUnit['description'] !== $newUnit['description']) {
            $oldDesc = $oldUnit['description'] ?: 'None';
            $newDesc = $newUnit['description'] ?: 'None';
            $changes[] = "Description changed";
        }
        $changeStr = !empty($changes) ? ". Changes: " . implode(', ', $changes) : " (No changes detected)";
        \App\Core\Audit::log('Unit Updated', "Updated unit $code - $title" . $changeStr);

        $_SESSION['flash_success'] = 'Unit updated successfully.';
        $redirectUrl = $_POST['redirect_to'] ?? ('/institution/course/' . $courseId);
        $this->redirect($redirectUrl);
    }
    public function previewImport()
    {
        $this->checkAdmin();
        $type = $_POST['type']; // department, course, unit

        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $fileIdx = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($fileIdx, "r");

            // Skip Header
            fgetcsv($handle);

            $validRows = [];

            while (($row = fgetcsv($handle)) !== FALSE) {
                // Basic Validation per Type
                // Just check count for now
                if ($type === 'department' && isset($row[0])) {
                    $validRows[] = ['name' => $row[0]];
                } elseif ($type === 'course' && count($row) >= 4) {
                    $validRows[] = ['title' => $row[0], 'code' => $row[1], 'level' => $row[2], 'dept_name' => $row[3]];
                } elseif ($type === 'unit' && count($row) >= 3) {
                    $validRows[] = ['unit_code' => $row[0], 'unit_title' => $row[1], 'course_code' => $row[2], 'category' => $row[3] ?? 'Core', 'description' => $row[4] ?? ''];
                }
            }
            fclose($handle);

            // Store in Session
            $_SESSION['import_type'] = $type;
            $_SESSION['import_data'] = $validRows;

            $this->view('institution/import_preview', [
                'type' => $type,
                'valid_rows' => $validRows
            ]);

        } else {
            $_SESSION['flash_error'] = "File upload failed.";
            $this->redirect('/institution');
        }
    }

    public function commitImport()
    {
        $this->checkAdmin();
        if (!isset($_SESSION['import_data']) || empty($_SESSION['import_data'])) {
            $_SESSION['flash_error'] = "No data to import.";
            $this->redirect('/institution');
        }

        $type = $_SESSION['import_type'];
        $rows = $_SESSION['import_data'];
        $count = 0;
        $errors = 0;

        $db = \App\Core\Database::getInstance();
        $pdo = $db->getConnection();

        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                try {
                    if ($type === 'department') {
                        $this->model->addDepartment($row['name']);
                        $count++;
                    } elseif ($type === 'course') {
                        $deptId = $this->model->getDepartmentByName($row['dept_name']);
                        if ($deptId) {
                            $this->model->addCourse($row['title'], $row['code'], $deptId, $row['level']);
                            $count++;
                        } else {
                            $errors++;
                        }
                    } elseif ($type === 'unit') {
                        $courseId = $this->model->getCourseByCode($row['course_code']);
                        if ($courseId) {
                            $this->model->addUnit($courseId, $row['unit_code'], $row['unit_title'], $row['category'], $row['description']);
                            $count++;
                        } else {
                            $errors++;
                        }
                    }
                } catch (\Exception $e) {
                    $errors++;
                }
            }
            $pdo->commit();
        } catch (\Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Curriculum import transaction failed: " . $e->getMessage();
            $this->redirect('/institution');
        }

        // Clear Session
        unset($_SESSION['import_data']);
        unset($_SESSION['import_type']);

        if ($count > 0) {
            \App\Core\Audit::log('Bulk Import', "Imported $count $type(s)");
            $_SESSION['flash_success'] = "Imported $count items successfully." . ($errors > 0 ? " ($errors skipped)" : "");
        } else {
            $_SESSION['flash_error'] = "No items imported.";
        }

        $this->redirect('/institution');
    }
}

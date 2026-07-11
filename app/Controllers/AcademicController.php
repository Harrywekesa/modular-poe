<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AcademicModel;

class AcademicController extends Controller
{
    private $model;

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        $role = $_SESSION['role'];
        if ($role !== 'Admin' && $role !== 'HOD' && $role !== 'Trainer') { // Allow Trainer
            // Assuming Students use SubmissionController/View, not this Admin view
            $this->redirect('/dashboard');
        }
        $this->model = new AcademicModel();
    }

    private function checkAdmin()
    {
        if ($_SESSION['role'] !== 'Admin') {
            $_SESSION['flash_error'] = 'Access denied: Admin privileges required.';
            $this->redirect('/dashboard');
        }
    }

    private function checkAdminOrHOD($classId)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role === 'Admin') {
            return true;
        }
        if ($role === 'HOD') {
            $class = $this->model->getClassById($classId);
            if (!$class) {
                $_SESSION['flash_error'] = 'Class not found.';
                $this->redirect('/academic');
                exit;
            }
            $course = (new \App\Models\InstitutionModel())->getCourseById($class['course_id']);
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
            if ($course && $course['department_id'] == $deptId) {
                return true;
            }
            $_SESSION['flash_error'] = 'Access denied: You can only manage classes within your department.';
            $this->redirect('/academic');
            exit;
        }
        $_SESSION['flash_error'] = 'Access denied: HOD or Admin privileges required.';
        $this->redirect('/dashboard');
        exit;
    }

    public function index()
    {
        if ($_SESSION['role'] === 'Trainer') { // Trainers should use Dashboard, no list access
            $this->redirect('/dashboard');
        }
        $cohorts = $this->model->getAllCohorts();
        $classes = $this->model->getAllClassesWithStats();

        // Load active cohort and courses for class creation on the main page
        $activeCohort = $this->model->getActiveCohort();
        
        $courses = [];
        $classMap = [];
        if ($activeCohort) {
            if ($_SESSION['role'] === 'HOD') {
                $userModel = new \App\Models\UserModel();
                $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
                $courses = $this->model->getCoursesByDept($deptId);
            } else {
                $courses = $this->model->getAllCourses();
            }

            // Fetch existing classes for suggestions
            $existing = $this->model->getExistingClassCodesGroupedByCourse();
            foreach ($existing as $ec) {
                $classMap[$ec['course_id']][] = $ec['class_code'];
            }
        }

        $this->view('academic/index', [
            'cohorts' => $cohorts,
            'classes' => $classes,
            'activeCohort' => $activeCohort,
            'courses' => $courses,
            'classMap' => $classMap,
            'title' => 'Cohort Management'
        ]);
    }

    public function downloadEnrollmentTemplate()
    {
        // Clear buffer
        if (ob_get_level())
            ob_end_clean();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="enrollment_template.csv"');
        $out = fopen('php://output', 'w');

        // Add CSV headers
        fputcsv($out, ['Student Name', 'Student Email', 'Student Identifier']);

        fclose($out);
        exit(); // Terminate script after sending file
    }

    public function storeCohort()
    {
        if ($_SESSION['role'] !== 'Admin') // Only Admin can create cohorts
            $this->redirect('/academic');

        // Check if there is an active cohort first
        $activeCohort = $this->model->getActiveCohort();
        if ($activeCohort) {
            $_SESSION['flash_error'] = 'Please close the active cohort (' . htmlspecialchars($activeCohort['name']) . ') before initializing a new cohort.';
            $this->redirect('/academic');
        }

        $name = $_POST['name'];
        $start = $_POST['start_date'];
        $end = $_POST['end_date'];

        if ($name) {
            $this->model->addCohort($name, $start, $end);
            \App\Core\Audit::log('Cohort Created', "Created cohort: $name");
            $_SESSION['flash_success'] = 'Cohort created successfully.';
        }
        $this->redirect('/academic');
    }

    public function closeCohort($id)
    {
        if ($_SESSION['role'] !== 'Admin') // Only Admin can close cohorts
            $this->redirect('/academic');

        $this->model->closeCohort($id);
        
        $cohort = $this->model->getCohortById($id);
        $cohortName = $cohort ? $cohort['name'] : "ID $id";
        \App\Core\Audit::log('Cohort Closed', "Closed cohort: $cohortName");

        $_SESSION['flash_success'] = 'Cohort closed successfully.';
        $this->redirect('/academic');
    }

    public function previewEnrollment()
    {
        $classId = $_POST['class_id'] ?? null;
        $this->checkAdminOrHOD($classId);
        if (isset($_POST['class_id']) && $_FILES['csv_file'] && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $classId = $_POST['class_id'];
            $file = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($file, "r");

            // Skip header
            fgetcsv($handle);

            $validRows = [];

            while (($data = fgetcsv($handle)) !== FALSE) {
                // Name, Email, Identifier
                $name = $data[0] ?? '';
                $email = $data[1] ?? '';
                $ident = $data[2] ?? '';

                if ($name && $email) {
                    $validRows[] = [
                        'name' => $name,
                        'email' => $email,
                        'identifier' => $ident . (empty($ident) ? 'TBD' : '')
                    ];
                }
            }
            fclose($handle);

            $_SESSION['enroll_import_data'] = $validRows;
            $_SESSION['enroll_class_id'] = $classId;

            $this->view('academic/enrollment_preview', [
                'valid_rows' => $validRows,
                'class_id' => $classId
            ]);
        } else {
            $_SESSION['flash_error'] = 'File upload failed.';
            $this->redirect('/academic');
        }
    }

    public function commitEnrollment()
    {
        $classId = $_SESSION['enroll_class_id'] ?? null;
        $this->checkAdminOrHOD($classId);
        if (!isset($_SESSION['enroll_import_data']) || empty($_SESSION['enroll_import_data'])) {
            $_SESSION['flash_error'] = "No data to import.";
            $this->redirect('/academic');
        }

        $rows = $_SESSION['enroll_import_data'];
        $classId = $_SESSION['enroll_class_id'];
        $count = 0;
        $studentRoleId = $this->model->getStudentRoleId();
        $userModel = new \App\Models\UserModel();

        $db = \App\Core\Database::getInstance();
        $pdo = $db->getConnection();

        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $name = $row['name'];
                $email = $row['email'];
                $ident = $row['identifier'];

                $userId = $this->model->getUserIdByEmail($email);

                // Create User if not exists
                if (!$userId && $name && $studentRoleId) {
                    try {
                        $userModel->createUser($name, $email, $studentRoleId, 'student123', $ident);
                        $userId = $this->model->getUserIdByEmail($email);
                    } catch (\Exception $e) {
                        // Ignore dup
                    }
                }

                // Enroll
                if ($userId) {
                    try {
                        $this->model->enrollStudent($classId, $userId);
                        \App\Core\Audit::log('Student Enrolled', "Enrolled ($name - $email) into Class ID $classId");
                        $count++;
                    } catch (\Exception $e) {
                    }
                }
            }
            $pdo->commit();
        } catch (\Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Enrollment import transaction failed: " . $e->getMessage();
            $this->redirect('/academic/class/' . $classId);
        }

        unset($_SESSION['enroll_import_data']);
        unset($_SESSION['enroll_class_id']);

        if ($count > 0) {
            $_SESSION['flash_success'] = "Enrolled $count students successfully.";
        } else {
            $_SESSION['flash_warning'] = "No new students were enrolled (Check if they are already in the class).";
        }

        $this->redirect('/academic/class/' . $classId);
    }

    public function viewCohort($id)
    {
        $cohort = $this->model->getCohortById($id);
        $classes = $this->model->getClassesByCohort($id);

        if ($_SESSION['role'] === 'HOD') {
            // Get HOD's department (robust check)
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
            $courses = $this->model->getCoursesByDept($deptId);
            
            $courseIds = array_column($courses, 'id');
            $filteredClasses = [];
            foreach ($classes as $c) {
                if (in_array($c['course_id'], $courseIds)) {
                    $filteredClasses[] = $c;
                }
            }
            $classes = $filteredClasses;
        } else {
            $courses = $this->model->getAllCourses();
        }

        // Fetch existing classes for suggestions
        $existing = $this->model->getExistingClassCodesGroupedByCourse();
        $classMap = [];
        foreach ($existing as $ec) {
            $classMap[$ec['course_id']][] = $ec['class_code'];
        }

        $this->view('academic/cohort_view', [
            'cohort' => $cohort,
            'classes' => $classes,
            'courses' => $courses,
            'classMap' => $classMap,
            'title' => $cohort['name'] . ' - Classes'
        ]);
    }

    public function storeClass()
    {
        $this->checkAdmin();
        $cohortId = $_POST['cohort_id'];
        $courseId = $_POST['course_id'];
        $code = $_POST['class_code'];

        if ($code && $courseId) {
            $this->model->addClass($code, $courseId, $cohortId);
            \App\Core\Audit::log('Class Created', "Created class $code in cohort $cohortId");
            $_SESSION['flash_success'] = 'Class created successfully.';
        }
        $redirectUrl = $_POST['redirect_to'] ?? ('/academic/cohort/' . $cohortId);
        $this->redirect($redirectUrl);
    }

    public function viewClass($id)
    {
        $class = $this->model->getClassById($id);
        if (!$class)
            die("Class not found");

        $instModel = new \App\Models\InstitutionModel(); // Reuse or inject
        $course = $instModel->getCourseById($class['course_id']);

        if ($_SESSION['role'] === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
            if ($course['department_id'] != $deptId) {
                die("Unauthorized: You do not have permission to view classes outside your department.");
            }
        } elseif ($_SESSION['role'] === 'Trainer') {
            $userModel = new \App\Models\UserModel();
            $homeDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
            
            $db = \App\Core\Database::getInstance();
            $perms = $db->query("SELECT department_id FROM trainer_department_permissions WHERE trainer_user_id = ?", [$_SESSION['user_id']])->fetchAll();
            $permittedDepts = array_column($perms, 'department_id');
            
            $allowedDepts = array_unique(array_merge([$homeDeptId], $permittedDepts));
            
            if (!in_array($course['department_id'], $allowedDepts)) {
                die("Unauthorized: You do not have permission to view classes outside your department.");
            }
        }

        $enrolled = $this->model->getEnrolledStudents($id);
        $available = $this->model->getAvailableStudents($id);

        $unitsAllocated = $this->model->getUnitsWithAllocations($id, $class['course_id']);

        $trainers = $this->model->getUsersByRole('Trainer');
        $verifiers = $this->model->getUsersByRole('InternalVerifier'); // Check role name from schema: 'InternalVerifier'
        // Schema says: ('Admin'), ('Trainer'), ('HOD'), ('InternalVerifier'), ('Student')

        $this->view('academic/class_view', [
            'class' => $class,
            'course' => $course,
            'enrolled_students' => $enrolled,
            'available_students' => $available,
            'units' => $unitsAllocated,
            'trainers' => $trainers,
            'verifiers' => $verifiers,
            'title' => 'Manage Class - ' . $class['class_code']
        ]);
    }

    public function enrollStudent()
    {
        $classId = $_POST['class_id'] ?? null;
        $this->checkAdminOrHOD($classId);
        $userId = $_POST['user_id'] ?? null;
        if ($classId && $userId) {
            try {
                $this->model->enrollStudent($classId, $userId);

                // Fetch details for readable log
                $user = (new \App\Models\UserModel())->getUserById($userId);
                $userName = $user ? $user['full_name'] . ' (' . $user['email'] . ')' : "User $userId";

                // Optional: Fetch Class Code
                $class = $this->model->getClassById($classId);
                $classCode = $class ? $class['class_code'] : "Class $classId";

                \App\Core\Audit::log('Enrollment', "Enrolled $userName into $classCode");
                $_SESSION['flash_success'] = 'Student enrolled successfully.';
            } catch (\Exception $e) {
                $_SESSION['flash_error'] = $e->getMessage();
            }
        }
        $this->redirect('/academic/class/' . $classId);
    }

    public function allocateUnit()
    {
        $classId = $_POST['class_id'] ?? null;
        $this->checkAdminOrHOD($classId);
        
        if (isset($_POST['allocations']) && is_array($_POST['allocations'])) {
            // Batch mode
            $count = 0;
            foreach ($_POST['allocations'] as $unitId => $data) {
                $trainerId = $data['trainer_id'] ?? null;
                $verifierId = $data['verifier_id'] ?? null;
                $this->model->upsertAllocation($classId, $unitId, $trainerId, $verifierId);
                $count++;
            }
            \App\Core\Audit::log('Unit Allocation Batch', "Batch updated $count unit allocations for Class ID $classId");
            $_SESSION['flash_success'] = "Allocations updated successfully.";
        } else {
            // Single mode (fallback)
            $unitId = $_POST['unit_id'] ?? null;
            $trainerId = $_POST['trainer_id'] ?? null;
            $verifierId = $_POST['verifier_id'] ?? null;
            if ($classId && $unitId) {
                $this->model->upsertAllocation($classId, $unitId, $trainerId, $verifierId);
                \App\Core\Audit::log('Unit Allocation', "Allocated Unit $unitId in Class $classId to Trainer $trainerId");
                $_SESSION['flash_success'] = 'Allocation updated.';
            }
        }
        $this->redirect('/academic/class/' . $classId);
    }

    public function searchClasses()
    {
        header('Content-Type: application/json');

        $searchQuery = $_GET['search'] ?? '';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 20;

        $deptId = null;
        if ($_SESSION['role'] === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
        }

        $result = $this->model->searchClassesPaginated($searchQuery, $deptId, $page, $limit);

        $totalPages = ceil($result['total'] / $limit);
        if ($totalPages < 1) $totalPages = 1;

        echo json_encode([
            'classes' => $result['classes'],
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $result['total']
        ]);
        exit;
    }
}

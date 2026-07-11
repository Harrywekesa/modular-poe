<?php

namespace App\Modules\Verification\Controllers;

use App\Core\Controller;
use App\Models\ReportModel;
use App\Models\InstitutionModel;
use App\Models\UserModel;
use App\Models\AcademicModel;

class ReportController extends Controller
{
    private $model;

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        $this->model = new ReportModel();
    }

    private function checkClassAccess($classId)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role === 'Admin') {
            return true;
        }

        if ($role === 'HOD') {
            $acadModel = new AcademicModel();
            $class = $acadModel->getClassById($classId);
            if (!$class) {
                $_SESSION['flash_error'] = 'Class not found.';
                $this->redirect('/dashboard');
                exit;
            }
            $userModel = new UserModel();
            $myDeptId = $userModel->getUserDepartment($_SESSION['user_id']);

            $instModel = new InstitutionModel();
            $course = $instModel->getCourseById($class['course_id']);

            if ($course && $course['department_id'] == $myDeptId) {
                return true;
            }

            $_SESSION['flash_error'] = 'Access denied: Class does not belong to your department.';
            $this->redirect('/dashboard');
            exit;
        }

        if ($role === 'Trainer') {
            $acadModel = new AcademicModel();
            $allocations = $acadModel->getUnitsWithAllocations($classId);
            foreach ($allocations as $a) {
                if ($a['trainer_user_id'] == $_SESSION['user_id']) {
                    return true;
                }
            }
            
            $class = $acadModel->getClassById($classId);
            if ($class) {
                $course = (new InstitutionModel())->getCourseById($class['course_id']);
                if ($course) {
                    $userModel = new UserModel();
                    $homeDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
                    $db = \App\Core\Database::getInstance();
                    $perms = $db->query("SELECT department_id FROM trainer_department_permissions WHERE trainer_user_id = ?", [$_SESSION['user_id']])->fetchAll();
                    $permittedDepts = array_column($perms, 'department_id');
                    $allowedDepts = array_unique(array_merge([$homeDeptId], $permittedDepts));
                    if (in_array($course['department_id'], $allowedDepts)) {
                        return true;
                    }
                }
            }
            $_SESSION['flash_error'] = 'Access denied: You are not allocated to this class.';
            $this->redirect('/dashboard');
            exit;
        }

        if ($role === 'InternalVerifier') {
            return true;
        }

        $_SESSION['flash_error'] = 'Access denied.';
        $this->redirect('/dashboard');
        exit;
    }

    private function checkStudentAccess($studentId)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role === 'Admin' || $role === 'InternalVerifier') {
            return true;
        }
        if ($studentId == $_SESSION['user_id']) {
            return true;
        }

        if ($role === 'HOD') {
            $userModel = new UserModel();
            $myDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
            
            $studentDeptId = $userModel->getUserDepartment($studentId);
            if ($studentDeptId == $myDeptId) {
                return true;
            }
            
            $db = \App\Core\Database::getInstance();
            $chk = $db->query("
                SELECT 1 FROM class_enrollments ce
                JOIN classes c ON ce.class_id = c.id
                JOIN courses co ON c.course_id = co.id
                WHERE ce.student_user_id = ? AND co.department_id = ?
                LIMIT 1
            ", [$studentId, $myDeptId])->fetch();

            if ($chk) {
                return true;
            }

            $_SESSION['flash_error'] = 'Access denied: Student does not belong to your department.';
            $this->redirect('/dashboard');
            exit;
        }

        if ($role === 'Trainer') {
            $db = \App\Core\Database::getInstance();
            $chk = $db->query("
                SELECT 1 FROM class_enrollments ce
                JOIN unit_allocations ua ON ce.class_id = ua.class_id
                WHERE ce.student_user_id = ? AND ua.trainer_user_id = ?
                LIMIT 1
            ", [$studentId, $_SESSION['user_id']])->fetch();

            if ($chk) {
                return true;
            }

            $_SESSION['flash_error'] = 'Access denied: Student is not in your allocated classes.';
            $this->redirect('/dashboard');
            exit;
        }

        $_SESSION['flash_error'] = 'Access denied.';
        $this->redirect('/dashboard');
        exit;
    }

    public function index()
    {
        $role = $_SESSION['role'];
        if ($role === 'Admin') {
            $this->adminIndex();
        } elseif ($role === 'Student') {
            $this->studentProgress();
        } elseif ($role === 'HOD') {
            $this->redirect('/reports/dept_overview');
        } elseif ($role === 'InternalVerifier') {
            $this->redirect('/reports/iv_analytics');
        } elseif ($role === 'Trainer') {
            $instModel = new InstitutionModel();
            $departments = $instModel->getAllDepartments();

            $this->view('reports/landing', [
                'role' => $role,
                'departments' => $departments,
                'title' => 'Reports & Analytics'
            ]);
        }
    }

    public function adminIndex()
    {
        $userId = $_GET['user_id'] ?? null;
        $action = $_GET['action'] ?? null;
        $date = $_GET['date'] ?? null;
        $search = $_GET['search'] ?? null;
        $hideAuth = isset($_GET['hide_auth']) && $_GET['hide_auth'] == '1';

        $logs = $this->model->getLogsByFilter($userId, $action, $date, $search, $hideAuth);
        $userModel = new UserModel();
        $users = $userModel->getAllUsers();

        $acadModel = new AcademicModel();
        $cohorts = $acadModel->getAllCohorts();

        $this->view('reports/index', [
            'logs' => $logs,
            'users' => $users,
            'cohorts' => $cohorts,
            'filters' => ['user_id' => $userId, 'action' => $action, 'date' => $date, 'search' => $search, 'hide_auth' => $hideAuth],
            'title' => 'System Reports'
        ]);
    }

    public function studentProgress()
    {
        $userId = $_SESSION['role'] === 'Student' ? $_SESSION['user_id'] : ($_GET['student_id'] ?? 0);
        if (!$userId)
            $this->redirect('/dashboard');

        $this->checkStudentAccess($userId);

        $data = $this->model->getStudentProgress($userId);

        $studentNames = $_SESSION['name'];
        if ($userId != $_SESSION['user_id']) {
            $userModel = new UserModel();
            $student = $userModel->getUserById($userId);
            if ($student) {
                $studentNames = $student['full_name'];
            }
        }

        \App\Core\Audit::log('Student Progress Accessed', "User ID " . $_SESSION['user_id'] . " accessed Student Progress for Student ID $userId");

        $this->view('reports/student_progress', [
            'report' => $data,
            'studentName' => $studentNames,
            'title' => 'Student Progress Report'
        ]);
    }

    public function trainerMatrix()
    {
        $classId = $_GET['class_id'] ?? null;
        $this->checkClassAccess($classId);
        $unitId = $_GET['unit_id'] ?? null;

        $data = $this->model->getClassMatrix($classId, $unitId);
        \App\Core\Audit::log('Competence Matrix Accessed', "User ID " . $_SESSION['user_id'] . " accessed Competence Matrix for Class ID $classId, Unit ID $unitId");
        $this->view('reports/trainer_matrix', ['data' => $data, 'title' => 'Competence Matrix']);
    }

    public function ivReport()
    {
        $classId = $_GET['class_id'] ?? null;
        $this->checkClassAccess($classId);
        $unitId = $_GET['unit_id'] ?? null;

        $data = $this->model->getIVReport($classId, $unitId);
        \App\Core\Audit::log('IV Report Accessed', "User ID " . $_SESSION['user_id'] . " accessed IV Sampling Report for Class ID $classId, Unit ID $unitId");
        $this->view('reports/iv_report', ['data' => $data, 'title' => 'IV Sampling Report']);
    }

    public function ivAnalytics()
    {
        $type = $_GET['type'] ?? 'progress';
        $data = [];
        $title = '';

        if ($type == 'progress') {
            $data = $this->model->getIVProgress();
            $title = 'Verification Progress (Coverage)';
            $view = 'reports/iv_progress';
        } elseif ($type == 'consistency') {
            $data = $this->model->getTrainerConsistency();
            $title = 'Trainer Quality & Consistency';
            $view = 'reports/iv_consistency';
        } elseif ($type == 'dept') {
            $data = $this->model->getDepartmentQuality();
            $title = 'Departmental Quality Summary';
            $view = 'reports/iv_dept';
        }

        $this->view($view, ['data' => $data, 'title' => $title]);
    }

    public function adminCohortReport()
    {
        $cohortId = $_GET['cohort_id'];
        $data = $this->model->getCohortEnrollment($cohortId);
        $this->view('reports/admin_cohort', ['data' => $data, 'title' => 'Cohort Report']);
    }

    public function deptOverview()
    {
        if ($_SESSION['role'] !== 'HOD' && $_SESSION['role'] !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $userModel = new UserModel();
        $deptId = $userModel->getUserDepartment($_SESSION['user_id']);

        if ($_SESSION['role'] === 'Admin' && isset($_GET['dept_id'])) {
            $deptId = $_GET['dept_id'];
        }

        if (!$deptId) {
            $_SESSION['flash_error'] = 'You are not assigned to any department. Please contact an Administrator.';
            $this->redirect('/dashboard');
        }

        $data = $this->model->getDeptOverview($deptId);
        $this->view('reports/dept_overview', ['data' => $data, 'title' => 'Department Overview Report']);
    }

    public function ivDetailedReport()
    {
        if ($_SESSION['role'] !== 'InternalVerifier' && $_SESSION['role'] !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $deptId = $_GET['dept_id'] ?? null;
        if (!$deptId) {
            $this->redirect('/reports/iv_analytics');
        }

        $summary = $this->model->getIVDeptSummary($deptId);
        $rows = $this->model->getIVDeptRows($deptId);

        $this->view('reports/iv_detailed_dept', [
            'summary' => $summary,
            'rows' => $rows,
            'title' => 'IV Detailed Findings'
        ]);
    }
}

<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ModuleManager;

class DashboardController extends Controller
{
    protected $db;

    public function __construct()
    {
        $this->db = \App\Core\Database::getInstance();
    }

    public function index()
    {
        $this->ensureAuthenticated();

        $role = $_SESSION['role'];
        $data = [
            'role' => $role,
            'name' => $_SESSION['name'],
            'title' => 'Dashboard',
            'poe_active' => ModuleManager::isModuleActive('poe'),
            'marks_active' => ModuleManager::isModuleActive('marks'),
            'verification_active' => ModuleManager::isModuleActive('verification')
        ];

        // Academic core count stats
        $acadModel = new \App\Models\AcademicModel();
        $data['counts'] = $acadModel->getCounts();

        if ($role === 'Admin') {
            // Cohort Logic
            $allCohorts = $acadModel->getAllCohorts();
            $activeCohorts = [];
            $closedCohorts = [];
            $today = date('Y-m-d');

            foreach ($allCohorts as $c) {
                if ($c['is_active'] == 0 || ($c['end_date'] && $c['end_date'] < $today)) {
                    $closedCohorts[] = $c;
                } else {
                    $activeCohorts[] = $c;
                }
            }
            $data['active_cohorts'] = $activeCohorts;
            $data['closed_cohorts'] = $closedCohorts;

        } elseif ($role === 'Trainer') {
            $trainerId = $_SESSION['user_id'];
            $userModel = new \App\Models\UserModel();
            $homeDeptId = $userModel->getUserDepartment($trainerId);

            $db = \App\Core\Database::getInstance();
            $perms = $db->query("SELECT department_id FROM trainer_department_permissions WHERE trainer_user_id = ?", [$trainerId])->fetchAll();
            $deptIds = array_column($perms, 'department_id');

            if ($homeDeptId) {
                $deptIds[] = $homeDeptId;
            }
            $deptIds = array_unique($deptIds);

            if (!empty($deptIds)) {
                $placeholders = implode(',', array_fill(0, count($deptIds), '?'));
                $data['all_classes'] = $db->query("
                    SELECT c.*, co.title as course_title 
                    FROM classes c 
                    JOIN courses co ON c.course_id = co.id 
                    WHERE co.department_id IN ($placeholders)
                    ORDER BY c.class_code ASC
                ", $deptIds)->fetchAll();
            } else {
                $data['all_classes'] = [];
            }
            
            if (ModuleManager::isModuleActive('marks')) {
                $assModel = new \App\Models\AssessmentModel();
                $data['allocations'] = $assModel->getAllocatedUnitsForTrainer($trainerId);
            } else {
                $data['allocations'] = [];
            }

        } elseif ($role === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);

            if ($deptId) {
                $instModel = new \App\Models\InstitutionModel();
                $data['my_courses'] = $instModel->getCoursesByDept($deptId);
                $data['dept_classes'] = $acadModel->getClassesByDept($deptId);
                $data['dept_id'] = $deptId;

                $dept = $this->db->query("SELECT name FROM departments WHERE id = ?", [$deptId])->fetch();
                $data['dept_name'] = $dept['name'] ?? 'Unknown Dept';

                if (ModuleManager::isModuleActive('poe')) {
                    $docModel = new \App\Modules\POE\Models\ProfessionalDocModel();
                    $data['pending_docs'] = $docModel->getPendingDocsForDept($deptId);
                } else {
                    $data['pending_docs'] = [];
                }

                $data['trainers'] = $this->db->query("SELECT * FROM users WHERE department_id = ? AND role_id = (SELECT id FROM roles WHERE name='Trainer')", [$deptId])->fetchAll();
            } else {
                $data['error'] = "You are not assigned to any department.";
            }

            if (ModuleManager::isModuleActive('marks')) {
                $assModel = new \App\Models\AssessmentModel();
                $data['allocations'] = $assModel->getAllocatedUnitsForTrainer($_SESSION['user_id']);
            } else {
                $data['allocations'] = [];
            }

        } elseif ($role === 'InternalVerifier') {
            if (ModuleManager::isModuleActive('verification')) {
                $verModel = new \App\Modules\Verification\Models\VerificationModel();
                $userModel = new \App\Models\UserModel();
                $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
                $data['iv_allocations'] = $verModel->getUnitsAllocatedToVerifier($_SESSION['user_id'], $deptId);
            } else {
                $data['iv_allocations'] = [];
            }

        } elseif ($role === 'Student') {
            if (ModuleManager::isModuleActive('poe')) {
                $subModel = new \App\Modules\POE\Models\SubmissionModel();
                $data['rejected_count'] = $subModel->getRejectedCount($_SESSION['user_id']);
                $data['pending_count'] = $subModel->getPendingAssessmentCount($_SESSION['user_id']);
                $data['classes'] = $subModel->getStudentClasses($_SESSION['user_id']);
            } else {
                $data['rejected_count'] = 0;
                $data['pending_count'] = 0;
                $data['classes'] = [];
            }

            $data['my_units'] = $acadModel->getStudentUnits($_SESSION['user_id']);
        }

        $this->view('dashboard/index', $data);
    }
}

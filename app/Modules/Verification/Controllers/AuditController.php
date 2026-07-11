<?php

namespace App\Modules\Verification\Controllers;

use App\Core\Controller;
use App\Models\InstitutionModel;
use App\Models\AcademicModel;
use App\Modules\POE\Models\ProfessionalDocModel;
use App\Modules\POE\Models\SubmissionModel;
use App\Modules\Verification\Models\AuditModel;

class AuditController extends Controller
{
    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'InternalVerifier' && $_SESSION['role'] !== 'Admin')) {
            $this->redirect('/login');
        }
    }

    public function index()
    {
        $verifierId = $_SESSION['user_id'];
        $auditModel = new AuditModel();
        
        if ($_SESSION['role'] === 'Admin') {
            $assigned = $auditModel->getAllAudits();
        } else {
            $assigned = $auditModel->getAssignedAudits($verifierId);
        }

        $stats = [
            'total' => count($assigned),
            'completed' => 0,
            'pending' => 0
        ];

        foreach ($assigned as $a) {
            if ($a['session_status'] === 'Completed') {
                $stats['completed']++;
            } else {
                $stats['pending']++;
            }
        }

        $this->view('audit/dashboard', [
            'assigned' => $assigned,
            'stats' => $stats,
            'title' => $_SESSION['role'] === 'Admin' ? 'System Audits Dashboard' : 'IV Audit Dashboard'
        ]);
    }

    public function setup()
    {
        $unitId = $_GET['unit_id'] ?? null;
        $classId = $_GET['class_id'] ?? null;

        if (!$unitId || !$classId) {
            $_SESSION['flash_error'] = 'Invalid request.';
            $this->redirect('/audit');
        }

        $acadModel = new AcademicModel();
        $students = $acadModel->getEnrolledStudents($classId);
        $population = count($students);

        if ($population < 5) {
            $sampleSize = $population;
        } else {
            $sampleSize = ceil(sqrt($population));
            if ($sampleSize < 2)
                $sampleSize = 2;
        }

        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($unitId);
        $class = $acadModel->getClassById($classId);

        $this->view('audit/setup', [
            'unit' => $unit,
            'class' => $class,
            'population' => $population,
            'recommended_sample' => $sampleSize,
            'students' => $students,
            'title' => 'Audit Setup'
        ]);
    }

    public function startAudit()
    {
        $unitId = $_POST['unit_id'];
        $classId = $_POST['class_id'];
        $sampleSize = $_POST['sample_size'];
        $selectedStudents = $_POST['students'] ?? [];

        if (empty($selectedStudents)) {
            $_SESSION['flash_error'] = 'Please select students to audit.';
            $this->redirect("/audit/setup?unit_id=$unitId&class_id=$classId");
        }

        $auditModel = new AuditModel();
        $selectedStudents = array_unique($selectedStudents);
        $sessionId = $auditModel->createSession($unitId, $classId, $_SESSION['user_id'], $sampleSize);
        $auditModel->createSamples($sessionId, $selectedStudents);

        $_SESSION['flash_success'] = 'Audit session started.';
        $this->redirect("/audit/perform?id=$sessionId");
    }

    public function perform()
    {
        $sessionId = $_GET['id'] ?? null;
        if (!$sessionId)
            $this->redirect('/audit');

        $auditModel = new AuditModel();
        $session = $auditModel->getSession($sessionId);
        $samples = $auditModel->getSamples($sessionId);

        $docModel = new ProfessionalDocModel();
        $profDocs = $docModel->getDocsByUnitClass($session['unit_id'], $session['class_id']);

        $subModel = new SubmissionModel();
        $sampleData = [];
        foreach ($samples as $sample) {
            $subs = $subModel->getSubmissionsForUnit($sample['student_user_id'], $session['unit_id']);
            $sampleData[$sample['id']] = [
                'student' => $sample,
                'submissions' => $subs
            ];
        }

        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($session['unit_id']);

        $this->view('audit/perform', [
            'session' => $session,
            'samples' => $sampleData,
            'prof_docs' => $profDocs,
            'unit' => $unit,
            'title' => 'Perform Audit'
        ]);
    }

    public function updateSample()
    {
        $sampleId = $_POST['sample_id'];
        $status = $_POST['status'];
        $comments = $_POST['comments'];

        $auditModel = new AuditModel();
        $auditModel->updateSampleStatus($sampleId, $status, $comments);

        echo json_encode(['success' => true]);
        exit;
    }

    public function updateBaseline()
    {
        $sessionId = $_POST['session_id'];
        $schemes = $_POST['schemes_compliant'];
        $lesson = $_POST['lesson_plan_compliant'];
        $record = $_POST['record_work_compliant'];
        $comments = $_POST['baseline_comments'];

        $auditModel = new AuditModel();
        $auditModel->updateBaselineStatus($sessionId, $schemes, $lesson, $record, $comments);

        echo json_encode(['success' => true]);
        exit;
    }

    public function completeAudit()
    {
        $sessionId = $_POST['session_id'];
        $auditModel = new AuditModel();
        $auditModel->completeSession($sessionId);

        $_SESSION['flash_success'] = 'Audit completed.';
        $this->redirect("/audit/report?id=$sessionId");
    }

    public function report()
    {
        $sessionId = $_GET['id'] ?? null;
        $auditModel = new AuditModel();
        $session = $auditModel->getSession($sessionId);
        $samples = $auditModel->getSamples($sessionId);

        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($session['unit_id']);
        $acadModel = new AcademicModel();
        $class = $acadModel->getClassById($session['class_id']);

        $total = count($samples);
        $compliant = 0;
        foreach ($samples as $s) {
            if ($s['status'] === 'Compliant')
                $compliant++;
        }
        $percentage = $total > 0 ? round(($compliant / $total) * 100) : 0;

        $this->view('audit/report', [
            'session' => $session,
            'samples' => $samples,
            'unit' => $unit,
            'class' => $class,
            'stats' => ['total' => $total, 'compliant' => $compliant, 'percentage' => $percentage],
            'title' => 'Audit Report'
        ]);
    }

    public function selectCourse()
    {
        $deptId = $_GET['dept_id'] ?? null;
        $instModel = new InstitutionModel();
        if ($deptId) {
            $courses = $instModel->getCoursesByDept($deptId);
            $dept = $instModel->getDepartmentById($deptId);
            $this->view('audit/select_course', ['courses' => $courses, 'dept' => $dept]);
        } else {
            $depts = $instModel->getAllDepartments();
            $this->view('audit/select_dept', ['departments' => $depts]);
        }
    }

    public function selectUnit()
    {
        $courseId = $_GET['course_id'] ?? null;
        if (!$courseId) {
            $this->redirect('/audit/course');
        }

        $instModel = new InstitutionModel();
        $course = $instModel->getCourseById($courseId);

        $acadModel = new AcademicModel();
        $classes = $acadModel->getClassesByCourse($courseId);

        $this->view('audit/select_class_unit', ['classes' => $classes, 'course' => $course, 'dept_id' => $course['department_id']]);
    }

    public function selectUnitFinal()
    {
        $classId = $_GET['class_id'] ?? null;
        if (!$classId)
            $this->redirect('/audit');

        $acadModel = new AcademicModel();
        $class = $acadModel->getClassById($classId);
        $instModel = new InstitutionModel();
        $units = $instModel->getUnitsByCourse($class['course_id']);

        $this->view('audit/select_unit_final', ['units' => $units, 'class' => $class, 'course_id' => $class['course_id']]);
    }

    public function workspace()
    {
        $unitId = $_GET['unit_id'] ?? null;
        $classId = $_GET['class_id'] ?? null;

        if ($classId && !$unitId) {
            $acadModel = new AcademicModel();
            $class = $acadModel->getClassById($classId);
            $instModel = new InstitutionModel();
            $units = $instModel->getUnitsByCourse($class['course_id']);

            $this->view('audit/select_unit_final', ['units' => $units, 'class' => $class, 'course_id' => $class['course_id']]);
            return;
        }

        if (!$unitId || !$classId) {
            $this->redirect('/audit');
        }

        $auditModel = new AuditModel();
        $session = $auditModel->getSessionByUnitClass($unitId, $classId);

        if ($session) {
            $this->redirect('/audit/perform?id=' . $session['id']);
        } else {
            $this->redirect("/audit/setup?unit_id=$unitId&class_id=$classId");
        }
    }
}

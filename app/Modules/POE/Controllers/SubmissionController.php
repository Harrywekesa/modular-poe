<?php

namespace App\Modules\POE\Controllers;

use App\Core\Controller;
use App\Modules\POE\Models\SubmissionModel;
use App\Models\AssessmentModel;
use App\Models\InstitutionModel;
use App\Models\AcademicModel;
use App\Models\UserModel;

class SubmissionController extends Controller
{
    private $model;

    public function __construct()
    {
        parent::__construct();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        $this->model = new SubmissionModel();
    }

    public function studentDashboard()
    {
        $role = $_SESSION['role'] ?? '';
        if ($role !== 'Student' && $role !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $studentId = $_SESSION['user_id'];
        $classes = $this->model->getStudentClasses($studentId);

        $this->view('student_dashboard', [
            'classes' => $classes,
            'title' => 'My POE'
        ]);
    }

    public function viewUnitHelper($classId)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role !== 'Student' && $role !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $studentId = $_SESSION['user_id'];
        
        // Enforce strict enrollment check
        if ($_SESSION['role'] === 'Student' && !$this->model->isStudentEnrolled($studentId, $classId)) {
            $_SESSION['flash_error'] = 'Access denied: You are not enrolled in this class.';
            $this->redirect('/poe/dashboard');
            return;
        }

        $units = $this->model->getStudentUnits($studentId, $classId);

        $academicModel = new AcademicModel();
        $class = $academicModel->getClassById($classId);

        $this->view('unit_list', [
            'class' => $class,
            'units' => $units,
            'title' => 'My Units - ' . $class['class_code']
        ]);
    }

    public function viewUnitPOE($unitId)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role !== 'Student' && $role !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $studentId = $_SESSION['user_id'];

        // Enforce strict unit enrollment check
        if ($_SESSION['role'] === 'Student' && !$this->model->isStudentEnrolledInUnit($studentId, $unitId)) {
            $_SESSION['flash_error'] = 'Access denied: You are not enrolled in the course taking this unit.';
            $this->redirect('/poe/dashboard');
            return;
        }

        $assModel = new AssessmentModel();
        $slots = $assModel->getAssessmentSlots($unitId);

        $submissions = $this->model->getSubmissionsForUnit($studentId, $unitId);
        $subMap = [];
        foreach ($submissions as $sub) {
            $subMap[$sub['assessment_slot_id']][] = $sub;
        }

        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($unitId);

        $this->view('unit_view', [
            'unit' => $unit,
            'slots' => $slots,
            'submissions' => $subMap,
            'title' => $unit['unit_code'] . ' - Evidence'
        ]);
    }

    public function upload()
    {
        $role = $_SESSION['role'] ?? '';
        if ($role !== 'Student' && $role !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $studentId = $_SESSION['user_id'];
        $slotId = $_POST['slot_id'] ?? null;
        $unitId = $_POST['unit_id'] ?? null;

        // Enforce strict unit enrollment check
        if ($_SESSION['role'] === 'Student' && !$this->model->isStudentEnrolledInUnit($studentId, $unitId)) {
            $_SESSION['flash_error'] = 'Access denied: You are not enrolled in the course taking this unit.';
            $this->redirect('/poe/dashboard');
            return;
        }

        if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] === UPLOAD_ERR_OK) {
            $targetDir = 'evidence/' . date('Y/m/d');
            $result = \App\Services\UploadService::handleUpload('evidence_file', $targetDir, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);

            if ($result['success']) {
                $this->model->submitEvidence($studentId, $slotId, $result['relative_path'], $result['extension']);

                $userModel = new UserModel();
                $student = $userModel->getUserById($studentId);

                $assModel = new AssessmentModel();
                $slot = $assModel->getSlotById($slotId);

                $instModel = new InstitutionModel();
                $unit = $instModel->getUnitById($unitId);

                $stName = $student['full_name'] ?? "Student $studentId";
                $uTitle = $unit['unit_title'] ?? "Unit $unitId";
                $sTitle = $slot['title'] ?? "Assessment $slotId";
                $ext = $result['extension'];

                \App\Core\Audit::log('Evidence Upload', "$stName uploaded a $ext for $sTitle of $uTitle");

                // Notify the allocated Trainer
                $trainer = $this->model->getTrainerForStudentUnit($studentId, $unitId);
                if ($trainer && !empty($trainer['email'])) {
                    $subject = "CBET POE: New Evidence Uploaded";
                    $message = "<p>Hello " . htmlspecialchars($trainer['full_name']) . ",</p>";
                    $message .= "<p>Student <strong>" . htmlspecialchars($stName) . "</strong> has uploaded new evidence for: </p>";
                    $message .= "<ul>";
                    $message .= "<li><strong>Unit:</strong> " . htmlspecialchars($uTitle) . "</li>";
                    $message .= "<li><strong>Assessment Slot:</strong> " . htmlspecialchars($sTitle) . "</li>";
                    $message .= "</ul>";
                    $message .= "<p>Please log in to your dashboard to review and grade this submission.</p>";
                    \App\Services\EmailService::send($trainer['email'], $subject, $message);
                }

                $_SESSION['flash_success'] = 'Evidence uploaded successfully.';
            } else {
                $_SESSION['flash_error'] = $result['error'];
            }
        } else {
            $_SESSION['flash_error'] = 'Error uploading file.';
        }

        $this->redirect('/poe/unit/' . $unitId);
    }

    public function viewEvidence($submissionId)
    {
        $sub = $this->model->getSubmissionDetails($submissionId);

        if (!$sub) {
            die("Evidence not found.");
        }

        // Strict RBAC boundary check
        if (!$this->checkSubmissionAccess($sub)) {
            $_SESSION['flash_error'] = 'Access denied: You do not have permission to view this evidence.';
            $this->redirect('/dashboard');
            return;
        }

        $isApproved = in_array($sub['status'], ['Approved', 'Verified']);

        if ($isApproved) {
            $reviews = $this->model->getReviewsForSubmission($submissionId);
            $instModel = new InstitutionModel();
            $inst = $instModel->getInstitutionDetails();

            $this->view('cover_sheet', [
                'submission' => $sub,
                'reviews' => $reviews,
                'inst' => $inst,
                'title' => 'Verified Evidence - ' . $sub['student_name']
            ]);
        } else {
            $this->redirect('/uploads/' . $sub['file_path']);
        }
    }

    private function checkSubmissionAccess($sub)
    {
        $role = $_SESSION['role'] ?? '';
        if ($role === 'Admin') {
            return true;
        }

        $studentId = $sub['student_user_id'];
        if ($role === 'Student') {
            return ($studentId == $_SESSION['user_id']);
        }

        if ($role === 'HOD') {
            $userModel = new UserModel();
            $myDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
            $studentDeptId = $userModel->getUserDepartment($studentId);
            return ($myDeptId && $studentDeptId && $myDeptId == $studentDeptId);
        }

        if ($role === 'Trainer') {
            $db = \App\Core\Database::getInstance();
            $chk = $db->query("
                SELECT 1 FROM enrollments ce
                JOIN unit_allocations ua ON ce.class_id = ua.class_id
                JOIN assessment_slots slot ON slot.id = ?
                WHERE ce.user_id = ? AND ua.trainer_user_id = ? AND ua.unit_id = slot.unit_id
                LIMIT 1
            ", [$sub['assessment_slot_id'], $studentId, $_SESSION['user_id']])->fetch();
            return !empty($chk);
        }

        if ($role === 'InternalVerifier') {
            // Check if verifier is allocated to this unit audit session
            $db = \App\Core\Database::getInstance();
            $chk = $db->query("
                SELECT 1 FROM audit_samples s
                JOIN audit_sessions ses ON s.audit_session_id = ses.id
                JOIN assessment_slots slot ON slot.id = ?
                WHERE s.student_user_id = ? AND ses.verifier_user_id = ? AND ses.unit_id = slot.unit_id
                LIMIT 1
            ", [$sub['assessment_slot_id'], $studentId, $_SESSION['user_id']])->fetch();
            return !empty($chk);
        }

        return false;
    }
}

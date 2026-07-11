<?php

namespace App\Modules\Verification\Controllers;

use App\Core\Controller;
use App\Modules\POE\Models\SubmissionModel;
use App\Models\InstitutionModel;
use App\Models\AssessmentModel;
use App\Models\AcademicModel;

class ReviewController extends Controller
{
    private $subModel;

    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Trainer' && $_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'InternalVerifier')) {
            $this->redirect('/login');
        }
        $this->subModel = new SubmissionModel();
    }

    public function reviewUnit($unitId, $classId)
    {
        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($unitId);

        $acadModel = new AcademicModel();
        $class = $acadModel->getClassById($classId);

        $students = $acadModel->getEnrolledStudents($classId);

        $assModel = new AssessmentModel();
        $slots = $assModel->getAssessmentSlots($unitId);

        $submissions = $this->subModel->getClassSubmissions($classId, $unitId);

        $matrix = [];
        foreach ($submissions as $s) {
            $matrix[$s['student_user_id']][$s['assessment_slot_id']] = $s;
        }

        $this->view('review/class_review', [
            'unit' => $unit,
            'class' => $class,
            'students' => $students,
            'slots' => $slots,
            'matrix' => $matrix,
            'title' => 'Review Evidence'
        ]);
    }

    private function getSafeRedirect($url)
    {
        $fallback = '/dashboard';
        if (empty($url)) {
            return $fallback;
        }
        if (preg_match('/^(https?:)?\/\//i', $url)) {
            return $fallback;
        }
        return '/' . ltrim($url, '/');
    }

    public function updateStatus()
    {
        $subId = $_POST['submission_id'];
        $status = $_POST['status'];
        $comments = $_POST['comments'];
        $redirect = $_POST['redirect_url'] ?? '';

        if ($subId && $status) {
            $reviewerId = $_SESSION['user_id'];
            $role = $_SESSION['role'];
            $this->subModel->updateSubmissionStatus($subId, $status, $reviewerId, $role, $comments);
            \App\Core\Audit::log('Assessment Graded', "Trainer graded Submission $subId as $status");
            
            // Notify the Student
            $sub = $this->subModel->getSubmissionDetails($subId);
            if ($sub && !empty($sub['student_email'])) {
                $subject = "CBET POE: Submission Status Updated";
                $message = "<p>Hello " . htmlspecialchars($sub['student_name']) . ",</p>";
                $message .= "<p>Your submission for <strong>" . htmlspecialchars($sub['unit_code'] . ' - ' . $sub['unit_title']) . "</strong> (Assessment: " . htmlspecialchars($sub['slot_title']) . ") has been marked as <strong>$status</strong> by the $role.</p>";
                if (!empty($comments)) {
                    $message .= "<p><strong>Reviewer Comments:</strong> " . htmlspecialchars($comments) . "</p>";
                }
                $message .= "<p>Log in to your student portal to view details.</p>";
                \App\Services\EmailService::send($sub['student_email'], $subject, $message);
            }

            $_SESSION['flash_success'] = 'Submission status updated.';
        }

        $this->redirect($this->getSafeRedirect($redirect));
    }

    public function updateVerification()
    {
        $subId = $_POST['submission_id'];
        $status = $_POST['status'];
        $redirect = $_POST['redirect_url'] ?? '';
        $reason = $_POST['cv_reason'] ?? '';

        if ($subId && $status) {
            $verifierId = $_SESSION['user_id'];
            $role = $_SESSION['role'];
            if ($role === 'InternalVerifier' || $role === 'Admin') {
                $this->subModel->updateVerificationStatus($subId, $status, $verifierId, $role, $reason);
                \App\Core\Audit::log('IV Verification', "IV marked Submission $subId as $status. Reason: $reason");
                $_SESSION['flash_success'] = "Verification status updated to $status.";
            }
        }

        $this->redirect($this->getSafeRedirect($redirect));
    }

    public function bulkUpdate()
    {
        $ids = $_POST['submission_ids'] ?? [];
        $action = $_POST['bulk_action'];
        $redirect = $_POST['redirect_url'] ?? '';

        if (!empty($ids) && ($action === 'Approve' || $action === 'Reject')) {
            $reviewerId = $_SESSION['user_id'];
            $role = $_SESSION['role'];
            $status = ($action === 'Approve') ? 'Approved' : 'Rejected';
            $comments = ($action === 'Approve') ? 'Bulk Approved' : 'Bulk Rejected';

            foreach ($ids as $id) {
                $this->subModel->updateSubmissionStatus($id, $status, $reviewerId, $role, $comments);
                
                // Notify the Student
                $sub = $this->subModel->getSubmissionDetails($id);
                if ($sub && !empty($sub['student_email'])) {
                    $subject = "CBET POE: Submission Status Updated";
                    $message = "<p>Hello " . htmlspecialchars($sub['student_name']) . ",</p>";
                    $message .= "<p>Your submission for <strong>" . htmlspecialchars($sub['unit_code'] . ' - ' . $sub['unit_title']) . "</strong> (Assessment: " . htmlspecialchars($sub['slot_title']) . ") has been marked as <strong>$status</strong> by the $role.</p>";
                    $message .= "<p>Log in to your student portal to view details.</p>";
                    \App\Services\EmailService::send($sub['student_email'], $subject, $message);
                }
            }
        }

        $this->redirect($this->getSafeRedirect($redirect));
    }
}

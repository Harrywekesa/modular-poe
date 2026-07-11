<?php

namespace App\Modules\Verification\Controllers;

use App\Core\Controller;
use App\Modules\Verification\Models\VerificationModel;
use App\Models\InstitutionModel;

class VerificationController extends Controller
{
    private $model;

    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'InternalVerifier' && $_SESSION['role'] !== 'Admin')) {
            $this->redirect('/login');
        }
        $this->model = new VerificationModel();
    }

    public function listItems($unitId, $classId)
    {
        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($unitId);

        $samples = $this->model->getSampleSubmissions($classId, $unitId);

        $this->view('verification/list', [
            'unit' => $unit,
            'samples' => $samples,
            'title' => 'Internal Verification'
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

    public function submitResult()
    {
        $subId = $_POST['submission_id'];
        $decision = $_POST['decision'];
        $comments = $_POST['comments'];
        $redirect = $_POST['redirect_url'] ?? '';

        $this->model->verifySubmission($subId, $_SESSION['user_id'], $decision, $comments);

        $this->redirect($this->getSafeRedirect($redirect));
    }

    public function submitResultAjax()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            exit;
        }

        $subId = $_POST['submission_id'] ?? null;
        $decision = $_POST['decision'] ?? null;
        $comments = $_POST['comments'] ?? '';

        if (!$subId || !$decision) {
            echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
            exit;
        }

        $this->model->verifySubmission($subId, $_SESSION['user_id'], $decision, $comments);

        // Notify Student
        $subModel = new \App\Modules\POE\Models\SubmissionModel();
        $sub = $subModel->getSubmissionDetails($subId);
        if ($sub && !empty($sub['student_email'])) {
            $statusLabel = ($decision === 'Accept') ? 'Verified' : 'Rejected by Internal Verifier';
            $subject = "CBET POE: Verification Result";
            $message = "<p>Hello " . htmlspecialchars($sub['student_name']) . ",</p>";
            $message .= "<p>Your submission for <strong>" . htmlspecialchars($sub['unit_code'] . ' - ' . $sub['unit_title']) . "</strong> has been reviewed by the Internal Verifier and marked as <strong>$statusLabel</strong>.</p>";
            if (!empty($comments)) {
                $message .= "<p><strong>Verifier Comments:</strong> " . htmlspecialchars($comments) . "</p>";
            }
            $message .= "<p>Please log in to your student portal to review details.</p>";
            \App\Services\EmailService::send($sub['student_email'], $subject, $message);
        }

        echo json_encode(['success' => true]);
        exit;
    }

    public function bulkVerifyAjax()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            exit;
        }

        $subIds = $_POST['submission_ids'] ?? [];
        $decision = $_POST['decision'] ?? 'Accept';
        $comments = $_POST['comments'] ?? 'Bulk Verified';

        if (empty($subIds)) {
            echo json_encode(['success' => false, 'error' => 'No items selected']);
            exit;
        }

        $subModel = new \App\Modules\POE\Models\SubmissionModel();
        foreach ($subIds as $subId) {
            $this->model->verifySubmission($subId, $_SESSION['user_id'], $decision, $comments);

            // Notify Student
            $sub = $subModel->getSubmissionDetails($subId);
            if ($sub && !empty($sub['student_email'])) {
                $statusLabel = ($decision === 'Accept') ? 'Verified' : 'Rejected by Internal Verifier';
                $subject = "CBET POE: Verification Result";
                $message = "<p>Hello " . htmlspecialchars($sub['student_name']) . ",</p>";
                $message .= "<p>Your submission for <strong>" . htmlspecialchars($sub['unit_code'] . ' - ' . $sub['unit_title']) . "</strong> has been reviewed by the Internal Verifier and marked as <strong>$statusLabel</strong>.</p>";
                $message .= "<p>Please log in to your student portal to review details.</p>";
                \App\Services\EmailService::send($sub['student_email'], $subject, $message);
            }
        }

        echo json_encode(['success' => true]);
        exit;
    }
}

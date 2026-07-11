<?php

namespace App\Modules\POE\Controllers;

use App\Core\Controller;
use App\Modules\POE\Models\ProfessionalDocModel;
use App\Models\AcademicModel;
use App\Models\InstitutionModel;
use App\Models\UserModel;

class ProfessionalDocController extends Controller
{
    private $model;

    public function __construct()
    {
        parent::__construct();
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        $this->model = new ProfessionalDocModel();
    }

    public function uploadView()
    {
        $classId = $_GET['class_id'] ?? null;
        $unitId = $_GET['unit_id'] ?? null;

        if (!$classId || !$unitId) {
            $trainerId = $_SESSION['user_id'];
            $db = \App\Core\Database::getInstance();
            $allocations = $db->query("
                SELECT DISTINCT c.id as class_id, c.class_code, u.id as unit_id, u.unit_code, u.unit_title
                FROM unit_allocations ua
                JOIN classes c ON ua.class_id = c.id
                JOIN units u ON ua.unit_id = u.id
                WHERE ua.trainer_user_id = ?
                ORDER BY c.class_code, u.unit_code
            ", [$trainerId])->fetchAll();

            $this->view('documents/upload_select', [
                'allocations' => $allocations,
                'title' => 'Select Unit & Class for Upload'
            ]);
            return;
        }

        $acadModel = new AcademicModel();
        $class = $acadModel->getClassById($classId);
        $instModel = new InstitutionModel();
        $unit = $instModel->getUnitById($unitId);

        $docs = $this->model->getDocsByUnitClass($unitId, $classId);

        $this->view('documents/upload', [
            'class' => $class,
            'unit' => $unit,
            'docs' => $docs,
            'title' => 'Professional Documents'
        ]);
    }

    public function upload()
    {
        $classId = $_POST['class_id'];
        $unitId = $_POST['unit_id'];
        $type = $_POST['type'];

        // Prevent duplicate uploads of the same type for this unit/class context
        $existing = $this->model->getDocsByUnitClass($unitId, $classId);
        foreach ($existing as $d) {
            if ($d['type'] === $type) {
                $_SESSION['flash_error'] = "Document type '$type' has already been uploaded for this unit and class.";
                $this->redirect("/documents/upload?class_id=$classId&unit_id=$unitId");
                return;
            }
        }

        if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['doc_file']['name'], PATHINFO_EXTENSION));
            $newFileName = 'DOC_' . $classId . '_' . $unitId . '_' . time() . '.' . $ext;
            $uploadDir = UPLOAD_DIR . 'docs/';

            if (!file_exists($uploadDir))
                mkdir($uploadDir, 0777, true);

            if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $uploadDir . $newFileName)) {
                $this->model->submitDoc($_SESSION['user_id'], $unitId, $classId, $type, $newFileName);
                \App\Core\Audit::log('Prof Doc Upload', "Trainer uploaded $type for Unit $unitId, Class $classId");
                $_SESSION['flash_success'] = "Document ($type) uploaded successfully.";
            } else {
                $_SESSION['flash_error'] = "Failed to save file.";
            }
        }
        $this->redirect("/documents/upload?class_id=$classId&unit_id=$unitId");
    }

    public function review()
    {
        if ($_SESSION['role'] !== 'HOD' && $_SESSION['role'] !== 'Admin') {
            $this->redirect('/dashboard');
        }

        $userModel = new UserModel();
        $deptId = $userModel->getUserDepartment($_SESSION['user_id']);

        if (!$deptId) {
            $_SESSION['flash_error'] = "You are not assigned to a department.";
            $this->redirect('/dashboard');
        }

        $pending = $this->model->getPendingDocsForDept($deptId);
        $history = $this->model->getDocHistoryForDept($deptId);

        $this->view('documents/review', [
            'pending' => $pending,
            'history' => $history,
            'title' => 'Review Professional Documents'
        ]);
    }

    public function updateStatus()
    {
        if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'HOD' && $_SESSION['role'] !== 'Admin')) {
            $_SESSION['flash_error'] = 'Access denied: HOD or Admin privileges required.';
            $this->redirect('/dashboard');
            return;
        }

        $id = $_POST['doc_id'] ?? null;
        $status = $_POST['status'] ?? '';
        $comments = $_POST['comments'] ?? '';
        $reviewerId = $_SESSION['user_id'];

        $doc = $this->model->getDocDetailsWithApprover($id);
        if (!$doc) {
            $_SESSION['flash_error'] = "Document not found.";
            $this->redirect('/documents/review');
            return;
        }

        // Departmental validation for HODs
        if ($_SESSION['role'] === 'HOD') {
            $userModel = new UserModel();
            $myDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
            
            // Get doc class course and department
            $acadModel = new AcademicModel();
            $class = $acadModel->getClassById($doc['class_id']);
            if ($class) {
                $instModel = new InstitutionModel();
                $course = $instModel->getCourseById($class['course_id']);
                if (!$course || $course['department_id'] != $myDeptId) {
                    $_SESSION['flash_error'] = "Unauthorized: This document belongs to another department.";
                    $this->redirect('/dashboard');
                    return;
                }
            }
        }

        $this->model->updateStatus($id, $status, $comments, $reviewerId);
        \App\Core\Audit::log('Prof Doc Reviewed', "Reviewer marked Doc $id as $status");
        $_SESSION['flash_success'] = "Document marked as $status.";
        $this->redirect('/documents/review');
    }

    public function viewCertificate($id)
    {
        $doc = $this->model->getDocDetailsWithApprover($id);

        if (!$doc || $doc['status'] !== 'Approved') {
            if ($doc) {
                $this->redirect('/uploads/docs/' . $doc['file_path']);
            } else {
                die("Document not found.");
            }
        }

        $instModel = new InstitutionModel();
        $inst = $instModel->getInstitutionDetails();

        $this->view('documents/doc_cover_sheet', [
            'doc' => $doc,
            'inst' => $inst
        ]);
    }

    public function reupload()
    {
        $docId = $_POST['doc_id'];
        $classId = $_POST['class_id'];
        $unitId = $_POST['unit_id'];

        // Security check: Ensure doc is not approved
        $doc = $this->model->getDocDetailsWithApprover($docId);
        if (!$doc) {
            $_SESSION['flash_error'] = "Document not found.";
            $this->redirect("/documents/upload?class_id=$classId&unit_id=$unitId");
            return;
        }

        if ($doc['status'] === 'Approved') {
            $_SESSION['flash_error'] = "Approved documents cannot be modified or re-uploaded.";
            $this->redirect("/documents/upload?class_id=$classId&unit_id=$unitId");
            return;
        }

        if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['doc_file']['name'], PATHINFO_EXTENSION));
            $newFileName = 'DOC_' . $classId . '_' . $unitId . '_' . time() . '.' . $ext;
            $uploadDir = UPLOAD_DIR . 'docs/';

            if (!file_exists($uploadDir))
                mkdir($uploadDir, 0777, true);

            if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $uploadDir . $newFileName)) {
                $this->model->reuploadDoc($docId, $newFileName);
                \App\Core\Audit::log('Prof Doc Re-uploaded', "Trainer re-uploaded {$doc['type']} for Unit $unitId, Class $classId");
                $_SESSION['flash_success'] = "Document ({$doc['type']}) re-uploaded successfully.";
            } else {
                $_SESSION['flash_error'] = "Failed to save file.";
            }
        }
        $this->redirect("/documents/upload?class_id=$classId&unit_id=$unitId");
    }
}

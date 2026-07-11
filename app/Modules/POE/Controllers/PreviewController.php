<?php

namespace App\Modules\POE\Controllers;

use App\Core\Controller;
use App\Models\AssessmentModel;
use App\Modules\POE\Models\SubmissionModel;

class PreviewController extends Controller
{
    /**
     * Helper to validate a file path and support falling back to legacy uploads.
     * Prevents directory traversal attacks.
     *
     * @param string $file Relative file path
     * @return string|null Absolute validated path or null if not found
     */
    private function getValidatedPath($file)
    {
        $localBase = realpath(UPLOAD_DIR);
        if ($localBase) {
            $rawPath = $localBase . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
            $path = realpath($rawPath);
            if ($path && str_starts_with($path, $localBase) && file_exists($path)) {
                return $path;
            }
        }

        // Fallback to legacy parent uploads directory
        $legacyBase = realpath(__DIR__ . '/../../../../../public/uploads/');
        if ($legacyBase) {
            $rawPath = $legacyBase . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
            $path = realpath($rawPath);
            if ($path && str_starts_with($path, $legacyBase) && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public function assessment($id)
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $model = new AssessmentModel();
        $slot = $model->getSlotById($id);

        if (!$slot || empty($slot['file_path'])) {
            echo "File not found.";
            return;
        }

        $fileUrl = APP_URL . '/uploads/assessments/' . $slot['file_path'];
        $ext = strtolower(pathinfo($slot['file_path'], PATHINFO_EXTENSION));

        $this->view('common/preview', [
            'title' => 'Preview: ' . $slot['title'],
            'fileUrl' => $fileUrl,
            'fileType' => $ext,
            'downloadUrl' => $fileUrl
        ]);
    }

    public function submission($id)
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $model = new SubmissionModel();
        $sub = $model->getSubmissionById($id);

        if (!$sub || empty($sub['file_path'])) {
            echo "File not found.";
            return;
        }

        $fileUrl = APP_URL . '/preview/serve?type=submission&id=' . $id;
        $ext = strtolower(pathinfo($sub['file_path'], PATHINFO_EXTENSION));

        $this->view('common/preview', [
            'title' => 'Evidence Preview',
            'fileUrl' => $fileUrl,
            'fileType' => $ext,
            'downloadUrl' => $fileUrl
        ]);
    }

    public function download()
    {
        $file = $_GET['file'] ?? '';
        if (!$file) {
            die('Invalid file');
        }

        $path = $this->getValidatedPath($file);
        if ($path) {
            $mime = mime_content_type($path);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $mime = 'application/pdf';
            } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'svg'])) {
                $mime = 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
            }
            
            header("Content-Type: $mime");
            header("Content-Disposition: inline; filename=\"" . basename($path) . "\"");
            readfile($path);
            exit;
        }
        die('File not found or access denied.');
    }

    public function serve()
    {
        $type = $_GET['type'] ?? '';
        $id = $_GET['id'] ?? '';

        $path = '';
        if ($type === 'submission') {
            $model = new SubmissionModel();
            $sub = $model->getSubmissionById($id);
            if ($sub && !empty($sub['file_path'])) {
                $path = $this->getValidatedPath($sub['file_path']);
            }
        }

        if ($path && file_exists($path)) {
            $mime = mime_content_type($path);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $mime = 'application/pdf';
            } elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'svg'])) {
                $mime = 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
            }
            
            header("Content-Type: $mime");
            header("Content-Disposition: inline; filename=\"" . basename($path) . "\"");
            readfile($path);
            exit;
        }
        die('File not found.');
    }

    public function document()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $file = $_GET['file'] ?? '';
        if (!$file) {
            die('Invalid file');
        }

        $path = $this->getValidatedPath($file);
        if ($path) {
            $fileUrl = APP_URL . '/preview/download?file=' . urlencode($file);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            $this->view('common/preview', [
                'title' => 'Document Preview',
                'fileUrl' => $fileUrl,
                'fileType' => $ext,
                'downloadUrl' => $fileUrl
            ]);
            return;
        }
        die('File not found or access denied.');
    }
}

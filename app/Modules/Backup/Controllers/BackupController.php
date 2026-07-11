<?php

namespace App\Modules\Backup\Controllers;

use App\Core\Controller;
use App\Core\Database;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use Exception;

class BackupController extends Controller
{
    private $backupDir;

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        if ($_SESSION['role'] !== 'Admin') {
            $this->redirect('/dashboard');
        }
        $this->backupDir = __DIR__ . '/../../../../storage/backups';
        if (!file_exists($this->backupDir)) {
            mkdir($this->backupDir, 0777, true);
        }
    }

    public function index()
    {
        $files = [];
        if (file_exists($this->backupDir)) {
            $rawFiles = glob($this->backupDir . '/*.zip');
            foreach ($rawFiles as $file) {
                $files[] = [
                    'name' => basename($file),
                    'size' => $this->formatBytes(filesize($file)),
                    'created_at' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
        }

        usort($files, function($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        $db = Database::getInstance();
        $dbName = DB_NAME;
        $dbSize = 0;
        try {
            $tables = $db->query("SELECT table_name, data_length, index_length FROM information_schema.tables WHERE table_schema = ?", [$dbName])->fetchAll();
            foreach ($tables as $t) {
                $dbSize += $t['data_length'] + $t['index_length'];
            }
        } catch (Exception $e) {}

        $uploadsDir = __DIR__ . '/../../../../public/uploads';
        $uploadsSize = $this->getDirSize($uploadsDir);

        $this->view('settings/backup', [
            'files' => $files,
            'db_name' => $dbName,
            'db_size' => $this->formatBytes($dbSize),
            'uploads_size' => $this->formatBytes($uploadsSize),
            'title' => 'System Backups'
        ]);
    }

    public function generate()
    {
        if (!class_exists('ZipArchive')) {
            $_SESSION['flash_error'] = 'ZipArchive extension is not enabled in your PHP configuration. Please contact your host.';
            $this->redirect('/settings/backup');
        }

        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $this->backupDir . "/backup_" . $timestamp . ".zip";

        try {
            $sqlContent = $this->generateSqlDump();

            $zip = new ZipArchive();
            if ($zip->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new Exception("Could not create ZIP file.");
            }

            $zip->addFromString('database_backup.sql', $sqlContent);

            $uploadsDir = realpath(__DIR__ . '/../../../../public/uploads');
            if ($uploadsDir && file_exists($uploadsDir)) {
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($uploadsDir),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $name => $file) {
                    if (!$file->isDir()) {
                        $filePath = $file->getRealPath();
                        $relativePath = 'uploads/' . substr($filePath, strlen($uploadsDir) + 1);
                        $zip->addFile($filePath, $relativePath);
                    }
                }
            }

            $zip->close();

            \App\Core\Audit::log('Backup Created', "Generated system backup: " . basename($backupFile));
            $_SESSION['flash_success'] = 'System backup generated successfully.';

        } catch (Exception $e) {
            if (file_exists($backupFile)) {
                unlink($backupFile);
            }
            $_SESSION['flash_error'] = 'Backup generation failed: ' . $e->getMessage();
        }

        $this->redirect('/settings/backup');
    }

    public function download($file)
    {
        $file = basename($file);
        $filePath = $this->backupDir . '/' . $file;

        if (file_exists($filePath) && str_ends_with($file, '.zip')) {
            \App\Core\Audit::log('Backup Downloaded', "Downloaded backup: " . $file);

            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $file . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            
            if (ob_get_level()) {
                ob_end_clean();
            }
            readfile($filePath);
            exit;
        } else {
            $_SESSION['flash_error'] = 'Backup file not found or invalid.';
            $this->redirect('/settings/backup');
        }
    }

    public function delete($file)
    {
        $file = basename($file);
        $filePath = $this->backupDir . '/' . $file;

        if (file_exists($filePath) && str_ends_with($file, '.zip')) {
            unlink($filePath);
            \App\Core\Audit::log('Backup Deleted', "Deleted backup: " . $file);
            $_SESSION['flash_success'] = 'Backup file deleted successfully.';
        } else {
            $_SESSION['flash_error'] = 'Backup file not found or invalid.';
        }
        $this->redirect('/settings/backup');
    }

    private function generateSqlDump()
    {
        $db = Database::getInstance();
        $pdo = $db->getConnection();

        $sql = "-- CBET POE System Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        $tablesQuery = $pdo->query("SHOW TABLES");
        $tables = $tablesQuery->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $createTableQuery = $pdo->query("SHOW CREATE TABLE `$table`");
            $createTable = $createTableQuery->fetch();
            
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= $createTable['Create Table'] . ";\n\n";

            $rowsQuery = $pdo->query("SELECT * FROM `$table`");
            $rows = $rowsQuery->fetchAll(\PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                $sql .= "-- Dumping data for table `$table`\n";
                foreach ($rows as $row) {
                    $keys = array_map(function($key) {
                        return "`$key`";
                    }, array_keys($row));

                    $values = array_map(function($value) use ($pdo) {
                        if ($value === null) {
                            return 'NULL';
                        }
                        return $pdo->quote($value);
                    }, array_values($row));

                    $sql .= "INSERT INTO `$table` (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $values) . ");\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $sql;
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private function getDirSize($dir)
    {
        $size = 0;
        if (file_exists($dir)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        }
        return $size;
    }
}

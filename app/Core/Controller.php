<?php

namespace App\Core;

class Controller
{
    protected $db;

    public function __construct()
    {
        // Basic constructor
    }

    protected function ensureAuthenticated()
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: " . APP_URL . "/login");
            exit;
        }
    }

    protected function view($view, $data = [])
    {
        extract($data);
        
        // 1. Try to find the view under the core app/Views/ folder first
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';
        
        // 2. If it's not found in core, check if a Module controller is calling it
        if (!file_exists($viewFile)) {
            $calledClass = get_called_class();
            if (preg_match('/^App\\\\Modules\\\\([^\\\\]+)/', $calledClass, $matches)) {
                $moduleName = $matches[1];
                $viewFile = __DIR__ . '/../Modules/' . $moduleName . '/Views/' . $view . '.php';
            }
        }
        
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die("View does not exist: " . $view);
        }
    }

    protected function redirect($url)
    {
        header("Location: " . APP_URL . $url);
        exit;
    }

    protected function redirectBack()
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
        $path = str_replace(APP_URL, '', $referer);
        if (empty($path)) {
            $path = '/dashboard';
        }
        $this->redirect($path);
    }
}

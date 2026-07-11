<?php

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function component($_component_name, $_component_props = []) {
    extract($_component_props);
    ob_start();
    require __DIR__ . "/../app/Views/components/{$_component_name}.php";
    return ob_get_clean();
}

require_once __DIR__ . '/../config/config.php';

// Simple Namespace Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Session Inactivity Timeout Checker
if (isset($_SESSION['user_id'])) {
    $timeoutLimit = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 3600;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeoutLimit)) {
        $userEmail = $_SESSION['email'] ?? 'Unknown';
        
        try {
            \App\Core\Audit::log('Logout', "Session timed out due to inactivity for user: $userEmail");
        } catch (\Exception $e) {
            // Fallback in case DB is not initialized yet
        }
        
        session_unset();
        $_SESSION['flash_error'] = 'Your session has expired due to inactivity. Please login again.';
        
        header("Location: " . APP_URL . "/login");
        exit;
    }
    $_SESSION['last_activity'] = time();
}

use App\Core\Router;
use App\Core\ModuleManager;

$router = new Router();

// Load modules dynamically (Registers active routes)
ModuleManager::loadModules($router);

// -- Define Core Platform Routes --
$router->get('/', 'HomeController', 'index');
$router->get('/login', 'AuthController', 'login');
$router->post('/login', 'AuthController', 'loginPost');
$router->get('/logout', 'AuthController', 'logout');
$router->get('/change-password', 'AuthController', 'changePassword');
$router->post('/change-password', 'AuthController', 'changePasswordPost');
$router->get('/session-ping', 'AuthController', 'ping');

// Dashboard Landing
$router->get('/dashboard', 'DashboardController', 'index');

// Institution Management
$router->get('/institution', 'InstitutionController', 'index');
$router->post('/institution/update', 'InstitutionController', 'updateDetails');
$router->post('/institution/department', 'InstitutionController', 'storeDepartment');
$router->post('/institution/department/delete', 'InstitutionController', 'deleteDepartment');
$router->get('/institution/department/{id}', 'InstitutionController', 'viewDepartment');
$router->post('/institution/course', 'InstitutionController', 'storeCourse');
$router->get('/institution/course/edit/{id}', 'InstitutionController', 'editCourse');
$router->post('/institution/course/update', 'InstitutionController', 'updateCourse');
$router->get('/institution/course/{id}', 'InstitutionController', 'viewCourse');
$router->post('/institution/unit', 'InstitutionController', 'storeUnit');
$router->get('/institution/unit/edit/{id}', 'InstitutionController', 'editUnit');
$router->post('/institution/unit/update', 'InstitutionController', 'updateUnit');
$router->post('/institution/import', 'InstitutionController', 'previewImport');
$router->post('/institution/import/commit', 'InstitutionController', 'commitImport');
$router->get('/institution/template/{type}', 'InstitutionController', 'downloadTemplate');

// Academic Management (Cohorts/Classes)
$router->get('/academic', 'AcademicController', 'index');
$router->get('/academic/classes/search', 'AcademicController', 'searchClasses');
$router->post('/academic/cohort', 'AcademicController', 'storeCohort');
$router->get('/academic/cohort/{id}', 'AcademicController', 'viewCohort');
$router->post('/academic/cohort/close/{id}', 'AcademicController', 'closeCohort');
$router->post('/academic/class', 'AcademicController', 'storeClass');
$router->get('/academic/class/{id}', 'AcademicController', 'viewClass');
$router->post('/academic/enroll', 'AcademicController', 'enrollStudent');
$router->post('/academic/allocate', 'AcademicController', 'allocateUnit');
$router->post('/academic/import_enrollment', 'AcademicController', 'previewEnrollment');
$router->post('/academic/enrollment/commit', 'AcademicController', 'commitEnrollment');
$router->get('/academic/template/enrollment', 'AcademicController', 'downloadEnrollmentTemplate');

// Topic Management
$router->get('/unit/topics/{id}', 'TopicController', 'manage');
$router->post('/topic/add', 'TopicController', 'add');
$router->post('/topic/delete/{id}', 'TopicController', 'delete');
$router->post('/unit/update_level', 'TopicController', 'update_level');

// Profile
$router->get('/profile', 'ProfileController', 'index');
$router->post('/profile/update', 'ProfileController', 'update');

// User Management
$router->get('/users', 'UserController', 'index');
$router->get('/users/search', 'UserController', 'searchUsers');
$router->post('/users/store', 'UserController', 'store');
$router->get('/users/edit/{id}', 'UserController', 'edit');
$router->post('/users/update', 'UserController', 'update');
$router->get('/users/import', 'UserController', 'importView');
$router->get('/users/template', 'UserController', 'downloadTemplate');
$router->post('/users/import', 'UserController', 'previewImport');
$router->post('/users/import/commit', 'UserController', 'commitImport');
$router->post('/users/suspend', 'UserController', 'suspend');
$router->get('/users/activate/{id}', 'UserController', 'activate');
$router->get('/users/delete/{id}', 'UserController', 'delete');
$router->get('/users/permissions/{id}', 'UserController', 'permissions');
$router->post('/users/permissions/grant', 'UserController', 'grantPermission');
$router->post('/users/permissions/revoke', 'UserController', 'revokePermission');

// Dispatch request
$uri = $_SERVER['REQUEST_URI'];
$router->dispatch($uri);

<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;

class UserController extends Controller
{
    private $model;

    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'HOD')) {
            $this->redirect('/login');
        }
        $this->model = new UserModel();
    }

    private function checkAdmin()
    {
        if ($_SESSION['role'] !== 'Admin') {
            $_SESSION['flash_error'] = 'Access denied: Admin privileges required.';
            $this->redirect('/dashboard');
        }
    }

    public function index()
    {
        if ($_SESSION['role'] === 'HOD') {
            $deptId = $this->model->getUserDepartment($_SESSION['user_id']);
            if ($deptId) {
                // Fetch Detailed Lists for HOD View
                $team_trainers = $this->model->getTrainersWithAllocations($deptId);
                $team_students = $this->model->getStudentsInDeptClasses($deptId);

                // Keep generic list as fallback or for "All" tab if needed, 
                // but usually HOD wants the detailed view.
                $users = $this->model->getUsersByDepartment($deptId);
            } else {
                $users = [];
                $team_trainers = [];
                $team_students = [];
            }
        } else {
            $users = $this->model->getAllUsers();
            $team_trainers = []; // Admin doesn't get this view by default yet
            $team_students = [];
        }

        $roles = $this->model->getAllRoles();

        $classes = (new \App\Models\AcademicModel())->getAllClasses();

        $this->view('users/index', [
            'users' => $users,
            'roles' => $roles,
            'classes' => $classes,
            'team_trainers' => $team_trainers ?? [],
            'team_students' => $team_students ?? [],
            'title' => 'User Management'
        ]);
    }

    public function store()
    {
        $this->checkAdmin();
        $name = $_POST['full_name'];
        $email = $_POST['email'];
        $identifier = $_POST['identifier'];
        $roleId = $_POST['role_id'];
        $password = $_POST['password'];
        $deptId = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        $classId = !empty($_POST['class_id']) ? $_POST['class_id'] : null;

        // Basic Validation
        if ($email && $roleId && $password) {
            try {
                $this->model->createUser($name, $email, $roleId, $password, $identifier, $deptId);

                // Enroll if class selected (and role is Student? Assuming logic holds)
                if ($classId) {
                    $academicModel = new \App\Models\AcademicModel();
                    $userId = $academicModel->getUserIdByEmail($email);
                    if ($userId) {
                        $academicModel->enrollStudent($classId, $userId);
                        \App\Core\Audit::log('User Enrolled', "Enrolled user $email in Class ID $classId");
                    }
                }

                \App\Core\Audit::log('User Created', "Created user $email ($name)");
                $_SESSION['flash_success'] = 'User created successfully.';
            } catch (\Exception $e) {
                $_SESSION['flash_error'] = 'Error creating user: ' . $e->getMessage();
            }
        }
        $this->redirect('/users');
    }

    public function importView()
    {
        $this->checkAdmin();
        $this->view('users/import', ['title' => 'Import Users']);
    }

    public function downloadTemplate()
    {
        if (ob_get_level())
            ob_end_clean();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="users_template.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Full Name', 'Email', 'Role', 'Identifier', 'Phone', 'Department', 'Class Code']);
        fputcsv($output, ['John Doe', 'john@example.com', 'Student', 'ST/001/24', '0712345678', 'ICT Department', 'ICT-JAN-24']);
        fputcsv($output, ['Jane Staff', 'jane@example.com', 'Trainer', 'PF-12345', '0722000000', 'Electrical Department', '']);
        fclose($output);
        exit;
    }

    public function previewImport()
    {
        $this->checkAdmin();
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($tmpName, 'r');

            // Skip header
            fgetcsv($handle);

            // Fetch Reference Data
            $roles = $this->model->getAllRoles();
            $roleMap = [];
            foreach ($roles as $r) {
                $roleMap[strtolower($r['name'])] = $r['id'];
            }

            $departments = (new \App\Models\InstitutionModel())->getAllDepartments();
            $deptMap = [];
            foreach ($departments as $d) {
                $deptMap[strtolower($d['name'])] = $d['id'];
            }

            $academicModel = new \App\Models\AcademicModel();
            $classes = $academicModel->getAllClasses();
            $classMap = [];
            foreach ($classes as $c) {
                $classMap[strtoupper($c['class_code'])] = $c['id'];
            }

            $validRows = [];

            while (($data = fgetcsv($handle)) !== FALSE) {
                // Map: Name, Email, Role, Identifier, Phone, Department, Class Code
                $name = $data[0] ?? '';
                $email = $data[1] ?? '';
                $roleName = strtolower(trim($data[2] ?? ''));
                $identifier = $data[3] ?? null;
                $phone = $data[4] ?? null;
                $deptName = strtolower(trim($data[5] ?? ''));
                $classCode = strtoupper(trim($data[6] ?? ''));

                if ($name && $email && isset($roleMap[$roleName])) {
                    $row = [
                        'name' => $name,
                        'email' => $email,
                        'role_id' => $roleMap[$roleName],
                        'role_name' => ucwords($roleName),
                        'identifier' => $identifier,
                        'phone' => $phone,
                        'dept_id' => $deptMap[$deptName] ?? null,
                        'dept_name' => $deptName ? ucwords($deptName) : '-',
                        'class_id' => $classMap[$classCode] ?? null,
                        'class_code' => $classCode ?: '-'
                    ];
                    $validRows[] = $row;
                }
            }
            fclose($handle);

            // Store in Session
            $_SESSION['user_import_data'] = $validRows;

            $this->view('users/import_preview', [
                'valid_rows' => $validRows
            ]);

        } else {
            $_SESSION['flash_error'] = "File upload failed.";
            $this->redirect('/users');
        }
    }

    public function commitImport()
    {
        $this->checkAdmin();
        if (!isset($_SESSION['user_import_data']) || empty($_SESSION['user_import_data'])) {
            $_SESSION['flash_error'] = "No data to import.";
            $this->redirect('/users');
        }

        $rows = $_SESSION['user_import_data'];
        $count = 0;
        $errors = 0;
        $academicModel = new \App\Models\AcademicModel();

        $db = \App\Core\Database::getInstance();
        $pdo = $db->getConnection();

        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                try {
                    // Create User
                    $this->model->createUser($row['name'], $row['email'], $row['role_id'], 'cbet1234', $row['identifier'], $row['dept_id']);
                    $count++;

                    // Enroll if Class ID exists
                    if ($row['class_id']) {
                        $userId = $academicModel->getUserIdByEmail($row['email']);
                        if ($userId) {
                            $academicModel->enrollStudent($row['class_id'], $userId);
                        }
                    }
                } catch (\Exception $e) {
                    $errors++;
                }
            }
            $pdo->commit();
        } catch (\Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Bulk import transaction failed: " . $e->getMessage();
            $this->redirect('/users');
        }

        unset($_SESSION['user_import_data']);

        if ($count > 0) {
            \App\Core\Audit::log('Bulk User Import', "Imported $count users.");
            $_SESSION['flash_success'] = "Imported $count users successfully." . ($errors > 0 ? " ($errors skipped)" : "");
        } else {
            $_SESSION['flash_error'] = "No users imported.";
        }

        $this->redirect('/users');
    }

    public function edit($id)
    {
        $this->checkAdmin();
        $user = $this->model->getUserById($id);
        $roles = $this->model->getAllRoles();

        $departments = (new \App\Models\InstitutionModel())->getAllDepartments();

        $classes = (new \App\Models\AcademicModel())->getAllClasses();

        $this->view('users/edit', [
            'user' => $user,
            'roles' => $roles,
            'departments' => $departments,
            'classes' => $classes,
            'title' => 'Edit User'
        ]);
    }

    public function update()
    {
        $this->checkAdmin();
        $id = $_POST['id'];
        $name = $_POST['full_name'];
        $email = $_POST['email'];
        $identifier = $_POST['identifier'];
        $roleId = $_POST['role_id'];
        $deptId = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        $classId = !empty($_POST['class_id']) ? $_POST['class_id'] : null;

        $password = !empty($_POST['password']) ? $_POST['password'] : null;
        $forceChange = isset($_POST['force_change']) ? 1 : 0;

        if ($id && $name && $email) {
            try {
                $oldUser = $this->model->getUserById($id);

                $this->model->updateUser($id, $name, $email, $roleId, $identifier, $password, $forceChange, $deptId);

                $newUser = $this->model->getUserById($id);

                if ($classId) {
                    (new \App\Models\AcademicModel())->enrollStudent($classId, $id);
                    \App\Core\Audit::log('User Enrolled', "Enrolled user $id in Class ID $classId via Edit");
                }

                $changes = [];
                if ($oldUser['full_name'] !== $newUser['full_name']) {
                    $changes[] = "Name changed from '{$oldUser['full_name']}' to '{$newUser['full_name']}'";
                }
                if ($oldUser['email'] !== $newUser['email']) {
                    $changes[] = "Email changed from '{$oldUser['email']}' to '{$newUser['email']}'";
                }
                if ($oldUser['role_id'] != $newUser['role_id']) {
                    $changes[] = "Role changed from '{$oldUser['role_name']}' to '{$newUser['role_name']}'";
                }
                if ($oldUser['identifier'] !== $newUser['identifier']) {
                    $oldIdent = $oldUser['identifier'] ?? 'None';
                    $newIdent = $newUser['identifier'] ?? 'None';
                    $changes[] = "Identifier changed from '{$oldIdent}' to '{$newIdent}'";
                }
                if ($oldUser['department_id'] != $newUser['department_id']) {
                    $instModel = new \App\Models\InstitutionModel();
                    $oldDept = $oldUser['department_id'] ? ($instModel->getDepartmentById($oldUser['department_id'])['name'] ?? $oldUser['department_id']) : 'None';
                    $newDept = $newUser['department_id'] ? ($instModel->getDepartmentById($newUser['department_id'])['name'] ?? $newUser['department_id']) : 'None';
                    $changes[] = "Department changed from '{$oldDept}' to '{$newDept}'";
                }
                if ($oldUser['must_change_password'] != $newUser['must_change_password']) {
                    $oldForce = $oldUser['must_change_password'] ? 'Yes' : 'No';
                    $newForce = $newUser['must_change_password'] ? 'Yes' : 'No';
                    $changes[] = "Force password change changed from '{$oldForce}' to '{$newForce}'";
                }
                if ($password) {
                    $changes[] = "Password updated";
                }

                $changeStr = !empty($changes) ? ". Changes: " . implode(', ', $changes) : " (No changes detected)";
                \App\Core\Audit::log('User Update', "Updated user details for ID $id ($email)" . $changeStr);
                $_SESSION['flash_success'] = 'User details updated successfully.';
            } catch (\Exception $e) {
                $_SESSION['flash_error'] = 'Error updating user: ' . $e->getMessage();
            }
        }
        $this->redirect('/users');
    }

    public function suspend()
    {
        $this->checkAdmin();
        $id = $_POST['user_id'];
        $reason = $_POST['reason'];
        if ($id && $reason) {
            $user = $this->model->getUserById($id);
            $userInfo = $user ? "{$user['full_name']} ({$user['email']}) [ID: $id]" : "ID: $id";

            $this->model->suspendUser($id, $reason);
            \App\Core\Audit::log('User Suspended', "Suspended User $userInfo. Reason: $reason");
            $_SESSION['flash_success'] = 'User suspended successfully.';
        }
        $this->redirect('/users');
    }

    public function activate($id)
    {
        $this->checkAdmin();
        $user = $this->model->getUserById($id);
        $userInfo = $user ? "{$user['full_name']} ({$user['email']}) [ID: $id]" : "ID: $id";

        $this->model->activateUser($id);
        \App\Core\Audit::log('User Activated', "Activated User $userInfo");
        $_SESSION['flash_success'] = 'User activated successfully.';
        $this->redirect('/users');
    }

    public function delete($id)
    {
        $this->checkAdmin();
        $user = $this->model->getUserById($id);
        $userInfo = $user ? "{$user['full_name']} ({$user['email']}) [ID: $id]" : "ID: $id";

        $this->model->deleteUser($id);
        \App\Core\Audit::log('User Deleted', "Deleted User $userInfo");
        $_SESSION['flash_success'] = 'User deleted successfully.';
        $this->redirect('/users');
    }

    public function permissions($trainerId)
    {
        $user = $this->model->getUserById($trainerId);
        if (!$user || $user['role_name'] !== 'Trainer') {
            die("Trainer not found.");
        }

        // Fetch home department info
        $instModel = new \App\Models\InstitutionModel();
        $trainerDeptId = $this->model->getUserDepartment($trainerId);
        $trainerDept = $trainerDeptId ? $instModel->getDepartmentById($trainerDeptId) : null;

        $currentUserRole = $_SESSION['role'];
        $currentUserId = $_SESSION['user_id'];
        
        $myDeptId = null;
        if ($currentUserRole === 'HOD') {
            $myDeptId = $this->model->getUserDepartment($currentUserId);
        }

        // Fetch currently granted permissions
        $db = \App\Core\Database::getInstance();
        $permissions = $db->query("
            SELECT p.*, d.name as department_name, u.full_name as granter_name 
            FROM trainer_department_permissions p 
            JOIN departments d ON p.department_id = d.id 
            JOIN users u ON p.granted_by = u.id 
            WHERE p.trainer_user_id = ?
        ", [$trainerId])->fetchAll();

        $isHomeHOD = ($currentUserRole === 'HOD' && $myDeptId === $trainerDeptId);
        $isSelectorEnabled = ($_SESSION['role'] === 'Admin' || $isHomeHOD);

        if ($isSelectorEnabled) {
            $departments = $instModel->getAllDepartments();
            $filtered = [];
            foreach ($departments as $d) {
                if ($d['id'] != $trainerDeptId) {
                    $filtered[] = $d;
                }
            }
            $departments = $filtered;
        } else {
            // Can only grant their own department
            $departments = $myDeptId ? [$instModel->getDepartmentById($myDeptId)] : [];
        }

        $this->view('users/permissions', [
            'trainer' => $user,
            'trainerDept' => $trainerDept,
            'permissions' => $permissions,
            'departments' => $departments,
            'isSelectorEnabled' => $isSelectorEnabled,
            'title' => 'Manage Trainer Permissions'
        ]);
    }

    public function grantPermission()
    {
        $trainerId = $_POST['trainer_id'];
        $deptId = $_POST['department_id'];
        $currentUserId = $_SESSION['user_id'];
        $currentUserRole = $_SESSION['role'];

        $trainerDeptId = $this->model->getUserDepartment($trainerId);

        if ($currentUserRole === 'HOD') {
            $myDeptId = $this->model->getUserDepartment($currentUserId);
            $isHomeHOD = ($myDeptId === $trainerDeptId);
            if (!$isHomeHOD && $deptId != $myDeptId) {
                $_SESSION['flash_error'] = "Unauthorized: You can only grant access to your own department.";
                $this->redirect("/users/permissions/$trainerId");
                return;
            }
        }

        if ($deptId && $trainerId) {
            try {
                $db = \App\Core\Database::getInstance();
                $db->query("
                    INSERT INTO trainer_department_permissions (trainer_user_id, department_id, granted_by) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE granted_by = ?
                ", [$trainerId, $deptId, $currentUserId, $currentUserId]);

                \App\Core\Audit::log('Permission Granted', "Granted Trainer ID $trainerId access to Department ID $deptId");
                $_SESSION['flash_success'] = "Permission granted successfully.";
            } catch (\Exception $e) {
                $_SESSION['flash_error'] = "Error granting permission: " . $e->getMessage();
            }
        }

        $this->redirect("/users/permissions/$trainerId");
    }

    public function revokePermission()
    {
        $permId = $_POST['permission_id'];
        $trainerId = $_POST['trainer_id'];
        $currentUserId = $_SESSION['user_id'];
        $currentUserRole = $_SESSION['role'];

        $db = \App\Core\Database::getInstance();
        $perm = $db->query("SELECT * FROM trainer_department_permissions WHERE id = ?", [$permId])->fetch();

        if ($perm) {
            $trainerDeptId = $this->model->getUserDepartment($trainerId);

            if ($currentUserRole === 'HOD') {
                $myDeptId = $this->model->getUserDepartment($currentUserId);
                $isHomeHOD = ($myDeptId === $trainerDeptId);
                $isTargetDeptHOD = ($myDeptId == $perm['department_id']);
                
                if (!$isHomeHOD && !$isTargetDeptHOD) {
                    $_SESSION['flash_error'] = "Unauthorized to revoke this permission.";
                    $this->redirect("/users/permissions/$trainerId");
                    return;
                }
            }

            $db->query("DELETE FROM trainer_department_permissions WHERE id = ?", [$permId]);
            \App\Core\Audit::log('Permission Revoked', "Revoked access for Trainer ID $trainerId to Department ID {$perm['department_id']}");
            $_SESSION['flash_success'] = "Permission revoked successfully.";
        }

        $this->redirect("/users/permissions/$trainerId");
    }

    public function searchUsers()
    {
        header('Content-Type: application/json');

        $searchQuery = $_GET['search'] ?? '';
        $roleFilter = $_GET['role'] ?? 'All';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 25;

        $deptId = null;
        if ($_SESSION['role'] === 'HOD') {
            $deptId = $this->model->getUserDepartment($_SESSION['user_id']);
        }

        $result = $this->model->searchUsersPaginated($searchQuery, $roleFilter, $deptId, $page, $limit);

        $totalPages = ceil($result['total'] / $limit);
        if ($totalPages < 1) $totalPages = 1;

        echo json_encode([
            'users' => $result['users'],
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $result['total'],
            'logged_in_user_id' => $_SESSION['user_id'],
            'logged_in_role' => $_SESSION['role']
        ]);
        exit;
    }
}

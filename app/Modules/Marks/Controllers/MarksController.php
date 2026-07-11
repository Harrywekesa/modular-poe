<?php

namespace App\Modules\Marks\Controllers;

use App\Core\Controller;
use App\Modules\Marks\Models\MarksModel;
use App\Models\UnitModel;
use App\Models\AcademicModel;
use App\Models\ReportModel;

class MarksController extends Controller
{
    private $marksModel;
    private $unitModel;
    private $reportModel;
    private $academicModel;
    private $institutionModel;

    public function __construct()
    {
        $this->ensureAuthenticated();
        $this->marksModel = new MarksModel();
        $this->unitModel = new UnitModel();
        $this->reportModel = new ReportModel();
        $this->academicModel = new AcademicModel();
        $this->institutionModel = new \App\Models\InstitutionModel();
    }

    public function my_marks($unitId)
    {
        $studentId = $_SESSION['user_id'];

        $progress = $this->reportModel->getStudentProgress($studentId);
        $unitData = null;
        $classData = null;

        foreach ($progress as $c) {
            foreach ($c['units'] as $u) {
                if ($u['id'] == $unitId) {
                    $unitData = $u;
                    $classData = $c;
                    break 2;
                }
            }
        }

        if (!$unitData) {
            die("Unit not found or not enrolled.");
        }

        $marks = $this->marksModel->getMarksForStudent($studentId, $unitId);
        $marksMap = [];
        foreach ($marks as $m) {
            $marksMap[$m['assessment_slot_id']] = $m['marks_obtained'];
        }

        $hasMarks = false;
        foreach ($unitData['assessments'] as &$slot) {
            $slot['mark'] = $marksMap[$slot['id']] ?? '-';
            if ($slot['mark'] !== '-' && $slot['mark'] !== '') {
                $hasMarks = true;
            }
        }

        $calculator = new \App\Services\MarksCalculator($this->unitModel, $this->marksModel);
        $totals = $calculator->calculateUnitTotal($unitId, $studentId);

        $statusRecord = $this->marksModel->getMarksheetStatus($classData['id'], $unitId);
        $isApproved = ($statusRecord && $statusRecord['status'] === 'IQS_Approved' && $hasMarks);

        $this->view('marks/student_view', [
            'unit' => $unitData,
            'class' => $classData,
            'totals' => $totals,
            'isApproved' => $isApproved,
            'statusRecord' => $statusRecord
        ]);
    }

    public function print_result($unitId)
    {
        $studentId = $_SESSION['user_id'];

        $progress = $this->reportModel->getStudentProgress($studentId);
        $unitData = null;
        $classData = null;

        foreach ($progress as $c) {
            foreach ($c['units'] as $u) {
                if ($u['id'] == $unitId) {
                    $unitData = $u;
                    $classData = $c;
                    break 2;
                }
            }
        }

        if (!$unitData)
            die("Unit not found.");

        $statusRecord = $this->marksModel->getMarksheetStatus($classData['id'], $unitId);
        if (!$statusRecord || $statusRecord['status'] !== 'IQS_Approved') {
            die("Result slip not available yet. Pending IQS Approval.");
        }

        $marks = $this->marksModel->getMarksForStudent($studentId, $unitId);
        $marksMap = [];
        foreach ($marks as $m) {
            $marksMap[$m['assessment_slot_id']] = $m['marks_obtained'];
        }
        foreach ($unitData['assessments'] as &$slot) {
            $slot['mark'] = $marksMap[$slot['id']] ?? '-';
        }

        $calculator = new \App\Services\MarksCalculator($this->unitModel, $this->marksModel);
        $totals = $calculator->calculateUnitTotal($unitId, $studentId);

        $inst = $this->institutionModel->getInstitutionDetails();

        $userModel = new \App\Models\UserModel();
        $student = $userModel->getUserById($studentId);

        $type = $_GET['type'] ?? 'raw';

        $this->view('marks/student_result_slip', [
            'student' => $student,
            'unit' => $unitData,
            'class' => $classData,
            'totals' => $totals,
            'statusRecord' => $statusRecord,
            'inst' => $inst,
            'type' => $type
        ]);
    }

    public function grade_student($unitId, $classId, $studentId)
    {
        $unit = $this->unitModel->getUnitById($unitId);
        $class = $this->academicModel->getClassById($classId);

        if ($studentId == 0) {
            $students = $this->academicModel->getEnrolledStudents($classId);
            if (!empty($students)) {
                $this->redirect("/marks/grade/$unitId/$classId/" . $students[0]['id']);
            } else {
                die("No students enrolled in this class.");
            }
        }

        $progress = $this->reportModel->getStudentProgress($studentId, $classId);
        $studentUnitData = null;
        if (!empty($progress) && isset($progress[0]['units'])) {
            foreach ($progress[0]['units'] as $u) {
                if ($u['id'] == $unitId) {
                    $studentUnitData = $u;
                    break;
                }
            }
        }

        $topics = $this->unitModel->getTopics($unitId);

        $existingMarks = $this->marksModel->getMarksForStudent($studentId, $unitId);
        $marksBySlot = [];
        foreach ($existingMarks as $m) {
            $marksBySlot[$m['assessment_slot_id']] = $m['marks_obtained'];
        }

        $gradingMatrix = [];

        foreach ($topics as $t) {
            $gradingMatrix[$t['id']] = [
                'topic' => $t,
                'slots' => []
            ];
        }
        $gradingMatrix[0] = ['topic' => ['title' => 'General (No Topic)', 'weight_percentage' => 0], 'slots' => []];

        if ($studentUnitData) {
            foreach ($studentUnitData['assessments'] as $slot) {
                $tId = $slot['topic_id'] ?? 0;
                if (!isset($gradingMatrix[$tId]))
                    $tId = 0;

                $slot['mark'] = $marksBySlot[$slot['id']] ?? '';

                $gradingMatrix[$tId]['slots'][] = $slot;
            }
        }

        $this->view('marks/grade_student', [
            'unit' => $unit,
            'class' => $class,
            'studentId' => $studentId,
            'studentName' => $progress[0]['student_name'] ?? 'Student',
            'matrix' => $gradingMatrix,
            'totalWeight' => $this->unitModel->getTotalWeight($unitId)
        ]);
    }

    public function save_marks()
    {
        $unitId = $_POST['unit_id'];
        $classId = $_POST['class_id'];
        $studentId = $_POST['student_id'];
        $marks = $_POST['marks'];

        $existingMarks = $this->marksModel->getMarksForStudent($studentId, $unitId);
        $oldMarks = [];
        foreach ($existingMarks as $m) {
            $oldMarks[$m['assessment_slot_id']] = $m['marks_obtained'];
        }

        $changes = [];

        foreach ($marks as $slotId => $val) {
            if (isset($_FILES['evidence']['name'][$slotId]) && $_FILES['evidence']['error'][$slotId] === UPLOAD_ERR_OK) {
                $_FILES['tmp_trainer_upload'] = [
                    'name' => $_FILES['evidence']['name'][$slotId],
                    'type' => $_FILES['evidence']['type'][$slotId],
                    'tmp_name' => $_FILES['evidence']['tmp_name'][$slotId],
                    'error' => $_FILES['evidence']['error'][$slotId],
                    'size' => $_FILES['evidence']['size'][$slotId]
                ];
                
                $result = \App\Services\UploadService::handleUpload('tmp_trainer_upload', '', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
                
                if ($result['success']) {
                    $this->marksModel->submitEvidenceTrainer($studentId, $slotId, $result['filename'], $result['extension'], $_SESSION['user_id']);
                    $changes[] = "Slot #$slotId Evidence Uploaded";
                } else {
                    $_SESSION['flash_error'] = "File upload failed for Slot #$slotId: " . $result['error'];
                }
            }

            if ($val !== '') {
                $oldVal = $oldMarks[$slotId] ?? 'Not Graded';
                if ((string) $oldVal !== (string) $val) {
                    $this->marksModel->saveMark($studentId, $slotId, $val, $_SESSION['user_id']);
                    $changes[] = "Slot #$slotId: $oldVal -> $val";
                }
            }
        }

        if (!empty($changes)) {
            $changeLog = implode(", ", $changes);
            \App\Core\Audit::log('Marks Updated', "Student $studentId, Unit $unitId (Class $classId). Changes: $changeLog");
            $_SESSION['flash_success'] = 'Marks saved successfully.';

            $userModel = new \App\Models\UserModel();
            $studentInfo = $userModel->getUserById($studentId);
            if ($studentInfo && !empty($studentInfo['email'])) {
                $subject = "CBET POE: Your Marks have been updated";
                $message = "<p>Hello " . htmlspecialchars($studentInfo['name']) . ",</p>";
                $message .= "<p>Your trainer has updated your marks or uploaded evidence on your behalf for Unit ID: $unitId.</p>";
                $message .= "<p>Log in to your dashboard to view your progress.</p>";
                \App\Services\EmailService::send($studentInfo['email'], $subject, $message);
            }
        } else {
            $_SESSION['flash_success'] = 'No changes made.';
        }
        $this->redirect("/marks/grade/$unitId/$classId/$studentId");
    }

    public function transcript($studentId = null)
    {
        if (!$studentId && ($_SESSION['role'] ?? '') === 'Student') {
            $studentId = $_SESSION['user_id'];
        }

        if (!$studentId) {
            die("Student ID required.");
        }

        $isSelf = ($_SESSION['user_id'] == $studentId);
        $isAdmin = ($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'HOD');
        if (!$isSelf && !$isAdmin) {
            die("Unauthorized access.");
        }

        $type = $_GET['type'] ?? 'raw';

        $data = $this->getTranscriptData($studentId, $type);

        $this->view('marks/transcript', [
            'student' => $data['student'],
            'results' => $data['results'],
            'course' => $data['course'],
            'cohort_name' => $data['cohort_name'],
            'inst' => $this->institutionModel->getInstitutionDetails(),
            'type' => $type
        ]);
    }

    public function bulk_transcript($classId)
    {
        if (!in_array($_SESSION['role'], ['Admin', 'HOD', 'InternalVerifier'])) {
            die("Unauthorized.");
        }

        $type = $_GET['type'] ?? 'raw';
        $class = $this->academicModel->getClassById($classId);
        $students = $this->academicModel->getEnrolledStudents($classId);
        $inst = $this->institutionModel->getInstitutionDetails();

        $allData = [];
        foreach ($students as $s) {
            $tData = $this->getTranscriptData($s['id'], $type);
            $allData[] = $tData;
        }

        $this->view('marks/bulk_transcript', [
            'class' => $class,
            'allData' => $allData,
            'inst' => $inst,
            'type' => $type
        ]);
    }

    private function getTranscriptData($studentId, $type)
    {
        $userModel = new \App\Models\UserModel();
        $student = $userModel->getUserById($studentId);
        $units = $this->academicModel->getStudentUnits($studentId);
        $calculator = new \App\Services\MarksCalculator($this->unitModel, $this->marksModel);

        $results = [];
        $course = null;
        $cohortName = '';

        foreach ($units as $u) {
            if (!$course && isset($u['course_title'])) {
                $course = ['title' => $u['course_title']];
            }
            if (empty($cohortName) && isset($u['class_id'])) {
                $classInfo = $this->academicModel->getClassById($u['class_id']);
                if ($classInfo && isset($classInfo['cohort_name'])) {
                    $cohortName = $classInfo['cohort_name'];
                }
            }

            $calRes = $calculator->calculateUnitTotal($u['id'], $studentId);
            $finalMark = 0;

            if ($type == 'weighted') {
                $finalMark = $calRes['final_mark'];
            } else {
                $totalMark = 0;
                $count = 0;
                foreach ($calRes['topics'] as $t) {
                    foreach ($t['slots'] as $s) {
                        if ($s['mark'] !== '-' && is_numeric($s['mark'])) {
                            $totalMark += $s['mark'];
                            $count++;
                        }
                    }
                }
                $finalMark = ($count > 0) ? ($totalMark / $count) : 0;
            }

            $results[] = [
                'unit_code' => $u['unit_code'],
                'unit_title' => $u['unit_title'],
                'mark' => number_format($finalMark, 0) . '%'
            ];
        }

        return [
            'student' => $student,
            'results' => $results,
            'course' => $course,
            'cohort_name' => $cohortName
        ];
    }

    public function marksheet($unitId, $classId)
    {
        $statusRecord = $this->marksModel->getMarksheetStatus($classId, $unitId);
        $status = $statusRecord['status'] ?? 'Draft';

        $type = $_GET['type'] ?? 'raw';

        $unit = $this->unitModel->getUnitById($unitId);
        $class = $this->academicModel->getClassById($classId);

        $students = $this->academicModel->getEnrolledStudents($classId);

        $allSlots = $this->unitModel->getAssessmentSlots($unitId);

        $writtenSlots = [];
        $practicalSlots = [];
        foreach ($allSlots as $slot) {
            if ($slot['type'] === 'Written') {
                $writtenSlots[] = $slot;
            } else {
                $practicalSlots[] = $slot;
            }
        }

        $calculator = new \App\Services\MarksCalculator($this->unitModel, $this->marksModel);

        $studentResults = [];
        foreach ($students as $student) {
            $studentResults[$student['id']] = $calculator->calculateUnitTotal($unitId, $student['id']);
        }

        $inst = $this->institutionModel->getInstitutionDetails();

        $this->view('marks/marksheet_print', [
            'unit' => $unit,
            'class' => $class,
            'students' => $students,
            'results' => $studentResults,
            'status' => $status,
            'statusRecord' => $statusRecord,
            'type' => $type,
            'writtenSlots' => $writtenSlots,
            'practicalSlots' => $practicalSlots,
            'inst' => $inst
        ]);
    }

    public function class_transcripts($classId)
    {
        if (!in_array($_SESSION['role'], ['Admin', 'HOD', 'Trainer', 'InternalVerifier'])) {
            die("Unauthorized.");
        }

        $class = $this->academicModel->getClassById($classId);
        $students = $this->academicModel->getEnrolledStudents($classId);
        $inst = $this->institutionModel->getInstitutionDetails();
        $allClasses = $this->academicModel->getAllClasses();

        if ($_SESSION['role'] === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
            $courses = $this->institutionModel->getCoursesByDept($deptId);
            
            $courseIds = array_column($courses, 'id');
            $filteredClasses = [];
            foreach ($allClasses as $c) {
                if (in_array($c['course_id'], $courseIds)) {
                    $filteredClasses[] = $c;
                }
            }
            $allClasses = $filteredClasses;

            if (!in_array($class['course_id'], $courseIds)) {
                die("Unauthorized: Class does not belong to your department.");
            }
        }

        $this->view('marks/class_transcripts', [
            'class' => $class,
            'students' => $students,
            'inst' => $inst,
            'allClasses' => $allClasses
        ]);
    }

    public function transcripts_hub()
    {
        if (!in_array($_SESSION['role'], ['Admin', 'HOD', 'Trainer', 'InternalVerifier'])) {
            die("Unauthorized.");
        }

        $cohorts = $this->academicModel->getAllCohorts();
        $classes = $this->academicModel->getAllClasses();

        if ($_SESSION['role'] === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
            $courses = $this->institutionModel->getCoursesByDept($deptId);
            
            $courseIds = array_column($courses, 'id');
            $filteredClasses = [];
            foreach ($classes as $c) {
                if (in_array($c['course_id'], $courseIds)) {
                    $filteredClasses[] = $c;
                }
            }
            $classes = $filteredClasses;
        }

        $this->view('marks/transcripts_hub', [
            'classes' => $classes,
            'cohorts' => $cohorts
        ]);
    }

    public function submit_marksheet()
    {
        $unitId = $_POST['unit_id'];
        $classId = $_POST['class_id'];
        $trainerId = $_SESSION['user_id'];

        $this->marksModel->initMarksheet($classId, $unitId, $trainerId);
        \App\Core\Audit::log('Marksheet Submitted', "Trainer ID $trainerId submitted marksheet for Unit ID $unitId, Class ID $classId");

        $this->redirect("/marks/marksheet/$unitId/$classId");
    }

    public function update_status()
    {
        $id = $_POST['id'] ?? null;
        $action = $_POST['action'] ?? '';
        $comments = $_POST['comments'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($role === 'HOD' && ($_SESSION['role'] !== 'HOD' && $_SESSION['role'] !== 'Admin')) {
            $_SESSION['flash_error'] = 'Unauthorized: HOD access required.';
            $this->redirectBack();
            return;
        }
        if ($role === 'IQS' && ($_SESSION['role'] !== 'InternalVerifier' && $_SESSION['role'] !== 'Admin')) {
            $_SESSION['flash_error'] = 'Unauthorized: IQS access required.';
            $this->redirectBack();
            return;
        }

        $marksheet = $this->marksModel->getMarksheetById($id);
        if (!$marksheet) {
            $_SESSION['flash_error'] = 'Marksheet not found.';
            $this->redirectBack();
            return;
        }

        // HOD department check
        if ($_SESSION['role'] === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $myDeptId = $userModel->getUserDepartment($_SESSION['user_id']);
            
            $class = $this->academicModel->getClassById($marksheet['class_id']);
            if ($class) {
                $course = $this->institutionModel->getCourseById($class['course_id']);
                if (!$course || $course['department_id'] != $myDeptId) {
                    $_SESSION['flash_error'] = 'Unauthorized: This marksheet belongs to another department.';
                    $this->redirectBack();
                    return;
                }
            }
        }

        $newStatus = '';
        if ($role == 'HOD') {
            $newStatus = ($action == 'approve') ? 'HOD_Approved' : 'HOD_Rejected';
        } elseif ($role == 'IQS') {
            $newStatus = ($action == 'approve') ? 'IQS_Approved' : 'IQS_Rejected';
        }

        $this->marksModel->updateMarksheetStatus($id, $newStatus, $comments, $_SESSION['user_id'], $role);
        \App\Core\Audit::log('Marksheet Status Updated', "Marksheet ID $id status updated to $newStatus by $role (User ID " . $_SESSION['user_id'] . "). Comments: $comments");

        if ($marksheet && $marksheet['submitted_by']) {
            $userModel = new \App\Models\UserModel();
            $trainer = $userModel->getUserById($marksheet['submitted_by']);
            if ($trainer && !empty($trainer['email'])) {
                $subject = "CBET POE: Marksheet Status Updated";
                $message = "<p>Hello " . htmlspecialchars($trainer['name']) . ",</p>";
                $message .= "<p>The status of your submitted marksheet has been updated to <strong>$newStatus</strong> by the $role.</p>";
                if (!empty($comments)) {
                    $message .= "<p><strong>Comments:</strong> " . htmlspecialchars($comments) . "</p>";
                }
                \App\Services\EmailService::send($trainer['email'], $subject, $message);
            }
        }

        $this->redirectBack();
    }

    public function approvals()
    {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['Admin', 'HOD', 'InternalVerifier'])) {
            $_SESSION['flash_error'] = 'Unauthorized access.';
            $this->redirect('/dashboard');
            return;
        }
        $deptId = null;
        if ($role === 'HOD') {
            $userModel = new \App\Models\UserModel();
            $deptId = $userModel->getUserDepartment($_SESSION['user_id']);
        }
        $all = $this->marksModel->getAllApprovals($role, $deptId);

        $pending = [];
        $history = [];

        foreach ($all as $item) {
            $isPending = false;
            if ($role === 'HOD' && $item['status'] == 'Submitted_to_HOD') {
                $isPending = true;
            } elseif ($role === 'InternalVerifier' && $item['status'] == 'HOD_Approved') {
                $isPending = true;
            }

            if ($isPending) {
                $pending[] = $item;
            } else {
                $history[] = $item;
            }
        }

        $this->view('marks/approvals', [
            'pending' => $pending,
            'history' => $history
        ]);
    }
}

<?php

namespace App\Modules\POE\Models;

use App\Core\Model;

class SubmissionModel extends Model
{
    public function getStudentClasses($studentId)
    {
        return $this->db->query("
            SELECT c.*, co.title as course_title, co.code as course_code 
            FROM enrollments e 
            JOIN classes c ON e.class_id = c.id 
            JOIN courses co ON c.course_id = co.id 
            WHERE e.user_id = ?
        ", [$studentId])->fetchAll();
    }

    public function getStudentUnits($studentId, $classId)
    {
        return $this->db->query("
            SELECT u.* 
            FROM units u 
            JOIN classes c ON u.course_id = c.course_id 
            WHERE c.id = ? 
            ORDER BY u.unit_code ASC
        ", [$classId])->fetchAll();
    }

    public function getSubmissionsForUnit($studentId, $unitId)
    {
        return $this->db->query("
            SELECT s.*, slot.title as slot_title, slot.type as slot_type,
                   (SELECT comments FROM poe_reviews r WHERE r.submission_id = s.id ORDER BY r.id DESC LIMIT 1) as latest_comment,
                   (SELECT decision FROM poe_reviews r WHERE r.submission_id = s.id ORDER BY r.id DESC LIMIT 1) as latest_decision
            FROM poe_submissions s 
            JOIN assessment_slots slot ON s.assessment_slot_id = slot.id 
            WHERE s.student_user_id = ? AND slot.unit_id = ?
        ", [$studentId, $unitId])->fetchAll();
    }

    public function getSubmissionForSlot($studentId, $slotId)
    {
        return $this->db->query("
            SELECT * FROM poe_submissions 
            WHERE student_user_id = ? AND assessment_slot_id = ? 
            ORDER BY version DESC LIMIT 1
        ", [$studentId, $slotId])->fetch();
    }

    public function submitEvidence($studentId, $slotId, $filePath, $fileType)
    {
        $prev = $this->getSubmissionForSlot($studentId, $slotId);
        $version = $prev ? $prev['version'] + 1 : 1;

        return $this->db->query("
            INSERT INTO poe_submissions (student_user_id, assessment_slot_id, file_path, file_type, status, version, submitted_at) 
            VALUES (?, ?, ?, ?, 'Submitted', ?, NOW())
        ", [$studentId, $slotId, $filePath, $fileType, $version]);
    }

    public function getClassSubmissions($classId, $unitId)
    {
        return $this->db->query("
            SELECT s.*, e.class_id, 
                   slot.title as slot_title, slot.type as slot_type, 
                   t.title as topic_title,
                   (SELECT comments FROM poe_reviews r WHERE r.submission_id = s.id ORDER BY r.id DESC LIMIT 1) as latest_comment,
                   (SELECT decision FROM poe_reviews r WHERE r.submission_id = s.id ORDER BY r.id DESC LIMIT 1) as latest_decision
            FROM poe_submissions s 
            JOIN assessment_slots slot ON s.assessment_slot_id = slot.id 
            LEFT JOIN unit_topics t ON slot.topic_id = t.id
            JOIN enrollments e ON s.student_user_id = e.user_id 
            WHERE e.class_id = ? AND slot.unit_id = ? 
            AND s.id IN (
                SELECT MAX(id) FROM poe_submissions GROUP BY student_user_id, assessment_slot_id
            )
        ", [$classId, $unitId])->fetchAll();
    }

    public function updateSubmissionStatus($subId, $status, $reviewerId, $role, $comments)
    {
        $this->db->query("UPDATE poe_submissions SET status = ? WHERE id = ?", [$status, $subId]);

        return $this->db->query("
            INSERT INTO poe_reviews (submission_id, reviewer_user_id, role_at_time, decision, comments) 
            VALUES (?, ?, ?, ?, ?)
        ", [$subId, $reviewerId, $role, $status, $comments]);
    }

    public function updateVerificationStatus($submissionId, $status, $verifierId, $role, $comment = null)
    {
        $this->db->query("
            UPDATE poe_submissions 
            SET verification_status = ? 
            WHERE id = ?
        ", [$status, $submissionId]);

        if ($comment || $status) {
            $this->db->query("
                INSERT INTO poe_reviews (submission_id, reviewer_user_id, role_at_time, decision, comments) 
                VALUES (?, ?, ?, ?, ?)
            ", [$submissionId, $verifierId, $role, $status, $comment]);
        }
    }

    public function getSubmissionById($id)
    {
        return $this->db->query("SELECT * FROM poe_submissions WHERE id = ?", [$id])->fetch();
    }

    public function getRejectedCount($studentId)
    {
        return $this->db->query("
            SELECT COUNT(*) as count FROM poe_submissions s
            WHERE s.student_user_id = ? AND s.status = 'Rejected'
            AND s.id IN (
                SELECT MAX(id) FROM poe_submissions GROUP BY student_user_id, assessment_slot_id
            )
        ", [$studentId])->fetch()['count'];
    }

    public function getPendingAssessmentCount($studentId)
    {
        $classes = $this->getStudentClasses($studentId);
        $totalSlots = 0;
        foreach ($classes as $c) {
            $slots = $this->db->query("
                SELECT COUNT(*) as c FROM assessment_slots s
                JOIN units u ON s.unit_id = u.id
                WHERE u.course_id = ?
             ", [$c['course_id']])->fetch()['c'];
            $totalSlots += $slots;
        }

        $submitted = $this->db->query("
            SELECT COUNT(DISTINCT assessment_slot_id) as c FROM poe_submissions 
            WHERE student_user_id = ?
        ", [$studentId])->fetch()['c'];

        return max(0, $totalSlots - $submitted);
    }

    public function getSubmissionDetails($submissionId)
    {
        return $this->db->query("
            SELECT s.*, u.full_name as student_name, u.email as student_email, slot.title as slot_title, unit.unit_title, unit.unit_code
            FROM poe_submissions s
            JOIN users u ON s.student_user_id = u.id
            JOIN assessment_slots slot ON s.assessment_slot_id = slot.id
            JOIN units unit ON slot.unit_id = unit.id
            WHERE s.id = ?
        ", [$submissionId])->fetch();
    }

    public function getReviewsForSubmission($submissionId)
    {
        return $this->db->query("
            SELECT r.*, u.full_name as reviewer_name
            FROM poe_reviews r
            LEFT JOIN users u ON r.reviewer_user_id = u.id
            WHERE r.submission_id = ?
            ORDER BY r.reviewed_at ASC
        ", [$submissionId])->fetchAll();
    }

    public function getTrainerForStudentUnit($studentId, $unitId)
    {
        return $this->db->query("
            SELECT u.email, u.full_name
            FROM unit_allocations ua
            JOIN users u ON ua.trainer_user_id = u.id
            JOIN classes c ON ua.class_id = c.id
            JOIN enrollments e ON e.class_id = c.id
            JOIN units un ON ua.unit_id = un.id AND un.course_id = c.course_id
            WHERE e.user_id = ? AND un.id = ?
            LIMIT 1
        ", [$studentId, $unitId])->fetch();
    }

    public function isStudentEnrolled($studentId, $classId)
    {
        $res = $this->db->query("
            SELECT 1 FROM enrollments 
            WHERE user_id = ? AND class_id = ?
            LIMIT 1
        ", [$studentId, $classId])->fetch();
        return !empty($res);
    }

    public function isStudentEnrolledInUnit($studentId, $unitId)
    {
        $res = $this->db->query("
            SELECT 1 FROM enrollments e
            JOIN classes c ON e.class_id = c.id
            JOIN units u ON c.course_id = u.course_id
            WHERE e.user_id = ? AND u.id = ?
            LIMIT 1
        ", [$studentId, $unitId])->fetch();
        return !empty($res);
    }
}

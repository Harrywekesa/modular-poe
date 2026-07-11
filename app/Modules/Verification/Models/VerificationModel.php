<?php

namespace App\Modules\Verification\Models;

use App\Core\Model;

class VerificationModel extends Model
{

    public function getUnitsAllocatedToVerifier($verifierId, $deptId = null)
    {
        $sql = "
            SELECT u.*, c.class_code, c.id as class_id, co.title as course_title,
            (SELECT COUNT(*) FROM poe_submissions ps 
             JOIN enrollments e ON ps.student_user_id = e.user_id 
             JOIN assessment_slots s ON ps.assessment_slot_id = s.id
             WHERE e.class_id = c.id AND s.unit_id = u.id AND ps.status = 'Approved') as approved_count,
             ua.verifier_user_id
            FROM units u 
            JOIN courses co ON u.course_id = co.id 
            JOIN classes c ON c.course_id = co.id
            LEFT JOIN unit_allocations ua ON u.id = ua.unit_id AND c.id = ua.class_id
            WHERE 
                (ua.verifier_user_id = ?) 
        ";

        $params = [$verifierId];

        if ($deptId) {
            $sql .= " OR (co.department_id = ? AND (ua.verifier_user_id IS NULL OR ua.verifier_user_id = 0))";
            $params[] = $deptId;
        }

        return $this->db->query($sql, $params)->fetchAll();
    }

    public function getSampleSubmissions($classId, $unitId)
    {
        return $this->db->query("
            SELECT DISTINCT s.*, u.full_name as student_name, slot.title as slot_title, s.file_path
            FROM poe_submissions s
            JOIN users u ON s.student_user_id = u.id
            JOIN assessment_slots slot ON s.assessment_slot_id = slot.id
            JOIN enrollments e ON u.id = e.user_id
            WHERE e.class_id = ? AND slot.unit_id = ? 
            AND s.status IN ('Approved', 'Verified', 'Submitted', 'Flagged')
            ORDER BY u.full_name
        ", [$classId, $unitId])->fetchAll();
    }

    public function verifySubmission($subId, $verifierId, $decision, $comments)
    {
        $newStatus = ($decision === 'Accept') ? 'Verified' : 'Rejected';
        $newVerifStatus = ($decision === 'Accept') ? 'Verified' : 'IV_Rejected';

        $this->db->query("
            UPDATE poe_submissions 
            SET status = ?, verification_status = ? 
            WHERE id = ?
        ", [$newStatus, $newVerifStatus, $subId]);

        return $this->db->query("
            INSERT INTO poe_reviews (submission_id, reviewer_user_id, role_at_time, decision, comments) 
            VALUES (?, ?, 'InternalVerifier', ?, ?)
        ", [$subId, $verifierId, $newVerifStatus, $comments]);
    }
}

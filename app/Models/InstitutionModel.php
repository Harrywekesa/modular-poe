<?php

namespace App\Models;

use App\Core\Model;

class InstitutionModel extends Model
{
    public function getInstitutionDetails()
    {
        return $this->db->query("SELECT * FROM institution LIMIT 1")->fetch();
    }

    public function updateInstitution($name, $code, $address, $systemName, $email, $phone, $about, $logoPath = null, $heroPath = null, $twitterUrl = null, $githubUrl = null, $websiteUrl = null)
    {
        $sql = "
            INSERT INTO institution (id, name, tvet_code, address, system_name, contact_email, contact_phone, about_text, logo_path, hero_image_path, twitter_url, github_url, website_url) 
            VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            name=?, tvet_code=?, address=?, system_name=?, contact_email=?, contact_phone=?, about_text=?, twitter_url=?, github_url=?, website_url=?
        ";
        $params = [
            $name, $code, $address, $systemName, $email, $phone, $about, $logoPath, $heroPath, $twitterUrl, $githubUrl, $websiteUrl,
            $name, $code, $address, $systemName, $email, $phone, $about, $twitterUrl, $githubUrl, $websiteUrl
        ];

        if ($logoPath) {
            $sql .= ", logo_path=?";
            $params[] = $logoPath;
        }
        if ($heroPath) {
            $sql .= ", hero_image_path=?";
            $params[] = $heroPath;
        }

        return $this->db->query($sql, $params);
    }

    public function getAllDepartments()
    {
        return $this->db->query("SELECT d.*, u.full_name as head_name FROM departments d LEFT JOIN users u ON d.head_user_id = u.id ORDER BY d.name ASC")->fetchAll();
    }

    public function deleteDepartment($id)
    {
        return $this->db->query("DELETE FROM departments WHERE id = ?", [$id]);
    }

    public function addDepartment($name)
    {
        $exists = $this->db->query("SELECT id FROM departments WHERE name = ?", [$name])->fetch();
        if ($exists)
            return $exists['id'];

        $this->db->query("INSERT INTO departments (name) VALUES (?)", [$name]);
        return $this->db->getConnection()->lastInsertId();
    }

    public function getDepartmentByName($name)
    {
        $res = $this->db->query("SELECT id FROM departments WHERE name = ?", [$name])->fetch();
        return $res ? $res['id'] : null;
    }

    public function getDepartmentById($id)
    {
        return $this->db->query("SELECT * FROM departments WHERE id = ?", [$id])->fetch();
    }

    public function getCourseByCode($code)
    {
        $res = $this->db->query("SELECT id FROM courses WHERE code = ?", [$code])->fetch();
        return $res ? $res['id'] : null;
    }

    public function getCoursesByDept($deptId)
    {
        return $this->db->query("SELECT * FROM courses WHERE department_id = ?", [$deptId])->fetchAll();
    }

    public function addCourse($title, $code, $deptId, $level)
    {
        return $this->db->query("INSERT INTO courses (title, code, department_id, level) VALUES (?, ?, ?, ?)", [$title, $code, $deptId, $level]);
    }

    public function getCourseById($id)
    {
        return $this->db->query("SELECT * FROM courses WHERE id = ?", [$id])->fetch();
    }

    public function updateCourse($id, $title, $code, $level, $deptId)
    {
        return $this->db->query("
            UPDATE courses SET title=?, code=?, level=?, department_id=? 
            WHERE id=?
        ", [$title, $code, $level, $deptId, $id]);
    }

    public function getUnitsByCourse($courseId)
    {
        return $this->getUnitsByCourseSafe($courseId);
    }

    public function getUnitsByCourseSafe($courseId)
    {
        return $this->db->query("SELECT * FROM units WHERE course_id = ? ORDER BY unit_code ASC", [$courseId])->fetchAll();
    }

    public function addUnit($courseId, $code, $title, $category, $desc)
    {
        $this->db->query("INSERT INTO units (course_id, unit_code, unit_title, category, description) VALUES (?, ?, ?, ?, ?)", [$courseId, $code, $title, $category, $desc]);
        return $this->db->getConnection()->lastInsertId();
    }

    public function getUnitById($id)
    {
        return $this->db->query("SELECT * FROM units WHERE id = ?", [$id])->fetch();
    }

    public function updateUnit($id, $code, $title, $category, $desc)
    {
        return $this->db->query("UPDATE units SET unit_code=?, unit_title=?, category=?, description=? WHERE id=?", [$code, $title, $category, $desc, $id]);
    }
}

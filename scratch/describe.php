<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';

$db = \App\Core\Database::getInstance();
$pdo = $db->getConnection();

echo "--- TEST DATA DUMP ---\n";
echo "Class 9991: ";
print_r($pdo->query("SELECT * FROM classes WHERE id = 9991")->fetch(PDO::FETCH_ASSOC));
echo "Class 9992: ";
print_r($pdo->query("SELECT * FROM classes WHERE id = 9992")->fetch(PDO::FETCH_ASSOC));
echo "Course 991: ";
print_r($pdo->query("SELECT * FROM courses WHERE id = 991")->fetch(PDO::FETCH_ASSOC));
echo "Cohort 999: ";
print_r($pdo->query("SELECT * FROM cohorts WHERE id = 999")->fetch(PDO::FETCH_ASSOC));
echo "HOD User 9910: ";
print_r($pdo->query("SELECT * FROM users WHERE id = 9910")->fetch(PDO::FETCH_ASSOC));

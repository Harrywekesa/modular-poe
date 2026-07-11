<?php
// apply_indexes.php (Run from CLI)

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';

$db = \App\Core\Database::getInstance();
$pdo = $db->getConnection();

$indexes = [
    ['table' => 'users', 'name' => 'idx_users_role_id', 'columns' => 'role_id'],
    ['table' => 'users', 'name' => 'idx_users_identifier', 'columns' => 'identifier'],
    ['table' => 'users', 'name' => 'idx_users_is_active', 'columns' => 'is_active'],
    
    ['table' => 'courses', 'name' => 'idx_courses_department_id', 'columns' => 'department_id'],
    
    ['table' => 'classes', 'name' => 'idx_classes_course_id', 'columns' => 'course_id'],
    ['table' => 'classes', 'name' => 'idx_classes_cohort_id', 'columns' => 'cohort_id'],
    
    ['table' => 'units', 'name' => 'idx_units_course_id', 'columns' => 'course_id'],
    
    ['table' => 'unit_allocations', 'name' => 'idx_unit_allocations_unit_class', 'columns' => 'unit_id, class_id'],
    ['table' => 'unit_allocations', 'name' => 'idx_unit_allocations_trainer', 'columns' => 'trainer_user_id'],
    ['table' => 'unit_allocations', 'name' => 'idx_unit_allocations_verifier', 'columns' => 'verifier_user_id'],
    
    ['table' => 'assessment_slots', 'name' => 'idx_assessment_slots_unit', 'columns' => 'unit_id'],
    ['table' => 'assessment_slots', 'name' => 'idx_assessment_slots_topic', 'columns' => 'topic_id'],
    
    ['table' => 'poe_submissions', 'name' => 'idx_poe_submissions_student', 'columns' => 'student_user_id'],
    ['table' => 'poe_submissions', 'name' => 'idx_poe_submissions_slot', 'columns' => 'assessment_slot_id'],
    ['table' => 'poe_submissions', 'name' => 'idx_poe_submissions_status', 'columns' => 'status'],
    
    ['table' => 'unit_topics', 'name' => 'idx_unit_topics_unit', 'columns' => 'unit_id'],
    
    ['table' => 'student_marks', 'name' => 'idx_student_marks_student', 'columns' => 'student_id'],
    ['table' => 'student_marks', 'name' => 'idx_student_marks_slot', 'columns' => 'assessment_slot_id'],
    
    ['table' => 'marksheet_status', 'name' => 'idx_marksheet_status_class_unit', 'columns' => 'class_id, unit_id'],
];

echo "Checking and applying indexes...\n";

foreach ($indexes as $idx) {
    $table = $idx['table'];
    $name = $idx['name'];
    $cols = $idx['columns'];
    
    // Check if index already exists
    $existsQuery = $pdo->query("SHOW INDEX FROM `$table` WHERE Key_name = '$name'");
    if ($existsQuery->fetch()) {
        echo "✅ Index '$name' already exists on table '$table'.\n";
        continue;
    }
    
    try {
        echo "🔧 Creating index '$name' on '$table'($cols)... ";
        $pdo->exec("CREATE INDEX `$name` ON `$table` ($cols)");
        echo "Done.\n";
    } catch (Exception $e) {
        echo "❌ FAILED: " . $e->getMessage() . "\n";
    }
}

// Log migration entry to the migrations table
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM migrations WHERE migration = ?");
    $stmt->execute(['008_performance_indexes.sql']);
    if ($stmt->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO migrations (migration) VALUES (?)")->execute(['008_performance_indexes.sql']);
        echo "✅ Migration '008_performance_indexes.sql' registered in migration table.\n";
    }
} catch (Exception $e) {
    echo "⚠️ Migrations logging skipped: " . $e->getMessage() . "\n";
}

echo "All check operations completed.\n";

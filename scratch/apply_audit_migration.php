<?php
// apply_audit_migration.php (Run from CLI)

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';

$db = \App\Core\Database::getInstance();
$pdo = $db->getConnection();

echo "Running Audit baseline document migration...\n";

// Check if migration has already run by checking for schemes_compliant column in audit_sessions table
try {
    $check = $pdo->query("SHOW COLUMNS FROM `audit_sessions` LIKE 'schemes_compliant'")->fetch();
    if ($check) {
        echo "✅ Column 'schemes_compliant' already exists. Migration already applied.\n";
        exit;
    }
} catch (Exception $e) {
    // Table might not exist
}

$sqlFile = __DIR__ . '/../../sql/009_audit_baseline_docs.sql';
if (!file_exists($sqlFile)) {
    echo "❌ Migration file not found at: $sqlFile\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);

try {
    $pdo->exec($sql);
    echo "✅ Migration executed successfully! Added schemes_compliant, lesson_plan_compliant, record_work_compliant, and baseline_comments to audit_sessions table.\n";
} catch (Exception $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Log migration entry to migration table
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM migrations WHERE migration = ?");
    $stmt->execute(['009_audit_baseline_docs.sql']);
    if ($stmt->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO migrations (migration) VALUES (?)")->execute(['009_audit_baseline_docs.sql']);
        echo "✅ Migration '009_audit_baseline_docs.sql' registered in migration table.\n";
    }
} catch (Exception $e) {
    echo "⚠️ Migrations logging skipped: " . $e->getMessage() . "\n";
}

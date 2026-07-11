<?php
// Simple validation script to ensure no syntax errors were introduced in the modified files.

$files = [
    __DIR__ . '/../app/Views/partials/header.php',
    __DIR__ . '/../app/Controllers/InstitutionController.php',
    __DIR__ . '/../app/Views/institution/index.php',
    __DIR__ . '/../app/Models/AcademicModel.php',
    __DIR__ . '/../app/Controllers/AcademicController.php',
    __DIR__ . '/../app/Views/academic/index.php',
    __DIR__ . '/../app/Views/academic/class_view.php',
    __DIR__ . '/../app/Views/users/index.php',
];

echo "Verifying PHP syntax...\n";
$errors = 0;

foreach ($files as $file) {
    if (!file_exists($file)) {
        echo "❌ File not found: $file\n";
        $errors++;
        continue;
    }
    
    // Run PHP lint check
    $command = "php -l " . escapeshellarg($file);
    $output = [];
    $retval = 0;
    exec($command, $output, $retval);
    
    if ($retval === 0) {
        echo "✅ " . basename($file) . " parsed successfully.\n";
    } else {
        echo "❌ " . basename($file) . " failed syntax validation:\n";
        echo implode("\n", $output) . "\n";
        $errors++;
    }
}

if ($errors === 0) {
    echo "\n🎉 All files validated successfully!\n";
} else {
    echo "\n⚠️ Validation completed with $errors error(s).\n";
}

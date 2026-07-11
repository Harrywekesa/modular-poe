<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'cbet_poe_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Constants
define('APP_NAME', 'CBET POE System (Modular)');
define('APP_URL', 'http://localhost/APOE/modular-poe/public');
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('CORE_VIEWS_PATH', realpath(__DIR__ . '/../app/Views'));
define('SESSION_TIMEOUT', 3600); // Inactivity timeout in seconds (1 hour)

// Strategy B Active Licenses Configuration
define('LICENSED_MODULES', [
    'poe' => true,            // Student POE uploads, trainer reviews, cover sheets & stamps
    'marks' => true,          // Trainer assessments grading, weighted calculation engine, transcripts
    'verification' => true,   // HOD approvals, Internal Verifier audits, sample analytics
    'backup' => true,         // Native database backups and folder compression
    'imports' => true         // Bulk CSV registration loaders
]);

// Notification & Mail Configuration
define('MAIL_DRIVER', 'log'); // Options: 'log' (logs to file), 'smtp' (secure socket mail), 'mail' (native PHP mail)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 1025); // Default for MailHog or local testing
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_ENCRYPTION', ''); // Options: 'ssl', 'tls', or ''
define('SMTP_FROM_EMAIL', 'no-reply@cbet-poe.local');
define('SMTP_FROM_NAME', 'CBET POE System');

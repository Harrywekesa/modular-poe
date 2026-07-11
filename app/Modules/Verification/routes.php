<?php

return function($router) {
    // Audit Sessions (IV)
    $router->get('/audit', 'App\Modules\Verification\Controllers\AuditController', 'index');
    $router->get('/audit/course', 'App\Modules\Verification\Controllers\AuditController', 'selectCourse');
    $router->get('/audit/unit', 'App\Modules\Verification\Controllers\AuditController', 'selectUnit');
    $router->get('/audit/workspace', 'App\Modules\Verification\Controllers\AuditController', 'workspace');
    $router->get('/audit/setup', 'App\Modules\Verification\Controllers\AuditController', 'setup');
    $router->post('/audit/start', 'App\Modules\Verification\Controllers\AuditController', 'startAudit');
    $router->get('/audit/perform', 'App\Modules\Verification\Controllers\AuditController', 'perform');
    $router->post('/audit/update_sample', 'App\Modules\Verification\Controllers\AuditController', 'updateSample');
    $router->post('/audit/update_baseline', 'App\Modules\Verification\Controllers\AuditController', 'updateBaseline');
    $router->post('/audit/complete', 'App\Modules\Verification\Controllers\AuditController', 'completeAudit');
    $router->get('/audit/report', 'App\Modules\Verification\Controllers\AuditController', 'report');

    // Review Submissions (Trainers/IV)
    $router->get('/review/unit/{unitId}/class/{classId}', 'App\Modules\Verification\Controllers\ReviewController', 'reviewUnit');
    $router->get('/review/unit/{unitId}/{classId}', 'App\Modules\Verification\Controllers\ReviewController', 'reviewUnit');
    $router->post('/review/status', 'App\Modules\Verification\Controllers\ReviewController', 'updateStatus');
    $router->post('/review/verification_update', 'App\Modules\Verification\Controllers\ReviewController', 'updateVerification');
    $router->post('/review/verify', 'App\Modules\Verification\Controllers\ReviewController', 'updateVerification');
    $router->post('/review/bulk', 'App\Modules\Verification\Controllers\ReviewController', 'bulkUpdate');

    // Verification List (IV)
    $router->get('/verification/list/{unitId}/class/{classId}', 'App\Modules\Verification\Controllers\VerificationController', 'listItems');
    $router->get('/verification/list/{unitId}/{classId}', 'App\Modules\Verification\Controllers\VerificationController', 'listItems');
    $router->post('/verification/submit', 'App\Modules\Verification\Controllers\VerificationController', 'submitResult');
    $router->post('/verification/submit_ajax', 'App\Modules\Verification\Controllers\VerificationController', 'submitResultAjax');
    $router->post('/verification/bulk_ajax', 'App\Modules\Verification\Controllers\VerificationController', 'bulkVerifyAjax');

    // Reports Hub & Analytics
    $router->get('/reports', 'App\Modules\Verification\Controllers\ReportController', 'index');
    $router->get('/reports/iv_analytics', 'App\Modules\Verification\Controllers\ReportController', 'ivAnalytics');
    $router->get('/reports/dept_overview', 'App\Modules\Verification\Controllers\ReportController', 'deptOverview');
    $router->get('/reports/iv_detailed', 'App\Modules\Verification\Controllers\ReportController', 'ivDetailedReport');
    
    // Additional report types (just in case they are accessed directly)
    $router->get('/reports/trainer_matrix', 'App\Modules\Verification\Controllers\ReportController', 'trainerMatrix');
    $router->get('/reports/iv_report', 'App\Modules\Verification\Controllers\ReportController', 'ivReport');
    $router->get('/reports/cohort', 'App\Modules\Verification\Controllers\ReportController', 'adminCohortReport');
    $router->get('/reports/student_progress', 'App\Modules\Verification\Controllers\ReportController', 'studentProgress');
};

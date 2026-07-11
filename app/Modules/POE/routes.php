<?php

return function($router) {
    // Student POE
    $router->get('/poe/dashboard', 'App\Modules\POE\Controllers\SubmissionController', 'studentDashboard');
    $router->get('/poe/class/{id}', 'App\Modules\POE\Controllers\SubmissionController', 'viewUnitHelper');
    $router->get('/poe/unit/{id}', 'App\Modules\POE\Controllers\SubmissionController', 'viewUnitPOE');
    $router->post('/poe/upload', 'App\Modules\POE\Controllers\SubmissionController', 'upload');
    $router->get('/poe/view/{id}', 'App\Modules\POE\Controllers\SubmissionController', 'viewEvidence');

    // Previews
    $router->get('/preview/assessment/{id}', 'App\Modules\POE\Controllers\PreviewController', 'assessment');
    $router->get('/preview/submission/{id}', 'App\Modules\POE\Controllers\PreviewController', 'submission');
    $router->get('/preview/download', 'App\Modules\POE\Controllers\PreviewController', 'download');
    $router->get('/preview/document', 'App\Modules\POE\Controllers\PreviewController', 'document');
    $router->get('/preview/serve', 'App\Modules\POE\Controllers\PreviewController', 'serve');

    // Professional Docs
    $router->get('/documents/upload', 'App\Modules\POE\Controllers\ProfessionalDocController', 'uploadView');
    $router->post('/documents/store', 'App\Modules\POE\Controllers\ProfessionalDocController', 'upload');
    $router->post('/documents/reupload', 'App\Modules\POE\Controllers\ProfessionalDocController', 'reupload');
    $router->get('/documents/review', 'App\Modules\POE\Controllers\ProfessionalDocController', 'review');
    $router->post('/documents/status', 'App\Modules\POE\Controllers\ProfessionalDocController', 'updateStatus');
    $router->get('/documents/certificate/{id}', 'App\Modules\POE\Controllers\ProfessionalDocController', 'viewCertificate');
};

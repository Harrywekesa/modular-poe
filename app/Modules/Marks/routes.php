<?php

return function($router) {
    // Assessments Planning
    $router->get('/assessment/manage/{id}', 'App\Modules\Marks\Controllers\AssessmentController', 'manage');
    $router->post('/assessment/store', 'App\Modules\Marks\Controllers\AssessmentController', 'store');
    $router->get('/assessment/delete/{id}', 'App\Modules\Marks\Controllers\AssessmentController', 'delete');

    // Grading & Marksheets
    $router->get('/marks/grade/{unitId}/{classId}/{studentId}', 'App\Modules\Marks\Controllers\MarksController', 'grade_student');
    $router->post('/marks/save', 'App\Modules\Marks\Controllers\MarksController', 'save_marks');
    $router->get('/marks/my_view/{unitId}', 'App\Modules\Marks\Controllers\MarksController', 'my_marks');
    $router->get('/marks/marksheet/{unitId}/{classId}', 'App\Modules\Marks\Controllers\MarksController', 'marksheet');
    $router->post('/marks/submit', 'App\Modules\Marks\Controllers\MarksController', 'submit_marksheet');
    $router->post('/marks/status', 'App\Modules\Marks\Controllers\MarksController', 'update_status');
    $router->get('/marks/approvals', 'App\Modules\Marks\Controllers\MarksController', 'approvals');
    $router->get('/marks/print_result/{unitId}', 'App\Modules\Marks\Controllers\MarksController', 'print_result');
    $router->get('/marks/transcript/{studentId}', 'App\Modules\Marks\Controllers\MarksController', 'transcript');
    $router->get('/marks/class_transcripts/{classId}', 'App\Modules\Marks\Controllers\MarksController', 'class_transcripts');
    $router->get('/marks/bulk_transcript/{classId}', 'App\Modules\Marks\Controllers\MarksController', 'bulk_transcript');
    $router->get('/marks/transcripts', 'App\Modules\Marks\Controllers\MarksController', 'transcripts_hub');
};

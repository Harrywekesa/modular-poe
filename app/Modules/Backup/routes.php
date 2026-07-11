<?php

return function($router) {
    $router->get('/settings/backup', 'App\Modules\Backup\Controllers\BackupController', 'index');
    $router->post('/settings/backup/generate', 'App\Modules\Backup\Controllers\BackupController', 'generate');
    $router->get('/settings/backup/download/{file}', 'App\Modules\Backup\Controllers\BackupController', 'download');
    $router->post('/settings/backup/delete/{file}', 'App\Modules\Backup\Controllers\BackupController', 'delete');
};

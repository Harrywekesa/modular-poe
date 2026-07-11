<?php

return function($router) {
    $router->get('/bulk-imports', 'App\Modules\Imports\Controllers\BulkImportController', 'index');
};

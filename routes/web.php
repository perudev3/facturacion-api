<?php

use Illuminate\Support\Facades\Route;

// Panel visual de administración. La API REST mantiene sus rutas y middleware en routes/api.php.
Route::view('/', 'panel')->name('panel.home');
Route::view('/panel', 'panel')->name('panel.index');

// Swagger UI continúa disponible para integraciones técnicas.
Route::redirect('/docs', '/docs/index.html');

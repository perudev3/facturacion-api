<?php

use Illuminate\Support\Facades\Route;

// Landing comercial pública: renderiza directamente la vista Blade.
Route::get('/landing', function () {
    return view('landing');
})->name('landing');

// Panel visual de administración. La API REST mantiene sus rutas y middleware en routes/api.php.
Route::view('/', 'panel')->name('panel.home');
Route::view('/panel', 'panel')->name('panel.index');

// Swagger UI continúa disponible para integraciones técnicas.
Route::redirect('/docs', '/docs/index.html');

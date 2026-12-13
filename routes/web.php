<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'description' => 'API de facturación electrónica SUNAT (UBL 2.1) con Greenter',
    'docs' => url('/docs'),
    'health' => url('/up'),
]));

// Swagger UI (archivos en public/docs)
Route::redirect('/docs', '/docs/index.html');

<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CompanyProfileController;
use App\Http\Controllers\Api\CompanyTokenController;\nuse App\Http\Controllers\Api\PlanController;\nuse App\Http\Controllers\Api\PlanUsageController;
use App\Http\Controllers\Api\DespatchController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\SaleDocumentController;
use App\Http\Controllers\Api\SeriesController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\VoidedController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1) Autenticación del panel (usuarios que administran empresas)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('catalogs', [CatalogController::class, 'index']);
Route::get('catalogs/{name}', [CatalogController::class, 'show']);

/*
|--------------------------------------------------------------------------
| 2) Panel: empresas, certificados, establecimientos, series y tokens
|    Header: Authorization: Bearer {token de usuario}
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'panel'])->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::middleware('superadmin')->prefix('admin')->group(function () {
        Route::get('users', [AuthController::class, 'index']);
        Route::post('users', [AuthController::class, 'store']);
        Route::put('users/{user}/password', [AuthController::class, 'updatePanelUser']);\n        Route::get('plans', [PlanController::class, 'index']);\n        Route::post('plans', [PlanController::class, 'store']);\n        Route::put('plans/{plan}', [PlanController::class, 'update']);\n        Route::delete('plans/{plan}', [PlanController::class, 'destroy']);\n        Route::put('users/{user}/plan', [PlanController::class, 'assign']);
    });

    Route::apiResource('companies', CompanyController::class);
    Route::post('companies/{company}/logo', [CompanyController::class, 'uploadLogo']);

    Route::post('companies/{company}/certificate', [CertificateController::class, 'store']);
    Route::delete('companies/{company}/certificate', [CertificateController::class, 'destroy']);

    Route::get('companies/{company}/tokens', [CompanyTokenController::class, 'index']);
    Route::post('companies/{company}/tokens', [CompanyTokenController::class, 'store']);
    Route::delete('companies/{company}/tokens/{token}', [CompanyTokenController::class, 'destroy']);

    Route::get('companies/{company}/branches', [BranchController::class, 'index']);
    Route::post('companies/{company}/branches', [BranchController::class, 'store']);
    Route::put('companies/{company}/branches/{branch}', [BranchController::class, 'update']);
    Route::delete('companies/{company}/branches/{branch}', [BranchController::class, 'destroy']);

    Route::get('companies/{company}/series', [SeriesController::class, 'index']);
    Route::post('companies/{company}/series', [SeriesController::class, 'store']);
    Route::put('companies/{company}/series/{series}', [SeriesController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| 3) API de emisión v1 (la consumen POS, web, apps móviles, ERP...)
|    Header: Authorization: Bearer {token de empresa}
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->middleware(['auth:sanctum', 'company', 'throttle:120,1'])->group(function () {
    Route::get('company', [CompanyProfileController::class, 'show']);\n    Route::get('usage', [PlanUsageController::class, 'show']);

    // Emisión
    Route::post('invoices', [SaleDocumentController::class, 'invoice'])->name('invoices.store');
    Route::post('receipts', [SaleDocumentController::class, 'receipt'])->name('receipts.store');
    Route::post('credit-notes', [SaleDocumentController::class, 'creditNote'])->name('credit-notes.store');
    Route::post('debit-notes', [SaleDocumentController::class, 'debitNote'])->name('debit-notes.store');

    // Consulta y acciones
    Route::get('documents', [DocumentController::class, 'index']);
    Route::get('documents/find/{type}/{number}', [DocumentController::class, 'findByNumber'])->where('type', '01|03|07|08');
    Route::get('documents/{document}', [DocumentController::class, 'show']);
    Route::post('documents/{document}/send', [DocumentController::class, 'send']);
    Route::post('documents/{document}/consult-cdr', [DocumentController::class, 'consultCdr']);
    Route::post('documents/{document}/void', [DocumentController::class, 'void']);
    Route::get('documents/{document}/xml', [DocumentController::class, 'xml'])->name('documents.xml');
    Route::get('documents/{document}/cdr', [DocumentController::class, 'cdr'])->name('documents.cdr');
    Route::get('documents/{document}/pdf', [DocumentController::class, 'pdf'])->name('documents.pdf');

    // Guías de remisión remitente (GRE)
    Route::get('despatches', [DespatchController::class, 'index']);
    Route::post('despatches', [DespatchController::class, 'store']);
    Route::get('despatches/{despatch}', [DespatchController::class, 'show']);
    Route::post('despatches/{despatch}/send', [DespatchController::class, 'send']);
    Route::post('despatches/{despatch}/status', [DespatchController::class, 'status']);
    Route::get('despatches/{despatch}/xml', [DespatchController::class, 'xml'])->name('despatches.xml');
    Route::get('despatches/{despatch}/cdr', [DespatchController::class, 'cdr'])->name('despatches.cdr');
    Route::get('despatches/{despatch}/pdf', [DespatchController::class, 'pdf'])->name('despatches.pdf');

    // Resumen diario de boletas
    Route::get('summaries', [SummaryController::class, 'index']);
    Route::post('summaries', [SummaryController::class, 'store']);
    Route::get('summaries/{summary}', [SummaryController::class, 'show']);
    Route::post('summaries/{summary}/status', [SummaryController::class, 'status']);
    Route::get('summaries/{summary}/cdr', [SummaryController::class, 'cdr']);

    // Comunicaciones de baja
    Route::get('voided', [VoidedController::class, 'index']);
    Route::post('voided', [VoidedController::class, 'store']);
    Route::get('voided/{voided}', [VoidedController::class, 'show']);
    Route::post('voided/{voided}/status', [VoidedController::class, 'status']);
    Route::get('voided/{voided}/cdr', [VoidedController::class, 'cdr']);
});

<?php

use App\Http\Controllers\AccountManagementController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\IncidentBlotterController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ResidentProfileController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/photos/{filename}', function (string $filename) {
    $safeFilename = basename($filename);

    // 1. Check if it's an uploaded event photo
    $uploadPath = public_path('uploads/events/'.$safeFilename);
    if (File::exists($uploadPath)) {
        return response()->file($uploadPath, [
            'Content-Type' => File::mimeType($uploadPath),
        ]);
    }

    // 2. Check fallback/static photos in resources/photos
    $resourcePath = resource_path('photos/'.$safeFilename);
    if (File::exists($resourcePath)) {
        return response()->file($resourcePath, [
            'Content-Type' => File::mimeType($resourcePath),
        ]);
    }

    abort(404);
})->where('filename', '.*')->name('public.photos');

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/incident-reporting', [PublicPageController::class, 'incident'])->name('public.incidents');
Route::post('/incident-reporting', [PublicPageController::class, 'submitIncidentReport'])->name('public.incidents.submit');
Route::get('/document-requests', [PublicPageController::class, 'documents'])->name('public.documents');
Route::post('/document-requests', [PublicPageController::class, 'submitDocumentRequest'])->name('public.documents.submit');
Route::get('/documents/track', [DocumentRequestController::class, 'trackDocumentStatus'])->name('public.documents.track');
Route::get('/event-registration', [PublicPageController::class, 'events'])->name('public.events');
Route::post('/event-registration', [EventRegistrationController::class, 'store'])->name('public.events.submit');

Route::get('/verify/document/{hash}', [DocumentRequestController::class, 'verifyPublicDocument'])->name('document.verify');

Route::get('/admin/login', [AdminAuthController::class, 'loginForm'])->name('admin.login');
Route::get('/admin/register', [AdminAuthController::class, 'registerForm'])->name('admin.register');
Route::post('/admin/register', [AdminAuthController::class, 'register'])->name('admin.register.submit');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['admin.inactivity'])->group(function () {
    Route::get('/admin', [DashboardController::class, 'dashboard'])->name('admin.dashboard');

    // Resident Management
    Route::post('/admin/residents', [ResidentProfileController::class, 'store'])->name('admin.residents.store');
    Route::post('/admin/residents/assign-household', [ResidentProfileController::class, 'assignHousehold'])->name('admin.residents.assign-household');
    Route::post('/admin/residents/update', [ResidentProfileController::class, 'update'])->name('admin.residents.update');
    Route::post('/admin/residents/verify', [ResidentProfileController::class, 'verify'])->name('admin.residents.verify');

    // Document Requests
    Route::post('/admin/document-requests/approve', [DocumentRequestController::class, 'approveDocumentRequest'])->name('admin.documents.approve');
    Route::post('/admin/document-requests/status', [DocumentRequestController::class, 'updateDocumentStatus'])->name('admin.documents.update-status-legacy');
    Route::post('/admin/documents/update-status', [DocumentRequestController::class, 'updateDocumentStatus'])->name('admin.documents.update-status');
    Route::get('/admin/documents/{request_id}/print', [DocumentRequestController::class, 'printDocument'])->name('admin.documents.print');

    // Events & Attendance
    Route::post('/admin/events', [EventController::class, 'store'])->name('admin.events.store');
    Route::get('/admin/events/{event_id}/edit', [EventController::class, 'edit'])->name('admin.events.edit');
    Route::put('/admin/events/{event_id}', [EventController::class, 'update'])->name('admin.events.update');
    Route::delete('/admin/events/{event_id}', [EventController::class, 'destroy'])->name('admin.events.destroy');
    Route::get('/admin/events/{event_id}/print', [EventController::class, 'printAttendees'])->name('admin.events.print');

    // Incident Blotter & Case Monitoring
    Route::get('/admin/incidents/{incident_id}/review', [IncidentBlotterController::class, 'reviewIncident'])->name('admin.incidents.review');
    Route::get('/admin/incidents/{incident_id}/print', [IncidentBlotterController::class, 'printIncident'])->name('admin.incidents.print');
    Route::patch('/admin/incidents/{incident_id}/status', [IncidentBlotterController::class, 'updateIncidentStatus'])->name('admin.incidents.update-status');
    Route::post('/admin/incidents/update-severity', [IncidentBlotterController::class, 'updateSeverity'])->name('admin.incidents.severity');

    // Super Admin Severity Presets & Pre-Defined Incident Categories
    Route::post('/admin/severities/store', [IncidentBlotterController::class, 'storeSeverityPreset'])->name('admin.severities.store');
    Route::post('/admin/severities/update', [IncidentBlotterController::class, 'updateSeverityPreset'])->name('admin.severities.update');
    Route::post('/admin/incident-types/store', [IncidentBlotterController::class, 'storeIncidentCategory'])->name('admin.incident-types.store');
    Route::post('/admin/incident-types/default-severity', [IncidentBlotterController::class, 'updateCategoryDefaultSeverity'])->name('admin.incident-types.severity');
    Route::delete('/admin/incident-types/{category_id}', [IncidentBlotterController::class, 'destroyIncidentCategory'])->name('admin.incident-types.destroy');

    // Super Admin Official Account Management
    Route::post('/admin/accounts/store', [AccountManagementController::class, 'store'])->name('admin.accounts.store');
    Route::post('/admin/accounts/change-password', [AccountManagementController::class, 'changePassword'])->name('admin.accounts.changePassword');

    // Temporary Diagnostic Log Viewer (remove after testing)
    Route::get('/admin/debug-log', function () {
        $logFile = storage_path('logs/laravel.log');
        if (! file_exists($logFile)) {
            return 'No laravel.log file found yet.';
        }
        $lines = array_slice(file($logFile), -50);
        return '<pre style="font-size:12px;white-space:pre-wrap;background:#0f172a;color:#e2e8f0;padding:16px;">' . e(implode('', $lines)) . '</pre>';
    });
});

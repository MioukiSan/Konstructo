<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WebPortalController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\Applicant\ApplicationController;

Route::get('/', [WebPortalController::class, 'welcome']);

Route::middleware(['auth', 'hub.session'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
});

Route::middleware(['auth', 'hub.session'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereUuid('id');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
});

require __DIR__.'/auth.php';

Route::post('/staff/applications/{id}/ownership-remark', [App\Http\Controllers\Staff\ApplicationController::class, 'sendOwnershipRemark'])
    ->middleware(['auth', 'hub.session', 'role:staff,admin']);

    
// Staff UI and API Routes - ORDER MATTERS! Put specific routes FIRST
Route::prefix('staff')->name('staff.')->middleware(['auth', 'hub.session', 'role:staff,admin'])->group(function () {
      Route::get('/fast-load/application/{id}', [App\Http\Controllers\Api\FastLoadController::class, 'getApplicationData'])
        ->name('fast-load.application');
    Route::post('/fast-load/clear-cache/{id}', [App\Http\Controllers\Api\FastLoadController::class, 'clearCache'])
        ->name('fast-load.clear-cache');
    Route::post('/fast-load/clear-application-cache/{id}', [App\Http\Controllers\Api\FastLoadController::class, 'clearApplicationCache'])
        ->name('fast-load.clear-application-cache');
     Route::post('/applications/{id}/notify-staff-status-change', [App\Http\Controllers\Staff\ApplicationController::class, 'notifyStaffStatusChange'])
        ->name('applications.notify-staff-status-change');
   // ========== SPECIFIC API ROUTES FIRST (before wildcard routes) ==========
    Route::get('/applications/data', [App\Http\Controllers\Staff\ApplicationController::class, 'index'])->name('applications.data');
    Route::get('/applications/export', [App\Http\Controllers\Staff\ApplicationController::class, 'export'])->name('applications.export');
    Route::get('/applications/stats', [App\Http\Controllers\Staff\DashboardController::class, 'getStats'])->name('applications.stats');
    Route::get('/applications/weekly-trend', [App\Http\Controllers\Staff\DashboardController::class, 'getWeeklyTrend'])->name('applications.weekly-trend');
    Route::get('/applications/trend-data', [App\Http\Controllers\Staff\DashboardController::class, 'getTrendData'])->name('applications.trend-data');  // ADD THIS
    Route::get('/applications/daily-data', [App\Http\Controllers\Staff\DashboardController::class, 'getDailyData'])->name('applications.daily-data');      // ADD THIS
    Route::get('/applications/recent-activities', [App\Http\Controllers\Staff\DashboardController::class, 'getRecentActivities'])->name('applications.recent-activities');
    Route::get('/applications/upcoming-deadlines', [App\Http\Controllers\Staff\DashboardController::class, 'getUpcomingDeadlines'])->name('applications.upcoming-deadlines');
    Route::post('/applications/restore-multiple', [App\Http\Controllers\Staff\ApplicationController::class, 'restoreMultiple'])->name('applications.restore-multiple');
    Route::get('/applications/{id}/fsec-file', [App\Http\Controllers\Staff\ApplicationController::class, 'downloadFsecFile'])->whereNumber('id')->name('applications.fsec-file');

    // ========== OWNERSHIP VERIFICATIONS DASHBOARD ROUTE ==========
    Route::get('/ownership-verifications/dashboard', [App\Http\Controllers\Staff\DashboardController::class, 'getOwnershipVerificationsForDashboard']);
    
     Route::get('/current-user', [WebPortalController::class, 'staffCurrentUser'])->name('current-user');

    // ========== VERIFIED OWNERSHIP DOCUMENTS API ROUTE ==========
    Route::get('/ownership-verifications/verified-data', [App\Http\Controllers\Staff\DashboardController::class, 'getVerifiedOwnershipDocuments']);
    Route::get('/dashboard/staff-performance', [App\Http\Controllers\Staff\DashboardController::class, 'getStaffPerformance'])->name('dashboard.staff-performance');
    
    // ========== VERIFIED OWNERSHIP DOCUMENTS PAGE ==========
    Route::view('/ownership-verifications/verified', 'staff.verified-ownership');
// Inside staff middleware group, add:

// ========== TREASURER PAYMENT ASSESSMENTS ROUTES ==========
Route::get('/payment-assessments/data', [App\Http\Controllers\Staff\TreasurerController::class, 'getPaymentAssessments'])->name('payment-assessments.data');
Route::post('/payment-assessments/{id}/payment-order', [App\Http\Controllers\Staff\TreasurerController::class, 'addPaymentOrder'])->name('payment-assessments.add-payment-order');
Route::delete('/payment-orders/{id}', [App\Http\Controllers\Staff\TreasurerController::class, 'deletePaymentOrder'])->name('payment-orders.delete');
Route::get('/payment-assessments/monthly-collection', [App\Http\Controllers\Staff\TreasurerController::class, 'getMonthlyCollection'])->name('payment-assessments.monthly-collection');
Route::get('/payment-assessments/export', [App\Http\Controllers\Staff\TreasurerController::class, 'exportPaymentAssessments'])->name('payment-assessments.export');
    // ========== PAYMENT ASSESSMENTS PAGE (TREASURER) ==========
Route::view('/payment-assessments', 'staff.payment-assessments')->name('payment.assessments');
    // ========== POSITION MANAGEMENT ROUTES ==========
    Route::prefix('position')->name('position.')->group(function () {
        Route::post('/update', [App\Http\Controllers\Staff\PositionController::class, 'update'])->name('update');
        Route::get('/get', [App\Http\Controllers\Staff\PositionController::class, 'getPosition'])->name('get');
    });
    
    // ========== BFP ROUTES ==========
    Route::get('/position/check', [App\Http\Controllers\Staff\ApplicationController::class, 'getUserPosition'])->name('position.check');
    Route::get('/applications/{id}/bfp-data', [App\Http\Controllers\Staff\ApplicationController::class, 'getBfpData']);
    Route::post('/applications/{id}/upload-fsec', [App\Http\Controllers\Staff\ApplicationController::class, 'uploadFSEC']);
    Route::delete('/applications/{id}/delete-fsec', [App\Http\Controllers\Staff\ApplicationController::class, 'deleteFSEC']);
    Route::post('/applications/{id}/bfp-comments', [App\Http\Controllers\Staff\ApplicationController::class, 'saveBFPComments']);
    
    // ========== CPDO ROUTES ==========
    Route::get('/applications/{id}/cpdo-status', [App\Http\Controllers\Staff\ApplicationController::class, 'getCPDOStatus'])->name('applications.cpdo-status');
    Route::post('/applications/{id}/cpdo-decision', [App\Http\Controllers\Staff\ApplicationController::class, 'submitCPDODecision'])->name('applications.cpdo-decision');
    Route::post('/applications/{id}/cpdo-assessment', [App\Http\Controllers\Staff\ApplicationController::class, 'saveCPDOAssessment'])->name('applications.cpdo-assessment');
    Route::get('/applications/{id}/cpdo-assessment', [App\Http\Controllers\Staff\ApplicationController::class, 'getCPDOAssessment'])->name('applications.get-cpdo-assessment');
    
    // ========== PAYMENT PROOF ROUTES (STAFF) ==========
    Route::post('/payment-proof/{id}/verify', [App\Http\Controllers\Staff\PaymentProofController::class, 'verify'])->name('payment-proof.verify');
    Route::post('/payment-proof/{id}/reject', [App\Http\Controllers\Staff\PaymentProofController::class, 'reject'])->name('payment-proof.reject');
    Route::get('/applications/{applicationId}/payment-proof', [App\Http\Controllers\Staff\PaymentProofController::class, 'getPaymentProof'])->name('applications.payment-proof');
    
    // ========== CREATE PAYMENT PROOF WITHOUT OR ==========
    Route::post('/applications/{id}/create-payment-proof', [App\Http\Controllers\Staff\PaymentProofController::class, 'createPaymentProof']);
    
    // ========== CPDO CERTIFICATE UPLOAD ROUTES ==========
    Route::post('/payment-proof/{id}/upload-certificate', [App\Http\Controllers\Staff\PaymentProofController::class, 'uploadCertificate'])->name('payment-proof.upload-certificate');
    Route::delete('/payment-proof/{id}/remove-certificate', [App\Http\Controllers\Staff\PaymentProofController::class, 'removeCertificate'])->name('payment-proof.remove-certificate');
    
    // ========== VIEW ROUTES ==========
    Route::view('/dashboard', 'staff.dashboard')->name('dashboard');
    Route::get('/settings', [WebPortalController::class, 'staffSettings'])->name('settings');
    Route::get('/logs/export', [WebPortalController::class, 'staffLogsExport'])->name('logs.export');
    Route::get('/application-details/{id}', [WebPortalController::class, 'staffApplicationDetails'])->name('application.details');
    Route::get('/applications/{id}/activity-history', [WebPortalController::class, 'staffActivityHistory'])->name('activity-history');
    Route::view('/applications', 'staff.applications')->name('applications');
    
    // ========== APPLICATIONS CRUD ROUTES (with ID - these come AFTER specific routes) ==========
    Route::get('/applications/{id}', [App\Http\Controllers\Staff\ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications', [App\Http\Controllers\Staff\ApplicationController::class, 'store'])->name('applications.store');
    Route::put('/applications/{id}/status', [App\Http\Controllers\Staff\ApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::delete('/applications/{id}', [App\Http\Controllers\Staff\ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::post('/applications/{id}/request-missing-documents', [App\Http\Controllers\Staff\ApplicationController::class, 'requestMissingDocuments']);
    Route::post('/applications/{id}/note', [App\Http\Controllers\Staff\ApplicationController::class, 'addNote'])->name('applications.note');
    Route::post('/applications/{id}/verify-documents', [App\Http\Controllers\Staff\ApplicationController::class, 'verifyDocuments'])->name('applications.verify-documents');
    Route::get('/applications/{id}/review-activities', [App\Http\Controllers\Staff\ApplicationController::class, 'getReviewActivities'])->name('applications.review-activities');
    Route::post('/applications/{id}/assessment', [App\Http\Controllers\Staff\ApplicationController::class, 'saveAssessment'])->name('applications.save-assessment');
    Route::get('/applications/{id}/assessment', [App\Http\Controllers\Staff\ApplicationController::class, 'getAssessment'])->name('applications.get-assessment');
    Route::post('/applications/{id}/archive', [App\Http\Controllers\Staff\ApplicationController::class, 'archive'])->name('applications.archive');
    Route::post('/applications/{id}/restore', [App\Http\Controllers\Staff\ApplicationController::class, 'restore'])->name('applications.restore');
    Route::get('/applications/{id}/ownership', [App\Http\Controllers\Staff\ApplicationController::class, 'getOwnershipData'])->name('applications.ownership');
    Route::post('/applications/{id}/verify-ownership-document', [App\Http\Controllers\Staff\ApplicationController::class, 'verifyOwnershipDocument'])->name('applications.verify-ownership-document');
    
    // ========== SURVEY ROUTES ==========
    Route::view('/surveys', 'staff.surveys')->name('surveys');
    Route::get('/surveys/data', [App\Http\Controllers\Staff\ApplicationController::class, 'getSurveys'])->name('surveys.data');
    Route::get('/surveys/export', [App\Http\Controllers\Staff\ApplicationController::class, 'exportSurveys'])->name('surveys.export');

    // ========== CPDO RATINGS ROUTES (STAFF) ==========
    Route::get('/cpdo-ratings/data', [App\Http\Controllers\Staff\ApplicationController::class, 'getCPDORatings'])->name('cpdo-ratings.data');
    Route::get('/cpdo-ratings/stats', [App\Http\Controllers\Staff\ApplicationController::class, 'getCPDORatingsStats'])->name('cpdo-ratings.stats');
    Route::get('/cpdo-ratings/export', [App\Http\Controllers\Staff\ApplicationController::class, 'exportCPDORatings'])->name('cpdo-ratings.export');
    
    // ========== ARCHIVE ROUTES ==========
    Route::view('/archived-applications', 'staff.archived-applications')->name('archived-applications');
    Route::get('/archived-applications/data', [App\Http\Controllers\Staff\ApplicationController::class, 'getArchivedApplications'])->name('archived-applications.data');
    Route::get('/archived-applications/export', [App\Http\Controllers\Staff\ApplicationController::class, 'exportArchived'])->name('archived-applications.export');
    
    Route::get('/dashboard/export', [App\Http\Controllers\Staff\DashboardController::class, 'exportDashboard'])->name('dashboard.export');

    // ========== USER MANUAL ROUTE ==========
    Route::view('/user-manual', 'user-manual.index')->name('user-manual');
});

// Applicant UI Routes
Route::prefix('applicant')->name('applicant.')->middleware(['auth', 'hub.session', 'role:applicant'])->group(function () {
    // View routes
    Route::view('/applications', 'applicant.applications')->name('applications');
    Route::view('/dashboard', 'applicant.dashboard')->name('dashboard');
    Route::view('/buildingpermit-preview', 'applicant.buildingpermit-preview')->name('building-permit.preview');
    Route::get('/application-details/{id}', [WebPortalController::class, 'applicantApplicationDetails'])->name('application.details');
    Route::get('/applications/{id}/activity-history', [WebPortalController::class, 'applicantActivityHistory'])->name('activity-history');
    Route::get('/applications/{id}/ownership-remarks', [App\Http\Controllers\Applicant\ApplicationController::class, 'getOwnershipRemarks'])->name('applications.ownership-remarks');
    // Add this inside the applicant middleware group
Route::get('/payment-orders/{applicationId}', [App\Http\Controllers\Applicant\ApplicationController::class, 'getPaymentOrders'])->name('payment-orders.get');
    // ========== STEP ROUTES ==========
    Route::get('/application/step1', [WebPortalController::class, 'applicantStep1'])->name('application.step1');
    Route::get('/application/step2', [WebPortalController::class, 'applicantStep2'])->name('application.step2');
    Route::get('/application/step3', [WebPortalController::class, 'applicantStep3'])->name('application.step3');
    Route::get('/application/step4', [WebPortalController::class, 'applicantStep4'])->name('application.step4');
    Route::get('/application/step5', [WebPortalController::class, 'applicantStep5'])->name('application.step5');
    
    // ========== API ROUTES ==========
    Route::get('/applications/data', [ApplicationController::class, 'index'])->name('applications.data');
    Route::get('/applications/stats', [ApplicationController::class, 'getStats'])->name('applications.stats');
    Route::get('/applications/check-number', [ApplicationController::class, 'checkApplicationNumber'])->name('applications.check-number');
    Route::get('/applications/{id}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::get('/applications/{id}/ownership', [ApplicationController::class, 'getOwnershipData'])->name('applications.ownership');
    Route::get('/applications/{id}/review-activities', [ApplicationController::class, 'getReviewActivities'])->name('applications.review-activities');
    Route::get('/applications/{id}/assessment', [WebPortalController::class, 'applicantAssessment'])->name('applications.assessment');
    Route::get('/applications/{id}/bfp-data', [WebPortalController::class, 'applicantBfpData'])->name('applications.bfp-data');
    Route::get('/applications/{id}/cpdo-status', [WebPortalController::class, 'applicantCpdoStatus'])->name('applications.cpdo-status');
    Route::get('/applications/{id}/cpdo-assessment', [WebPortalController::class, 'applicantCpdoAssessment'])->name('applications.cpdo-assessment');
    Route::delete('/applications/{id}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::get('/applications/{id}/certificates', [ApplicationController::class, 'getCertificates'])->name('applications.certificates');
    
    // ========== PAYMENT PROOF ROUTES (APPLICANT) ==========
    Route::post('/payment-proof/upload', [App\Http\Controllers\Applicant\PaymentProofController::class, 'upload'])->name('payment-proof.upload');
    Route::get('/payment-proof/{applicationId}', [App\Http\Controllers\Applicant\PaymentProofController::class, 'getPaymentProof'])->name('payment-proof.get');
    
    // Survey routes
    Route::post('/survey/submit', [ApplicationController::class, 'submitSurvey'])->name('survey.submit');
    Route::get('/survey/pending', [ApplicationController::class, 'getPendingSurveys'])->name('survey.pending');
    
    // ========== APPLICATION DOCUMENT ROUTES ==========
    Route::post('/application/store-link', [App\Http\Controllers\ApplicationDocumentController::class, 'storeLink'])->name('application.store-link');
    Route::post('/application/store-links', [App\Http\Controllers\ApplicationDocumentController::class, 'storeLinks'])->name('application.store-links');
    Route::get('/application/status', [App\Http\Controllers\ApplicationDocumentController::class, 'checkStatus'])->name('application.status');
    Route::get('/application/limit-info', [ApplicationController::class, 'getLimitInfo'])->name('application.limit-info');
    Route::get('/application/details', [App\Http\Controllers\ApplicationDocumentController::class, 'getApplicationDetails'])->name('application.details');
    Route::post('/application/create-draft', [ApplicationController::class, 'createDraft'])->name('application.create-draft');
   Route::post('/application/submit', [ApplicationController::class, 'submitApplication'])->name('application.submit');
    Route::post('/application/generate-number', [ApplicationController::class, 'generateApplicationNumber'])->name('application.generate-number');
    Route::get('/application/{id}/check-number', [ApplicationController::class, 'checkApplicationHasNumber'])->name('application.check-number');
    Route::post('/application/save-edited-pdf', [ApplicationController::class, 'saveEditedPdf'])->name('application.save-edited-pdf');
    Route::post('/application/save-ownership', [ApplicationController::class, 'saveOwnership'])->name('application.save-ownership');
    Route::post('/application/save-project-info', [ApplicationController::class, 'saveProjectInfo'])->name('application.save-project-info');
    Route::post('/application/step3/complete', [ApplicationController::class, 'completeStep2'])->name('application.step3.complete');
    Route::post('/application/step4/complete', [ApplicationController::class, 'completeStep3'])->name('application.step4.complete');

    Route::post('/cpdo-rating/submit', [ApplicationController::class, 'submitCPDORating'])->name('cpdo-rating.submit');
    Route::get('/cpdo-rating/check/{id}', [ApplicationController::class, 'checkCPDORating'])->name('cpdo-rating.check');
    
    // ========== PRINT ROUTE - ONLY PRINT ROUTE HERE ==========
    Route::get('/print-receipt/{id}', [ApplicationController::class, 'printCPDOAssessment'])->name('print-receipt');
});

// Admin routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'hub.session', 'role:admin'])->group(function () {
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('/applications', 'admin.applications')->name('applications');
    Route::get('/applications/{id}/activity-history', [WebPortalController::class, 'adminActivityHistory'])->name('activity-history');
    Route::view('/archived-applications', 'admin.archived-applications')->name('archived-applications');
    Route::get('/archived-applications/data', [App\Http\Controllers\Admin\ApplicationController::class, 'getArchivedApplications'])->name('archived-applications.data');
    Route::get('/archived-applications/export', [App\Http\Controllers\Admin\ApplicationController::class, 'exportArchived'])->name('archived-applications.export');
    Route::post('/applications/{id}/restore', [App\Http\Controllers\Admin\ApplicationController::class, 'restoreArchivedApplication'])->name('applications.restore');
    Route::post('/applications/restore-multiple', [App\Http\Controllers\Admin\ApplicationController::class, 'restoreMultipleArchivedApplications'])->name('applications.restore-multiple');
    Route::delete('/applications/{id}/permanent-delete', [App\Http\Controllers\Admin\ApplicationController::class, 'permanentDelete'])->name('applications.permanent-delete');
    Route::get('/dashboard/stats', [App\Http\Controllers\Admin\DashboardController::class, 'getStats'])->name('dashboard.stats');
    Route::get('/dashboard/trend', [App\Http\Controllers\Admin\DashboardController::class, 'getTrend'])->name('dashboard.trend');
    Route::get('/staff/performance', [App\Http\Controllers\Admin\StaffPerformanceController::class, 'getPerformance'])->name('staff.performance');
    Route::get('/announcements', [App\Http\Controllers\Admin\AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/all', [App\Http\Controllers\Admin\AnnouncementController::class, 'all'])->name('announcements.all');
    Route::post('/announcements', [App\Http\Controllers\Admin\AnnouncementController::class, 'store'])->name('announcements.store');
    Route::put('/announcements/{id}', [App\Http\Controllers\Admin\AnnouncementController::class, 'update'])->name('announcements.update');
    Route::delete('/announcements/{id}', [App\Http\Controllers\Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    Route::get('/dashboard/export', [App\Http\Controllers\Admin\DashboardController::class, 'exportDashboard'])->name('dashboard.export');
    Route::get('/applications/data', [App\Http\Controllers\Admin\ApplicationController::class, 'index'])->name('applications.data');
    Route::get('/applications/export', [App\Http\Controllers\Admin\ApplicationController::class, 'export'])->name('applications.export');
    Route::get('/applications/{id}', [App\Http\Controllers\Admin\ApplicationController::class, 'show'])->name('applications.show');
    Route::put('/applications/{id}/status', [App\Http\Controllers\Admin\ApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::delete('/applications/{id}', [App\Http\Controllers\Admin\ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::post('/applications/{id}/archive', [App\Http\Controllers\Admin\ApplicationController::class, 'archive'])->name('applications.archive');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::get('/logs/export', [SettingsController::class, 'exportLogs'])->name('logs.export');

    // ========== USER MANUAL ROUTE ==========
    Route::view('/user-manual', 'user-manual.index')->name('user-manual');
});

// Dashboard route with role-based redirect
Route::get('/dashboard', [WebPortalController::class, 'dashboard'])
    ->middleware(['auth', 'hub.session'])
    ->name('dashboard');

Route::middleware(['auth', 'hub.session'])->group(function () {
    Route::get('/profile/avatar-info', [App\Http\Controllers\ProfileController::class, 'getAvatarInfo'])->name('profile.avatar.info');
    Route::get('/profile/info', [WebPortalController::class, 'profileInfo'])->name('profile.info');

    Route::view('/chat', 'chat.index')->name('chat');
    Route::post('/api/chat/send', [\App\Http\Controllers\Api\ChatController::class, 'send'])
        ->middleware('throttle:20,1')
        ->name('api.chat.send');
    Route::get('/announcements/feed', [App\Http\Controllers\Admin\AnnouncementController::class, 'feed'])->name('announcements.feed');

    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store']);
    Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
    Route::post('/conversations/create', [ConversationController::class, 'createOnly']);

    Route::get('/users/list', [WebPortalController::class, 'usersList']);
});

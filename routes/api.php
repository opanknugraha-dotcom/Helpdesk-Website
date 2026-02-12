<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Tanpa Login)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

/** * TESTING: Route Staff dipindah ke luar middleware agar bisa diakses langsung 
 * untuk memastikan data muncul di tabel Vue.
 */
// Ganti bagian route staff menjadi seperti ini:
Route::get('/staff', [StaffController::class, 'index']);
Route::post('/staff', [StaffController::class, 'store']);
Route::post('/staff/{id}', [StaffController::class, 'update']); // Gunakan POST di sini
Route::delete('/staff/{id}', [StaffController::class, 'destroy']);

Route::get('/playlists', [PlaylistController::class, 'index']);
Route::post('/playlists', [PlaylistController::class, 'store']);

Route::get('/test-email-config', function() {
        return [
            'admin_notification_email_config' => config('mail.admin_notification_email'),
            'admin_notification_email_env' => env('ADMIN_NOTIFICATION_EMAIL'),
            'mail_from_address' => config('mail.from.address'),
            'mail_from_name' => config('mail.from.name'),
            'mail_host' => config('mail.mailers.smtp.host'),
            'mail_port' => config('mail.mailers.smtp.port'),
            'mail_username' => config('mail.mailers.smtp.username') ? 'SET' : 'NOT SET',
            'mail_password' => config('mail.mailers.smtp.password') ? 'SET' : 'NOT SET',
            'mail_encryption' => config('mail.mailers.smtp.encryption'),
        ];
    });

/*
|--------------------------------------------------------------------------
| Protected Routes (Harus Login / Pakai Token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    

    Route::get('/dashboard/statistics', [DashboardController::class, 'getStatistics']);

    // Ticket Routes
    Route::get('/ticket', [TicketController::class, 'index']);
    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar']);

    // Ticket
    Route::get('/tickets', [TicketController::class, 'index']);    
    Route::get('/ticket/{code}', [TicketController::class, 'show']);
    
    Route::post('/ticket', [TicketController::class, 'store']);
    Route::put('/ticket/{code}/status', [TicketController::class, 'updateStatus']);
    Route::post('/ticket-reply/{code}', [TicketController::class, 'storeReply']);

    // Knowledge Routes
    Route::get('/knowledge', [KnowledgeController::class, 'index']);
    Route::post('/knowledge', [KnowledgeController::class, 'store']);
    Route::get('/knowledge/{id}', [KnowledgeController::class, 'show']);
    Route::put('/knowledge/{id}', [KnowledgeController::class, 'update']);
    Route::delete('/knowledge/{id}', [KnowledgeController::class, 'destroy']);
    Route::post('/ticket/{code}/reply', [TicketController::class, 'storeReply']);

    // Route untuk download/view attachment
    Route::get('/attachment/{id}', [TicketController::class, 'getAttachment']);
    Route::get('/debug-attachment/{id}', [TicketController::class, 'debugAttachment']);

    // User Management (Admin only)
    Route::middleware('admin')->group(function () {
        Route::get('/verification/pending', [VerificationController::class, 'index']);
        Route::post('/verification/{id}', [VerificationController::class, 'verify']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });

    // Notification Routes
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/grouped', [NotificationController::class, 'grouped']); // TAMBAHAN BARU
    Route::get('/notifications/group-details', [NotificationController::class, 'groupDetails']); // TAMBAHAN BARU
    Route::get('/notifications/{id}', [NotificationController::class, 'show']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Check verification status
    Route::get('/check-verification-status', [AuthController::class, 'checkVerificationStatus']);
    
});
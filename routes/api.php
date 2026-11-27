<?php

use App\Http\Controllers\Api\V1\AttachmentApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CalendarFeedApiController;
use App\Http\Controllers\Api\V1\CommentApiController;
use App\Http\Controllers\Api\V1\DeviceTokenApiController;
use App\Http\Controllers\Api\V1\InvitationApiController;
use App\Http\Controllers\Api\V1\MailIngestController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\OrganisationApiController;
use App\Http\Controllers\Api\V1\ProjectApiController;
use App\Http\Controllers\Api\V1\SavedViewApiController;
use App\Http\Controllers\Api\V1\SearchApiController;
use App\Http\Controllers\Api\V1\SyncApiController;
use App\Http\Controllers\Api\V1\TaskApiController;
use App\Http\Controllers\Api\V1\TaskDependencyApiController;
use App\Http\Controllers\Api\V1\TaskStepApiController;
use App\Http\Controllers\Api\V1\TeamApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Token based (Sanctum) endpoints consumed by the mobile client. The web
| workspace uses the Inertia routes in routes/web.php instead.
|
*/

// Every route is named `api.*` so names never collide with the web routes.
Route::prefix('v1')->name('api.')->group(function () {
    // Mail providers post parsed messages to this permanently signed URL.
    Route::post('mail-ingest', MailIngestController::class)
        ->middleware('signed')
        ->name('mail-ingest');

    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // Offline-first sync and share-sheet capture.
        Route::get('sync', SyncApiController::class)->name('sync');
        Route::post('tasks/ingest', [TaskApiController::class, 'ingest'])->name('tasks.ingest');
        Route::post('device-tokens', [DeviceTokenApiController::class, 'store'])->name('device-tokens.store');
        Route::delete('device-tokens/{token}', [DeviceTokenApiController::class, 'destroy'])->name('device-tokens.destroy');

        Route::apiResource('organisations', OrganisationApiController::class)->only(['index', 'show', 'store']);

        Route::apiResource('projects', ProjectApiController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::apiResource('projects.teams', TeamApiController::class)->shallow()->except(['create', 'edit']);
        Route::post('teams/{team}/members', [TeamApiController::class, 'upsertMember'])->name('teams.members.upsert');
        Route::delete('teams/{team}/members/{user}', [TeamApiController::class, 'removeMember'])->name('teams.members.remove');

        Route::apiResource('tasks', TaskApiController::class)->except(['create', 'edit']);
        Route::post('tasks/{task}/steps', [TaskStepApiController::class, 'store'])->name('tasks.steps.store');
        Route::patch('task-steps/{step}/toggle', [TaskStepApiController::class, 'toggle'])->name('task-steps.toggle');

        // Collaboration: discussion, files, blockers and notifications.
        Route::get('tasks/{task}/comments', [CommentApiController::class, 'index'])->name('tasks.comments.index');
        Route::post('tasks/{task}/comments', [CommentApiController::class, 'store'])->name('tasks.comments.store');
        Route::delete('comments/{comment}', [CommentApiController::class, 'destroy'])->name('comments.destroy');
        Route::post('tasks/{task}/attachments', [AttachmentApiController::class, 'store'])->name('tasks.attachments.store');
        Route::delete('attachments/{attachment}', [AttachmentApiController::class, 'destroy'])->name('attachments.destroy');
        Route::post('tasks/{task}/dependencies', [TaskDependencyApiController::class, 'store'])->name('tasks.dependencies.store');
        Route::delete('tasks/{task}/dependencies/{blocker}', [TaskDependencyApiController::class, 'destroy'])->name('tasks.dependencies.destroy');
        Route::get('notifications', [NotificationApiController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationApiController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationApiController::class, 'markRead'])->name('notifications.read');

        Route::post('invitations', [InvitationApiController::class, 'store'])->name('invitations.store');
        Route::post('invitations/{token}/accept', [InvitationApiController::class, 'accept'])->name('invitations.accept');

        // Automation & reporting
        Route::get('search', SearchApiController::class)->name('search');
        Route::apiResource('saved-views', SavedViewApiController::class)->only(['index', 'store', 'destroy']);
        Route::apiResource('calendar-feeds', CalendarFeedApiController::class)->only(['index', 'store', 'destroy']);
    });
});

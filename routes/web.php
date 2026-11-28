<?php

use App\Http\Controllers\Web\AttachmentController;
use App\Http\Controllers\Web\CalendarFeedController;
use App\Http\Controllers\Web\CalendarSubscriptionController;
use App\Http\Controllers\Web\CommentController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\MyDayController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\OrganisationController;
use App\Http\Controllers\Web\ProjectController;
use App\Http\Controllers\Web\ReportsController;
use App\Http\Controllers\Web\SavedViewController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\TaskController;
use App\Http\Controllers\Web\TaskDependencyController;
use App\Http\Controllers\Web\TeamController;
use App\Http\Controllers\Web\WebhookController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Signed capability URL for private attachments (validated by middleware).
Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
    ->middleware('signed')
    ->name('attachments.download');

// Calendar apps poll this capability URL without a session.
Route::get('/calendar/{token}.ics', [CalendarSubscriptionController::class, 'show'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('calendar.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Smart views
    Route::get('/my-day', MyDayController::class)->name('my-day');

    // Search, saved filters & reporting
    Route::get('/search', SearchController::class)->name('search')->middleware('throttle:60,1');
    Route::get('/reports', ReportsController::class)->name('reports');
    Route::post('/tasks/views', [SavedViewController::class, 'store'])->name('tasks.views.store');
    Route::delete('/tasks/views/{savedView}', [SavedViewController::class, 'destroy'])->name('tasks.views.destroy');
    Route::post('/calendar-feeds', [CalendarFeedController::class, 'store'])->name('calendar-feeds.store');
    Route::delete('/calendar-feeds/{calendarFeed}', [CalendarFeedController::class, 'destroy'])->name('calendar-feeds.destroy');

    // Personal & project tasks
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/completed', [TaskController::class, 'completed'])->name('tasks.completed');
    Route::get('/tasks/{task}/detail', [TaskController::class, 'detail'])->name('tasks.detail');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/reorder', [TaskController::class, 'reorder'])->name('tasks.reorder');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Collaboration: comments, files, blockers and the bell feed.
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->name('tasks.comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'store'])->name('tasks.attachments.store');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    Route::post('/tasks/{task}/dependencies', [TaskDependencyController::class, 'store'])->name('tasks.dependencies.store');
    Route::delete('/tasks/{task}/dependencies/{blocker}', [TaskDependencyController::class, 'destroy'])->name('tasks.dependencies.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Organisations
    Route::resource('organisations', OrganisationController::class)->only(['index', 'show', 'store']);
    Route::post('/organisations/{organisation}/webhooks', [WebhookController::class, 'store'])->name('organisations.webhooks.store');
    Route::delete('/organisations/{organisation}/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('organisations.webhooks.destroy');
    Route::post('/organisations/{organisation}/webhooks/{webhook}/test', [WebhookController::class, 'test'])->name('organisations.webhooks.test');

    // Projects & teams
    Route::resource('projects', ProjectController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::post('/projects/{project}/teams', [TeamController::class, 'store'])->name('projects.teams.store');
    Route::post('/teams/{team}/members', [TeamController::class, 'upsertMember'])->name('teams.members.upsert');
    Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.remove');

    // Invitations
    Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
    Route::get('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
});

require __DIR__.'/settings.php';

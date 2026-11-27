<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Create a personal task with every randomised factory field pinned.
 *
 * @param  array<string, mixed>  $attributes
 */
function dashboardTask(User $owner, array $attributes = []): Task
{
    /** @var Task $task */
    $task = Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'status' => 'todo',
        'priority' => 'medium',
        'completed_at' => null,
        'expected_date' => null,
        'reminder_at' => null,
        'reminder_sent_at' => null,
        ...$attributes,
    ]);

    return $task;
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard reports the users task statistics', function () {
    $user = User::factory()->create();

    Project::factory()->create(['organisation_id' => null, 'created_by' => $user->id]);

    dashboardTask($user, ['title' => 'Pay overdue invoice', 'expected_date' => now()->subDays(2)]);
    dashboardTask($user, ['title' => 'Ship dashboard', 'expected_date' => now()->startOfDay()]);
    dashboardTask($user, ['title' => 'Refactor auth', 'status' => 'in_progress', 'priority' => 'urgent']);
    dashboardTask($user, ['title' => 'Archive sprint', 'status' => 'done', 'completed_at' => now()->subDay()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.tasks.total', 4)
            ->where('stats.tasks.open', 3)
            ->where('stats.tasks.completed', 1)
            ->where('stats.tasks.overdue', 1)
            ->where('stats.tasks.due_today', 1)
            ->where('stats.tasks.completed_this_week', 1)
            ->where('stats.tasks.completion_rate', 25)
            ->where('stats.projects.total', 1)
            ->where('stats.teams.total', 0)
            ->where('stats.organisations.total', 0)
            ->where('tasksByStatus.todo', 2)
            ->where('tasksByStatus.in_progress', 1)
            ->where('tasksByStatus.review', 0)
            ->where('tasksByStatus.done', 1)
            ->where('tasksByPriority.urgent', 1)
            ->where('tasksByPriority.medium', 2)
            ->where('tasksByPriority.low', 0)
            ->has('upcoming', 2)
            ->where('upcoming.0.title', 'Pay overdue invoice')
            ->where('upcoming.1.title', 'Ship dashboard')
        );
});

test('statistics only cover tasks and projects the user can see', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    dashboardTask($user);
    dashboardTask($stranger);
    Project::factory()->create(['organisation_id' => null, 'created_by' => $stranger->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.tasks.total', 1)
            ->where('stats.projects.total', 0)
            ->has('projects', 0)
            ->has('upcoming', 0)
        );
});

test('assigned to me only counts open tasks assigned to the user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $mine = dashboardTask($user, ['created_by' => $other->id]);
    $mine->assignees()->attach($user->id);

    $finished = dashboardTask($user, ['status' => 'done', 'completed_at' => now()]);
    $finished->assignees()->attach($user->id);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.tasks.assigned_to_me', 1)
            ->where('stats.tasks.open', 1)
        );
});

test('the dashboard lists the next deadlines in due order', function () {
    $user = User::factory()->create();

    dashboardTask($user, ['title' => 'Later', 'expected_date' => now()->addDays(5)]);
    dashboardTask($user, ['title' => 'Sooner', 'expected_date' => now()->addDay()]);
    dashboardTask($user, ['title' => 'No date']);
    dashboardTask($user, ['title' => 'Finished', 'status' => 'done', 'expected_date' => now()->addDay(), 'completed_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('upcoming', 2)
            ->where('upcoming.0.title', 'Sooner')
            ->where('upcoming.1.title', 'Later')
        );
});

<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStep;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * Builds the demo workspace used by the Inertia UI and the API smoke tests.
 *
 * Each step lives in its own private method so the fixture order stays explicit
 * and a single section can be changed without touching the others.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a demo user, an organisation with projects/teams, and invitations.
     */
    public function run(): void
    {
        $demoUser = User::factory()->create([
            'name' => 'Ikenna Egwu',
            'email' => 'justaikay@gmail.com',
            'password' => 'SecurePassword',
        ]);

        /** @var Collection<int, User> $teammates */
        $teammates = User::factory()->count(4)->create();

        $this->seedPersonalTasks($demoUser);
        $this->seedStandaloneProject($demoUser);

        $organisation = $this->seedOrganisation($demoUser, $teammates);
        $flagshipProject = $this->seedFlagshipProject($organisation, $demoUser);
        $teams = $this->seedTeams($flagshipProject, $demoUser, $teammates);

        $this->seedProjectTasks(
            owner: $demoUser,
            project: $flagshipProject,
            backendTeam: $teams['backend'],
            frontendTeam: $teams['frontend'],
            assigneeIds: $teammates->prepend($demoUser)->pluck('id')->all(),
        );

        $this->seedInvitations($demoUser, $organisation, $flagshipProject);
    }

    /**
     * Quick tasks that belong to the user directly, without a project.
     */
    private function seedPersonalTasks(User $user): void
    {
        Task::factory()
            ->count(4)
            ->personal()
            ->create(['created_by' => $user->id])
            ->each(function (Task $task) use ($user): void {
                $task->assignees()->attach($user->id);

                if (fake()->boolean(50)) {
                    TaskStep::factory()
                        ->count(3)
                        ->sequence(
                            ['sort_order' => 0],
                            ['sort_order' => 1],
                            ['sort_order' => 2],
                        )
                        ->create(['task_id' => $task->id]);
                }
            });
    }

    /**
     * Single-user project that demonstrates tasks outside an organisation.
     */
    private function seedStandaloneProject(User $user): Project
    {
        /** @var Project $project */
        $project = Project::factory()
            ->standalone()
            ->create([
                'created_by' => $user->id,
                'name' => 'Home Office Upgrade',
                'status' => 'active',
            ]);

        Task::factory()
            ->count(3)
            ->create([
                'created_by' => $user->id,
                'project_id' => $project->id,
            ])
            ->each(fn (Task $task) => $task->assignees()->attach($user->id));

        return $project;
    }

    /**
     * Multi-tenant organisation with the demo user as owner.
     *
     * @param  Collection<int, User>  $teammates  collaborators promoted to admin/member
     */
    private function seedOrganisation(User $owner, Collection $teammates): Organisation
    {
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->create([
            'name' => 'Acme Product Studio',
            'slug' => 'acme-product-studio',
            'description' => 'Cross-functional product, web, and mobile engineering group.',
            'owner_id' => $owner->id,
        ]);

        $organisation->members()->attach($owner->id, ['role' => 'owner']);

        $teammates->each(function (User $member, int $index) use ($organisation): void {
            $organisation->members()->attach($member->id, [
                'role' => $index === 0 ? 'admin' : 'member',
            ]);
        });

        return $organisation;
    }

    /**
     * Flagship project that hosts the team and task fixtures.
     */
    private function seedFlagshipProject(Organisation $organisation, User $owner): Project
    {
        /** @var Project $project */
        $project = Project::factory()->create([
            'organisation_id' => $organisation->id,
            'created_by' => $owner->id,
            'name' => 'Mobile App v2.0 Launch',
            'description' => 'Laravel 13 Sanctum API + React Native client rollout.',
            'status' => 'active',
        ]);

        return $project;
    }

    /**
     * Two teams with explicit roles and responsibilities per member.
     *
     * @param  Collection<int, User>  $teammates  collaborators spread across both teams
     * @return array{backend: Team, frontend: Team}
     */
    private function seedTeams(Project $project, User $owner, Collection $teammates): array
    {
        /** @var Team $backendTeam */
        $backendTeam = Team::factory()->create([
            'project_id' => $project->id,
            'name' => 'Backend & Sanctum API',
            'description' => 'MySQL schema, policies, and v1 mobile endpoints.',
        ]);

        /** @var Team $frontendTeam */
        $frontendTeam = Team::factory()->create([
            'project_id' => $project->id,
            'name' => 'Web & Mobile UI',
            'description' => 'Inertia React workspace and mobile task sync.',
        ]);

        $backendTeam->members()->attach([
            $owner->id => ['role' => 'lead', 'responsibility' => 'API Architecture & Auth'],
            $teammates[0]->id => ['role' => 'member', 'responsibility' => 'Database Migrations & Queues'],
            $teammates[1]->id => ['role' => 'member', 'responsibility' => 'Automated Testing & CI'],
        ]);

        $frontendTeam->members()->attach([
            $teammates[2]->id => ['role' => 'lead', 'responsibility' => 'Inertia React Components'],
            $teammates[3]->id => ['role' => 'member', 'responsibility' => 'Mobile Offline Cache'],
        ]);

        return ['backend' => $backendTeam, 'frontend' => $frontendTeam];
    }

    /**
     * Project tasks with checklists, multiple assignees, and reminders.
     *
     * @param  array<int, int>  $assigneeIds  pool used to pick random assignees
     */
    private function seedProjectTasks(
        User $owner,
        Project $project,
        Team $backendTeam,
        Team $frontendTeam,
        array $assigneeIds,
    ): void {
        foreach ($this->projectTaskFixtures($backendTeam, $frontendTeam) as $item) {
            /** @var Task $task */
            $task = Task::factory()->create([
                'created_by' => $owner->id,
                'project_id' => $project->id,
                'team_id' => $item['team_id'],
                'title' => $item['title'],
                'priority' => $item['priority'],
                'status' => $item['status'],
                'reminder_at' => now()->addHours(4),
            ]);

            // Pick two assignees so the many-to-many relation is exercised.
            $task->assignees()->attach(
                collect($assigneeIds)->shuffle()->take(2)->all()
            );

            $this->seedSteps($task, $item['steps']);
        }
    }

    /**
     * Static task definitions used by {@see self::seedProjectTasks()}.
     *
     * @return array<int, array{title: string, priority: string, status: string, team_id: int, steps: array<int, array{title: string, is_completed: bool}>}>
     */
    private function projectTaskFixtures(Team $backendTeam, Team $frontendTeam): array
    {
        return [
            [
                'title' => 'Implement Sanctum device token rotation',
                'priority' => 'urgent',
                'status' => 'in_progress',
                'team_id' => $backendTeam->id,
                'steps' => [
                    ['title' => 'Add device_name validation to AuthController', 'is_completed' => true],
                    ['title' => 'Write Pest feature tests for token revocation', 'is_completed' => false],
                    ['title' => 'Document v1 auth headers for mobile team', 'is_completed' => false],
                ],
            ],
            [
                'title' => 'Build progressive Quick-Add task bar & slide-over sheet',
                'priority' => 'high',
                'status' => 'review',
                'team_id' => $frontendTeam->id,
                'steps' => [
                    ['title' => 'Inline title + priority quick submit', 'is_completed' => true],
                    ['title' => 'Connect project & team cascading dropdowns', 'is_completed' => true],
                ],
            ],
            [
                'title' => 'Configure minute-by-minute task reminder scheduler',
                'priority' => 'medium',
                'status' => 'todo',
                'team_id' => $backendTeam->id,
                'steps' => [
                    ['title' => 'Verify reminder_sent_at idempotency check', 'is_completed' => false],
                ],
            ],
        ];
    }

    /**
     * Persist the checklist of a single task in the given order.
     *
     * @param  array<int, array{title: string, is_completed: bool}>  $steps
     */
    private function seedSteps(Task $task, array $steps): void
    {
        foreach ($steps as $index => $step) {
            TaskStep::create([
                'task_id' => $task->id,
                'title' => $step['title'],
                'is_completed' => $step['is_completed'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Pending polymorphic invitations, one for the organisation and one for the project.
     */
    private function seedInvitations(User $inviter, Organisation $organisation, Project $project): void
    {
        Invitation::factory()->create([
            'invitable_type' => Organisation::class,
            'invitable_id' => $organisation->id,
            'invited_by' => $inviter->id,
            'email' => 'new.hire@acme.test',
            'role' => 'member',
        ]);

        Invitation::factory()->create([
            'invitable_type' => Project::class,
            'invitable_id' => $project->id,
            'invited_by' => $inviter->id,
            'email' => 'contractor@designpartner.test',
            'role' => 'lead',
        ]);
    }
}

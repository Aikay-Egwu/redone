import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InviteMemberModal from '@/components/Invitations/InviteMemberModal';
import DeleteProjectDialog from '@/components/Projects/DeleteProjectDialog';
import ProjectFormModal from '@/components/Projects/ProjectFormModal';
import QuickAddTaskBar from '@/components/Tasks/QuickAddTaskBar';
import TaskDetailSheet from '@/components/Tasks/TaskDetailSheet';
import TaskListView from '@/components/Tasks/TaskListView';
import { toggleTaskCompletion } from '@/lib/tasks';
import type { ProjectStatus } from '@/types/projects';
import type { ProgressRollup } from '@/types/reporting';
import type { ProjectSummary, TaskDraft, TaskItem } from '@/types/tasks';

interface TeamMember {
    id: number;
    name: string;
    email: string;
    pivot: {
        role: string;
        responsibility: string | null;
    };
}

interface TeamBlock {
    id: number;
    name: string;
    description: string | null;
    members: TeamMember[];
    progress: ProgressRollup;
}

interface OrganisationSummary {
    id: number;
    name: string;
    members?: { id: number; name: string; email: string }[];
}

interface ProjectDetail {
    id: number;
    name: string;
    description: string | null;
    status: ProjectStatus;
    start_date: string | null;
    end_date: string | null;
    organisation?: OrganisationSummary | null;
    teams: TeamBlock[];
    tasks: TaskItem[];
}

const formatDate = (value: string | null): string | null => {
    if (!value) return null;

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? null
        : date.toLocaleDateString(undefined, {
              month: 'short',
              day: 'numeric',
              year: 'numeric',
          });
};

/**
 * Project workspace: tasks, teams, their members and responsibilities.
 *
 * Matches `ProjectController::show` (organisation with members, teams.members,
 * tasks plus the project picker) and the `can_manage` flag used for the
 * edit/delete actions.
 */
export default function ProjectShow({
    project,
    progress,
    can_manage: canManage,
    projects,
}: Readonly<{
    project: ProjectDetail;
    progress: ProgressRollup;
    can_manage: boolean;
    projects: ProjectSummary[];
}>) {
    const [inviteOpen, setInviteOpen] = useState(false);
    const [editOpen, setEditOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [activeTeamId, setActiveTeamId] = useState<number | null>(null);
    const [taskSheetOpen, setTaskSheetOpen] = useState(false);
    const [editingTask, setEditingTask] = useState<TaskItem | null>(null);
    const [draftSeed, setDraftSeed] = useState<TaskDraft | null>(null);

    const teamForm = useForm({
        name: '',
        description: '',
    });

    const memberForm = useForm({
        user_id: '',
        role: 'member',
        responsibility: '',
    });

    const organisationMembers = project.organisation?.members ?? [];
    const starts = formatDate(project.start_date);
    const ends = formatDate(project.end_date);

    const doneCount = project.tasks.filter(
        (task) => task.status === 'done',
    ).length;
    const openCount = project.tasks.length - doneCount;

    const openCreateWithDraft = (draft: TaskDraft) => {
        setEditingTask(null);
        setDraftSeed({ ...draft, project_id: project.id });
        setTaskSheetOpen(true);
    };

    const openTask = (task: TaskItem) => {
        setDraftSeed(null);
        setEditingTask(task);
        setTaskSheetOpen(true);
    };

    const closeTaskSheet = () => {
        setTaskSheetOpen(false);
        setEditingTask(null);
        setDraftSeed(null);
    };

    const handleCreateTeam = (e: FormEvent) => {
        e.preventDefault();
        teamForm.post(`/projects/${project.id}/teams`, {
            preserveScroll: true,
            onSuccess: () => teamForm.reset(),
        });
    };

    const handleAssignResponsibility = (e: FormEvent, teamId: number) => {
        e.preventDefault();
        memberForm.post(`/teams/${teamId}/members`, {
            preserveScroll: true,
            onSuccess: () => {
                memberForm.reset();
                setActiveTeamId(null);
            },
        });
    };

    return (
        <>
            <Head title={project.name} />

            <div className="mx-auto w-full max-w-5xl min-w-0 space-y-8 px-4 py-8">
                {/* Header */}
                <div className="flex flex-col justify-between gap-4 border-b border-border pb-6 sm:flex-row sm:items-start">
                    <div>
                        {project.organisation && (
                            <Link
                                href={`/organisations/${project.organisation.id}`}
                                className="inline-flex items-center gap-1 text-xs font-medium tracking-wider text-muted-foreground uppercase hover:text-foreground"
                            >
                                <ArrowLeft className="h-3 w-3" />
                                {project.organisation.name}
                            </Link>
                        )}
                        <h1 className="mt-1 text-2xl font-semibold text-foreground">
                            {project.name}
                        </h1>
                        {project.description && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {project.description}
                            </p>
                        )}

                        <div className="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            <span className="rounded-full bg-muted px-2 py-0.5 font-medium capitalize">
                                {project.status.replace('_', ' ')}
                            </span>
                            {starts && <span>Starts {starts}</span>}
                            {ends && <span>Ends {ends}</span>}
                        </div>

                        <div className="mt-4 max-w-sm space-y-1.5">
                            <div className="flex items-center justify-between text-xs text-muted-foreground">
                                <span>Overall progress</span>
                                <span className="tabular-nums">
                                    {progress.percent}%
                                </span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-success"
                                    style={{ width: `${progress.percent}%` }}
                                />
                            </div>
                            <p className="text-xs text-muted-foreground tabular-nums">
                                {progress.tasks_done}/{progress.tasks_total}{' '}
                                tasks
                                {progress.steps_total > 0
                                    ? ` · ${progress.steps_done}/${progress.steps_total} steps`
                                    : ''}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {canManage && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => setEditOpen(true)}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted"
                                >
                                    <Pencil className="h-3.5 w-3.5" />
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setDeleteOpen(true)}
                                    className="dark: inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium text-destructive hover:bg-destructive/10"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Delete
                                </button>
                            </>
                        )}

                        <button
                            type="button"
                            onClick={() => setInviteOpen(true)}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted"
                        >
                            <UserPlus className="h-3.5 w-3.5" />
                            Invite Collaborator
                        </button>
                    </div>
                </div>

                {/* Tasks Section */}
                <section className="space-y-4">
                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                        <div>
                            <h2 className="text-base font-semibold text-foreground">
                                Tasks
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Everything queued in this project. New tasks
                                added here land in {project.name}.
                            </p>
                        </div>

                        <div className="flex items-center gap-2 text-xs text-muted-foreground tabular-nums">
                            <span className="rounded-full bg-muted px-2 py-0.5 font-medium">
                                {openCount} open
                            </span>
                            <span className="rounded-full bg-muted px-2 py-0.5 font-medium">
                                {doneCount} done
                            </span>
                        </div>
                    </div>

                    <QuickAddTaskBar
                        defaultProjectId={project.id}
                        onOpenMoreSettings={openCreateWithDraft}
                    />

                    <TaskListView
                        tasks={project.tasks}
                        onToggle={toggleTaskCompletion}
                        onOpen={openTask}
                        emptyMessage="No tasks in this project yet. The bar above files new tasks straight into it."
                    />
                </section>

                {/* Teams & Responsibilities Section */}
                <section className="space-y-4">
                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h2 className="text-base font-semibold text-foreground">
                                Teams &amp; Responsibilities
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Create a team, then assign members and what they
                                own.
                            </p>
                        </div>

                        <form
                            onSubmit={handleCreateTeam}
                            className="flex items-center gap-2"
                        >
                            <input
                                type="text"
                                placeholder="New team name (e.g. Backend)"
                                value={teamForm.data.name}
                                onChange={(e) =>
                                    teamForm.setData('name', e.target.value)
                                }
                                className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                            />
                            <button
                                type="submit"
                                disabled={
                                    teamForm.processing ||
                                    !teamForm.data.name.trim()
                                }
                                className="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white disabled:opacity-50"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Add Team
                            </button>
                        </form>
                    </div>

                    {teamForm.errors.name && (
                        <p className="text-xs text-destructive">
                            {teamForm.errors.name}
                        </p>
                    )}

                    {project.teams.length === 0 && (
                        <p className="rounded-xl border border-dashed border-border px-4 py-6 text-center text-xs text-muted-foreground">
                            No teams yet. Add one above, then assign members and
                            responsibilities.
                        </p>
                    )}

                    <div className="grid gap-4 md:grid-cols-2">
                        {project.teams.map((team) => (
                            <div
                                key={team.id}
                                className="rounded-xl border border-border bg-card p-4"
                            >
                                <div className="mb-3 flex items-start justify-between">
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <Users className="h-4 w-4 text-muted-foreground" />
                                            <h3 className="font-medium text-foreground">
                                                {team.name}
                                            </h3>
                                        </div>
                                        <div className="w-40 space-y-1">
                                            <div className="h-1 w-full overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className="h-full rounded-full bg-primary"
                                                    style={{
                                                        width: `${team.progress.percent}%`,
                                                    }}
                                                />
                                            </div>
                                            <p className="text-[11px] text-muted-foreground tabular-nums">
                                                {team.progress.percent}% ·{' '}
                                                {team.progress.tasks_done}/
                                                {team.progress.tasks_total}{' '}
                                                tasks
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setActiveTeamId(
                                                activeTeamId === team.id
                                                    ? null
                                                    : team.id,
                                            )
                                        }
                                        className="text-xs font-medium text-primary hover:underline"
                                    >
                                        + Assign Member
                                    </button>
                                </div>

                                {activeTeamId === team.id && (
                                    <form
                                        onSubmit={(e) =>
                                            handleAssignResponsibility(
                                                e,
                                                team.id,
                                            )
                                        }
                                        className="mb-3 space-y-2 rounded-lg bg-muted p-3 dark:bg-foreground"
                                    >
                                        <div className="grid grid-cols-2 gap-2">
                                            {organisationMembers.length > 0 ? (
                                                <select
                                                    value={
                                                        memberForm.data.user_id
                                                    }
                                                    onChange={(e) =>
                                                        memberForm.setData(
                                                            'user_id',
                                                            e.target.value,
                                                        )
                                                    }
                                                    aria-label="Team member"
                                                    className="rounded border border-border bg-card px-2.5 py-1.5 text-xs"
                                                >
                                                    <option value="">
                                                        Select a member
                                                    </option>
                                                    {organisationMembers.map(
                                                        (member) => (
                                                            <option
                                                                key={member.id}
                                                                value={
                                                                    member.id
                                                                }
                                                            >
                                                                {member.name}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            ) : (
                                                <input
                                                    type="number"
                                                    placeholder="User ID"
                                                    value={
                                                        memberForm.data.user_id
                                                    }
                                                    onChange={(e) =>
                                                        memberForm.setData(
                                                            'user_id',
                                                            e.target.value,
                                                        )
                                                    }
                                                    aria-label="Team member ID"
                                                    className="rounded border border-border bg-card px-2.5 py-1.5 text-xs"
                                                />
                                            )}
                                            <select
                                                value={memberForm.data.role}
                                                onChange={(e) =>
                                                    memberForm.setData(
                                                        'role',
                                                        e.target.value,
                                                    )
                                                }
                                                aria-label="Team role"
                                                className="rounded border border-border bg-card px-2.5 py-1.5 text-xs"
                                            >
                                                <option value="lead">
                                                    Lead
                                                </option>
                                                <option value="member">
                                                    Member
                                                </option>
                                                <option value="viewer">
                                                    Viewer
                                                </option>
                                            </select>
                                        </div>

                                        {memberForm.errors.user_id && (
                                            <p className="text-xs text-destructive">
                                                {memberForm.errors.user_id}
                                            </p>
                                        )}

                                        <input
                                            type="text"
                                            placeholder="Responsibility (e.g. API Integration, QA)"
                                            value={
                                                memberForm.data.responsibility
                                            }
                                            onChange={(e) =>
                                                memberForm.setData(
                                                    'responsibility',
                                                    e.target.value,
                                                )
                                            }
                                            aria-label="Responsibility"
                                            className="w-full rounded border border-border bg-card px-2.5 py-1.5 text-xs"
                                        />

                                        {memberForm.errors.responsibility && (
                                            <p className="text-xs text-destructive">
                                                {
                                                    memberForm.errors
                                                        .responsibility
                                                }
                                            </p>
                                        )}

                                        <button
                                            type="submit"
                                            disabled={
                                                memberForm.processing ||
                                                !memberForm.data.user_id
                                            }
                                            className="w-full rounded bg-primary py-1.5 text-xs font-medium text-white disabled:opacity-50"
                                        >
                                            Save Responsibility
                                        </button>
                                    </form>
                                )}

                                <ul className="divide-y divide-border text-xs">
                                    {team.members.length === 0 ? (
                                        <li className="py-2 text-muted-foreground">
                                            No members assigned yet.
                                        </li>
                                    ) : (
                                        team.members.map((m) => (
                                            <li
                                                key={m.id}
                                                className="flex items-center justify-between py-2"
                                            >
                                                <div>
                                                    <p className="font-medium text-foreground">
                                                        {m.name}
                                                    </p>
                                                    {m.pivot.responsibility && (
                                                        <p className="inline-flex items-center gap-1 text-muted-foreground">
                                                            <ShieldCheck className="h-3 w-3 text-success" />
                                                            {
                                                                m.pivot
                                                                    .responsibility
                                                            }
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <span className="rounded bg-muted px-2 py-0.5 text-muted-foreground capitalize">
                                                        {m.pivot.role}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            router.delete(
                                                                `/teams/${team.id}/members/${m.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                        className="text-destructive hover:underline"
                                                    >
                                                        Remove
                                                    </button>
                                                </div>
                                            </li>
                                        ))
                                    )}
                                </ul>
                            </div>
                        ))}
                    </div>
                </section>
            </div>

            <TaskDetailSheet
                open={taskSheetOpen}
                task={editingTask}
                draft={draftSeed}
                projects={projects}
                onClose={closeTaskSheet}
            />

            <InviteMemberModal
                open={inviteOpen}
                invitableType="project"
                invitableId={project.id}
                targetName={project.name}
                onClose={() => setInviteOpen(false)}
            />

            <ProjectFormModal
                open={editOpen}
                project={project}
                onClose={() => setEditOpen(false)}
            />

            <DeleteProjectDialog
                open={deleteOpen}
                project={project}
                onClose={() => setDeleteOpen(false)}
            />
        </>
    );
}

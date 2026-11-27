import { Head, Link, router, useForm } from '@inertiajs/react';
import { Bookmark, CheckCircle2, Plus, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import QuickAddTaskBar from '@/components/Tasks/QuickAddTaskBar';
import TaskBoardView from '@/components/Tasks/TaskBoardView';
import TaskCalendarView from '@/components/Tasks/TaskCalendarView';
import TaskDetailSheet from '@/components/Tasks/TaskDetailSheet';
import TaskListView from '@/components/Tasks/TaskListView';
import TaskViewSwitcher from '@/components/Tasks/TaskViewSwitcher';
import type { TaskView } from '@/components/Tasks/TaskViewSwitcher';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dayAtNine, toggleTaskCompletion } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type {
    ProjectSummary,
    SavedViewItem,
    TaskDraft,
    TaskFilters,
    TaskItem,
    TaskStatus,
    TeamSummary,
} from '@/types/tasks';

interface TasksIndexProps {
    tasks: TaskItem[];
    projects: ProjectSummary[];
    teams: TeamSummary[];
    filters: TaskFilters;
    saved_views: SavedViewItem[];
    initial_task?: TaskItem | null;
}

/**
 * Drop empty filter values so URLs stay short and reproduce exactly.
 */
type FilterValue = string | number | boolean | string[] | number[];

function compactFilters(filters: TaskFilters): Record<string, FilterValue> {
    const out: Record<string, FilterValue> = {};

    for (const [key, value] of Object.entries(filters) as [
        string,
        FilterValue | null | undefined,
    ][]) {
        if (value === null || value === undefined || value === '') continue;
        if (value === false) continue;
        if (Array.isArray(value) && value.length === 0) continue;
        out[key] = value;
    }

    return out;
}

function hasActiveFilters(filters: TaskFilters): boolean {
    const compact = compactFilters(filters);
    delete compact.view;

    return Object.keys(compact).length > 0;
}

function initialView(filters: TaskFilters): TaskView {
    return filters.view === 'board' || filters.view === 'calendar'
        ? filters.view
        : 'list';
}

export default function TasksIndex({
    tasks,
    projects,
    teams,
    filters,
    saved_views: savedViews,
    initial_task: initialTask,
}: TasksIndexProps) {
    const [view, setView] = useState<TaskView>(() => initialView(filters));
    const [sheetOpen, setSheetOpen] = useState(Boolean(initialTask));
    const [editingTask, setEditingTask] = useState<TaskItem | null>(
        initialTask ?? null,
    );
    const [draftSeed, setDraftSeed] = useState<TaskDraft | null>(null);
    const [search, setSearch] = useState(filters.q ?? '');
    const [saveOpen, setSaveOpen] = useState(false);

    const saveForm = useForm({ name: '' });

    useEffect(() => {
        setSearch(filters.q ?? '');
    }, [filters.q]);

    useEffect(() => {
        setView(initialView(filters));
    }, [filters.view]);

    const applyFilters = (next: TaskFilters) => {
        router.get('/tasks', compactFilters(next), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const openCreateWithDraft = (draft: TaskDraft) => {
        setEditingTask(null);
        setDraftSeed(draft);
        setSheetOpen(true);
    };

    const openEditTask = (task: TaskItem) => {
        setDraftSeed(null);
        setEditingTask(task);
        setSheetOpen(true);
    };

    const changeView = (next: TaskView) => {
        setView(next);
        router.get(
            '/tasks',
            compactFilters({
                ...filters,
                view: next === 'list' ? undefined : next,
            }),
            { preserveState: true, preserveScroll: true },
        );
    };

    const reorderTask = (
        task: TaskItem,
        status: TaskStatus,
        position: number,
    ) => {
        router.patch(
            `/tasks/${task.id}/reorder`,
            { status, position },
            { preserveScroll: true, preserveState: true },
        );
    };

    const rescheduleTask = (task: TaskItem, day: Date) => {
        const existing = task.expected_date
            ? new Date(task.expected_date)
            : null;
        const hasTime = existing !== null && !Number.isNaN(existing.getTime());
        const next = new Date(
            day.getFullYear(),
            day.getMonth(),
            day.getDate(),
            hasTime ? existing.getHours() : 9,
            hasTime ? existing.getMinutes() : 0,
        );

        router.patch(
            `/tasks/${task.id}`,
            { expected_date: next.toISOString() },
            { preserveScroll: true, preserveState: true },
        );
    };

    const applyProjectFilter = (projectId: string) => {
        applyFilters({ ...filters, project_id: projectId || undefined });
    };

    const applyTeamFilter = (teamId: string) => {
        applyFilters({ ...filters, team_id: teamId || undefined });
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        applyFilters({ ...filters, q: search.trim() || undefined });
    };

    const toggleChip = (
        key: 'assigned' | 'due',
        value: 'me' | 'week' | 'overdue',
    ) => {
        applyFilters({
            ...filters,
            [key]: filters[key] === value ? undefined : value,
        });
    };

    const priorities = filters.priorities ?? [];
    const highPriorityActive =
        priorities.includes('high') && priorities.includes('urgent');

    const toggleHighPriority = () => {
        applyFilters({
            ...filters,
            priorities: highPriorityActive ? undefined : ['high', 'urgent'],
        });
    };

    const saveView = (event: FormEvent) => {
        event.preventDefault();

        saveForm.transform(() => ({
            name: saveForm.data.name,
            filters: compactFilters(filters),
        }));

        saveForm.post('/tasks/views', {
            preserveScroll: true,
            onSuccess: () => {
                saveForm.reset();
                setSaveOpen(false);
            },
        });
    };

    const completedHref = filters.project_id
        ? `/tasks/completed?project_id=${filters.project_id}`
        : '/tasks/completed';

    return (
        <>
            <Head title="Tasks" />

            <div className="mx-auto w-full max-w-6xl min-w-0 space-y-6 px-4 py-8">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground">
                            Tasks
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Capture quick items now, or expand into projects,
                            teams, dates, and steps.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={completedHref}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm text-foreground hover:bg-muted"
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            Completed
                        </Link>

                        <select
                            value={filters.project_id ?? ''}
                            onChange={(e) => applyProjectFilter(e.target.value)}
                            aria-label="Filter by project"
                            className="rounded-lg border border-border bg-card px-3 py-2 text-sm text-foreground"
                        >
                            <option value="">All Accessible Tasks</option>
                            {projects.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>

                        {teams.length > 0 && (
                            <select
                                value={filters.team_id ?? ''}
                                onChange={(e) =>
                                    applyTeamFilter(e.target.value)
                                }
                                aria-label="Filter by team"
                                className="rounded-lg border border-border bg-card px-3 py-2 text-sm text-foreground"
                            >
                                <option value="">Any team</option>
                                {teams.map((team) => (
                                    <option key={team.id} value={team.id}>
                                        {team.name}
                                    </option>
                                ))}
                            </select>
                        )}
                    </div>
                </div>

                <QuickAddTaskBar
                    defaultProjectId={
                        filters.project_id ? Number(filters.project_id) : null
                    }
                    onOpenMoreSettings={openCreateWithDraft}
                />

                {/* Search + quick filters */}
                <div className="space-y-3 rounded-xl border border-border bg-card p-3">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <form
                            onSubmit={submitSearch}
                            className="flex flex-1 items-center gap-2 rounded-lg border border-input px-2.5"
                        >
                            <Search className="h-4 w-4 shrink-0 text-muted-foreground" />
                            <input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search titles, notes and comments…"
                                aria-label="Search tasks"
                                className="h-9 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                            />
                            {search !== '' && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilters({
                                            ...filters,
                                            q: undefined,
                                        });
                                    }}
                                    aria-label="Clear search"
                                    className="text-muted-foreground hover:text-foreground"
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            )}
                        </form>

                        <div className="flex flex-wrap items-center gap-1.5">
                            <FilterChip
                                active={filters.assigned === 'me'}
                                onClick={() => toggleChip('assigned', 'me')}
                            >
                                Assigned to me
                            </FilterChip>
                            <FilterChip
                                active={highPriorityActive}
                                onClick={toggleHighPriority}
                            >
                                High &amp; urgent
                            </FilterChip>
                            <FilterChip
                                active={filters.due === 'week'}
                                onClick={() => toggleChip('due', 'week')}
                            >
                                Due this week
                            </FilterChip>
                            <FilterChip
                                active={filters.due === 'overdue'}
                                onClick={() => toggleChip('due', 'overdue')}
                            >
                                Overdue
                            </FilterChip>
                            {hasActiveFilters(filters) && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        applyFilters(
                                            filters.view
                                                ? { view: filters.view }
                                                : {},
                                        )
                                    }
                                    className="rounded-lg px-2 py-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                                >
                                    Clear
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-1.5 border-t border-border pt-2.5">
                        <Bookmark className="h-3.5 w-3.5 text-muted-foreground" />
                        {savedViews.length === 0 && (
                            <span className="text-xs text-muted-foreground">
                                Save a filter set for one-click reuse.
                            </span>
                        )}
                        {savedViews.map((saved) => (
                            <span
                                key={saved.id}
                                className="inline-flex items-center overflow-hidden rounded-full border border-border"
                            >
                                <button
                                    type="button"
                                    onClick={() => applyFilters(saved.filters)}
                                    className="px-2.5 py-1 text-xs font-medium text-foreground hover:bg-muted"
                                >
                                    {saved.name}
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.delete(
                                            `/tasks/views/${saved.id}`,
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                            },
                                        )
                                    }
                                    aria-label={`Delete ${saved.name}`}
                                    className="border-l border-border px-1.5 py-1 text-muted-foreground hover:bg-priority-urgent hover:text-destructive"
                                >
                                    <X className="h-3 w-3" />
                                </button>
                            </span>
                        ))}
                        <button
                            type="button"
                            onClick={() => setSaveOpen(true)}
                            className="ml-auto inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            <Plus className="h-3 w-3" />
                            Save current view
                        </button>
                    </div>
                </div>

                <TaskViewSwitcher value={view} onChange={changeView} />

                {view === 'list' && (
                    <TaskListView
                        tasks={tasks}
                        onToggle={toggleTaskCompletion}
                        onOpen={openEditTask}
                    />
                )}

                {view === 'board' && (
                    <TaskBoardView
                        tasks={tasks}
                        onOpen={openEditTask}
                        onQuickAdd={(status) =>
                            openCreateWithDraft({
                                title: '',
                                priority: 'medium',
                                status,
                            })
                        }
                        onMove={reorderTask}
                    />
                )}

                {view === 'calendar' && (
                    <TaskCalendarView
                        tasks={tasks}
                        onOpenTask={openEditTask}
                        onCreateOn={(date) =>
                            openCreateWithDraft({
                                title: '',
                                priority: 'medium',
                                expected_date: dayAtNine(date),
                            })
                        }
                        onReschedule={rescheduleTask}
                    />
                )}
            </div>

            <TaskDetailSheet
                open={sheetOpen}
                task={editingTask}
                draft={draftSeed}
                projects={projects}
                onClose={() => {
                    setSheetOpen(false);
                    setEditingTask(null);
                    setDraftSeed(null);
                }}
            />

            <Dialog open={saveOpen} onOpenChange={setSaveOpen}>
                <DialogContent className="max-w-sm">
                    <DialogHeader>
                        <DialogTitle>Save this view</DialogTitle>
                        <DialogDescription>
                            Name the current filters so you can re-apply them
                            from the task board or the command palette.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={saveView} className="space-y-3">
                        <input
                            type="text"
                            autoFocus
                            required
                            value={saveForm.data.name}
                            onChange={(e) =>
                                saveForm.setData('name', e.target.value)
                            }
                            placeholder="e.g. My urgent work"
                            aria-label="Saved view name"
                            className="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm"
                        />
                        {saveForm.errors.name && (
                            <p className="text-xs text-destructive">
                                {saveForm.errors.name}
                            </p>
                        )}
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setSaveOpen(false)}
                                className="rounded-lg px-3 py-1.5 text-xs text-muted-foreground"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={
                                    saveForm.processing ||
                                    saveForm.data.name.trim() === ''
                                }
                                className="rounded-lg bg-primary px-3.5 py-1.5 text-xs font-medium text-primary-foreground disabled:opacity-50"
                            >
                                Save view
                            </button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function FilterChip({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'rounded-full border px-2.5 py-1 text-xs font-medium transition',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-border text-muted-foreground hover:bg-muted hover:text-foreground',
            )}
        >
            {children}
        </button>
    );
}

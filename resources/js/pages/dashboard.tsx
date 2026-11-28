import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Building2,
    CalendarCheck,
    CalendarClock,
    CheckCircle2,
    CircleDashed,
    FolderKanban,
    ListTodo,
    Plus,
    Timer,
    TrendingUp,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { PRIORITY_DOTS, PRIORITY_STYLES } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type {
    DashboardProps,
    DashboardProject,
    UpcomingTask,
} from '@/types/dashboard';
import type { TaskPriority, TaskStatus } from '@/types/tasks';

/**
 * Colour + copy for each task status, shared by the breakdown panel.
 */
const STATUS_META: Record<
    TaskStatus,
    { label: string; bar: string; dot: string }
> = {
    todo: {
        label: 'To do',
        bar: 'bg-status-todo',
        dot: 'bg-status-todo',
    },
    in_progress: {
        label: 'In progress',
        bar: 'bg-status-progress',
        dot: 'bg-status-progress',
    },
    review: {
        label: 'In review',
        bar: 'bg-status-review',
        dot: 'bg-status-review',
    },
    done: {
        label: 'Done',
        bar: 'bg-status-done',
        dot: 'bg-status-done',
    },
};

/**
 * Colour + copy for each priority, reused by the stacked bar and the chips.
 * The ramp itself lives in the theme, shared with the task list and board.
 */
const PRIORITY_META: Record<
    TaskPriority,
    { label: string; bar: string; chip: string }
> = {
    low: { label: 'Low', bar: PRIORITY_DOTS.low, chip: PRIORITY_STYLES.low },
    medium: {
        label: 'Medium',
        bar: PRIORITY_DOTS.medium,
        chip: PRIORITY_STYLES.medium,
    },
    high: {
        label: 'High',
        bar: PRIORITY_DOTS.high,
        chip: PRIORITY_STYLES.high,
    },
    urgent: {
        label: 'Urgent',
        bar: PRIORITY_DOTS.urgent,
        chip: PRIORITY_STYLES.urgent,
    },
};

const PROJECT_STATUS_STYLES: Record<string, string> = {
    planning: PRIORITY_STYLES.low,
    active: 'bg-success-surface text-success',
    on_hold: PRIORITY_STYLES.high,
    completed: PRIORITY_STYLES.medium,
    archived: 'bg-muted text-muted-foreground',
};

const DAY_MS = 86_400_000;

/**
 * Percentage of `part` in `total`, clamped to 0–100 so bars never overflow.
 */
function percent(part: number, total: number): number {
    if (total <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, Math.round((part / total) * 100)));
}

/**
 * Human friendly due-date label plus the tone used to colour it.
 */
function dueLabel(iso: string): {
    text: string;
    tone: 'overdue' | 'today' | 'soon' | 'later';
} {
    const due = new Date(iso);
    const today = new Date();
    const startOfToday = new Date(
        today.getFullYear(),
        today.getMonth(),
        today.getDate(),
    ).getTime();
    const startOfDue = new Date(
        due.getFullYear(),
        due.getMonth(),
        due.getDate(),
    ).getTime();
    const days = Math.round((startOfDue - startOfToday) / DAY_MS);

    if (days < 0) {
        return { text: `${Math.abs(days)}d overdue`, tone: 'overdue' };
    }

    if (days === 0) {
        return { text: 'Due today', tone: 'today' };
    }

    if (days === 1) {
        return { text: 'Due tomorrow', tone: 'soon' };
    }

    return {
        text: `Due ${due.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}`,
        tone: 'later',
    };
}

const DUE_TONES: Record<ReturnType<typeof dueLabel>['tone'], string> = {
    overdue: 'text-destructive',
    today: 'text-priority-high-foreground',
    soon: 'text-muted-foreground',
    later: 'text-muted-foreground',
};

/**
 * Thin progress track used by the stat cards and the project list.
 */
function ProgressBar({
    value,
    className,
}: {
    value: number;
    className?: string;
}) {
    return (
        <div
            role="progressbar"
            aria-valuenow={value}
            aria-valuemin={0}
            aria-valuemax={100}
            className="h-1.5 w-full overflow-hidden rounded-full bg-muted"
        >
            <div
                className={cn('h-full rounded-full transition-all', className)}
                style={{ width: `${value}%` }}
            />
        </div>
    );
}

/**
 * Large summary tile: icon, headline number and one supporting line.
 */
function StatCard({
    label,
    value,
    hint,
    icon,
    iconClass,
    footer,
    href,
}: {
    label: string;
    value: ReactNode;
    hint: string;
    icon: ReactNode;
    iconClass: string;
    footer?: ReactNode;
    href: string;
}) {
    return (
        <Link
            href={href}
            className="block rounded-xl border border-border bg-card p-5 transition hover:border-primary/40 hover:shadow-sm focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20 focus-visible:outline-none"
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                        {label}
                    </p>
                    <p className="mt-2 text-3xl font-semibold tracking-tight text-foreground tabular-nums">
                        {value}
                    </p>
                </div>
                <span
                    className={cn(
                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                        iconClass,
                    )}
                >
                    {icon}
                </span>
            </div>

            <p className="mt-3 truncate text-xs text-muted-foreground">
                {hint}
            </p>
            {footer && <div className="mt-3">{footer}</div>}
        </Link>
    );
}

/**
 * Compact "needs attention" tile used for overdue / due today / done this week.
 */
function FocusCard({
    label,
    value,
    icon,
    className,
    href,
}: {
    label: string;
    value: number;
    icon: ReactNode;
    className: string;
    href: string;
}) {
    return (
        <Link
            href={href}
            className="flex items-center gap-3 rounded-xl border border-border bg-card px-4 py-3 transition hover:border-primary/40 hover:shadow-sm focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20 focus-visible:outline-none"
        >
            <span
                className={cn(
                    'flex h-8 w-8 items-center justify-center rounded-lg',
                    className,
                )}
            >
                {icon}
            </span>
            <div>
                <p className="text-lg leading-none font-semibold text-foreground tabular-nums">
                    {value}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">{label}</p>
            </div>
        </Link>
    );
}

/**
 * Section wrapper so every panel shares the same border, padding and heading.
 */
function Panel({
    title,
    action,
    children,
    className,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'flex flex-col rounded-xl border border-border bg-card',
                className,
            )}
        >
            <header className="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                <h2 className="text-sm font-semibold text-foreground">
                    {title}
                </h2>
                {action}
            </header>
            <div className="flex-1 p-5">{children}</div>
        </section>
    );
}

/**
 * One upcoming task row: title, project context and a due-date badge.
 */
function UpcomingRow({ task }: { task: UpcomingTask }) {
    const due = task.expected_date ? dueLabel(task.expected_date) : null;
    const priority = PRIORITY_META[task.priority];

    return (
        <li className="flex items-start justify-between gap-3 py-2.5">
            <div className="min-w-0">
                <Link
                    href="/tasks"
                    className="line-clamp-1 text-sm font-medium text-foreground hover:underline"
                >
                    {task.title}
                </Link>
                <p className="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                    <FolderKanban className="h-3 w-3" />
                    <span className="truncate">
                        {task.project?.name ?? 'Personal task'}
                    </span>
                </p>
            </div>

            <div className="flex shrink-0 flex-col items-end gap-1">
                <span
                    className={cn(
                        'rounded px-1.5 py-0.5 text-[11px] font-medium uppercase',
                        priority.chip,
                    )}
                >
                    {priority.label}
                </span>
                {due && (
                    <span className={cn('text-xs', DUE_TONES[due.tone])}>
                        {due.text}
                    </span>
                )}
            </div>
        </li>
    );
}

/**
 * Project progress row: completion bar plus the raw task counts.
 */
function ProjectRow({ project }: { project: DashboardProject }) {
    const progress = project.progress.percent;
    const steps = project.progress.steps_total;

    return (
        <li className="space-y-1.5 py-2.5">
            <div className="flex items-center justify-between gap-3">
                <Link
                    href={`/projects/${project.id}`}
                    className="line-clamp-1 text-sm font-medium text-foreground hover:underline"
                >
                    {project.name}
                </Link>
                <span
                    className={cn(
                        'shrink-0 rounded px-1.5 py-0.5 text-[11px] font-medium uppercase',
                        PROJECT_STATUS_STYLES[project.status] ??
                            PROJECT_STATUS_STYLES.archived,
                    )}
                >
                    {project.status.replace('_', ' ')}
                </span>
            </div>
            <ProgressBar value={progress} className="bg-success" />
            <p className="text-xs text-muted-foreground tabular-nums">
                {project.progress.tasks_done} of {project.progress.tasks_total}{' '}
                tasks done
                {steps > 0
                    ? ` · ${project.progress.steps_done}/${steps} steps`
                    : ''}{' '}
                · {progress}%
            </p>
        </li>
    );
}

/**
 * Dashboard: the user's task, project, team and organisation statistics.
 *
 * All counts come from `DashboardController` and already respect the same
 * visibility rules as the task board and project pages.
 */
export default function Dashboard({
    stats,
    tasksByStatus,
    tasksByPriority,
    projects,
    organisations,
    upcoming,
    workload,
}: DashboardProps) {
    const { auth } = usePage().props;
    const firstName = auth.user.name.split(' ')[0];

    const { tasks } = stats;
    const openPriorities = Object.values(tasksByPriority).reduce(
        (sum, count) => sum + count,
        0,
    );
    const today = new Date().toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    });

    const statusOrder: TaskStatus[] = ['todo', 'in_progress', 'review', 'done'];
    const priorityOrder: TaskPriority[] = ['urgent', 'high', 'medium', 'low'];
    const busiest = workload.reduce((max, row) => Math.max(max, row.open), 1);

    return (
        <>
            <Head title="Dashboard" />

            <div className="mx-auto w-full max-w-6xl min-w-0 space-y-6 px-4 py-8">
                {/* Greeting + primary actions */}
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                            {today}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-foreground">
                            Welcome back, {firstName}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {tasks.open} open{' '}
                            {tasks.open === 1 ? 'task' : 'tasks'} across{' '}
                            {stats.projects.total}{' '}
                            {stats.projects.total === 1
                                ? 'project'
                                : 'projects'}{' '}
                            and {stats.organisations.total}{' '}
                            {stats.organisations.total === 1
                                ? 'organisation'
                                : 'organisations'}
                            .
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link
                            href="/my-day"
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium whitespace-nowrap text-foreground hover:bg-muted"
                        >
                            <CalendarCheck className="h-3.5 w-3.5" />
                            My Day
                        </Link>
                        <Link
                            href="/tasks"
                            className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium whitespace-nowrap text-primary-foreground hover:bg-primary/90"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            New task
                        </Link>
                        <Link
                            href="/organisations"
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium whitespace-nowrap text-foreground hover:bg-muted"
                        >
                            <Building2 className="h-3.5 w-3.5" />
                            Organisations
                        </Link>
                        <Link
                            href="/reports"
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium whitespace-nowrap text-foreground hover:bg-muted"
                        >
                            <TrendingUp className="h-3.5 w-3.5" />
                            Reports
                        </Link>
                    </div>
                </header>

                {/* Headline statistics */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Open tasks"
                        value={tasks.open}
                        hint={`${tasks.total} in total · ${tasks.assigned_to_me} assigned to you`}
                        icon={<ListTodo className="h-4 w-4" />}
                        iconClass="bg-muted text-muted-foreground"
                        href="/tasks"
                        footer={
                            <ProgressBar
                                value={tasks.completion_rate}
                                className="bg-success"
                            />
                        }
                    />
                    <StatCard
                        label="Projects"
                        value={stats.projects.total}
                        hint={`${stats.teams.total} ${stats.teams.total === 1 ? 'team' : 'teams'} you belong to`}
                        icon={<FolderKanban className="h-4 w-4" />}
                        iconClass="bg-priority-medium text-priority-medium-foreground"
                        href="/projects"
                    />
                    <StatCard
                        label="Organisations"
                        value={stats.organisations.total}
                        hint={
                            organisations.length > 0
                                ? organisations
                                      .map((organisation) => organisation.name)
                                      .join(', ')
                                : 'No shared workspaces yet'
                        }
                        icon={<Building2 className="h-4 w-4" />}
                        iconClass="bg-workspace-violet/15 text-workspace-violet"
                        href="/organisations"
                    />
                    <StatCard
                        label="Completion rate"
                        value={`${tasks.completion_rate}%`}
                        hint={`${tasks.completed} of ${tasks.total} tasks completed`}
                        icon={<TrendingUp className="h-4 w-4" />}
                        iconClass="bg-success-surface text-success"
                        href="/tasks/completed"
                        footer={
                            <ProgressBar
                                value={tasks.completion_rate}
                                className="bg-success"
                            />
                        }
                    />
                </div>

                {/* Things that need attention now */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <FocusCard
                        label="Overdue"
                        value={tasks.overdue}
                        icon={<AlertTriangle className="h-4 w-4" />}
                        className="bg-priority-urgent text-priority-urgent-foreground"
                        href="/tasks?due=overdue"
                    />
                    <FocusCard
                        label="Due today"
                        value={tasks.due_today}
                        icon={<CalendarClock className="h-4 w-4" />}
                        className="bg-priority-high text-priority-high-foreground"
                        href="/tasks?due=today"
                    />
                    <FocusCard
                        label="Completed this week"
                        value={tasks.completed_this_week}
                        icon={<CheckCircle2 className="h-4 w-4" />}
                        className="bg-success-surface text-success"
                        href="/tasks/completed"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Status + priority breakdown */}
                    <Panel title="Task breakdown">
                        <div className="space-y-5">
                            <div className="space-y-3">
                                <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                    By status
                                </p>
                                {statusOrder.map((status) => {
                                    const meta = STATUS_META[status];
                                    const count = tasksByStatus[status];

                                    return (
                                        <div key={status} className="space-y-1">
                                            <div className="flex items-center justify-between text-xs">
                                                <span className="flex items-center gap-2 text-muted-foreground">
                                                    <span
                                                        className={cn(
                                                            'h-2 w-2 rounded-full',
                                                            meta.dot,
                                                        )}
                                                    />
                                                    {meta.label}
                                                </span>
                                                <span className="text-muted-foreground tabular-nums">
                                                    {count} ·{' '}
                                                    {percent(
                                                        count,
                                                        tasks.total,
                                                    )}
                                                    %
                                                </span>
                                            </div>
                                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className={cn(
                                                        'h-full rounded-full',
                                                        meta.bar,
                                                    )}
                                                    style={{
                                                        width: `${percent(count, tasks.total)}%`,
                                                    }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            <div className="space-y-3 border-t border-border pt-4">
                                <div className="flex items-center justify-between">
                                    <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                                        Open by priority
                                    </p>
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {openPriorities} open
                                    </span>
                                </div>

                                {openPriorities === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Nothing open — enjoy the clear runway.
                                    </p>
                                ) : (
                                    <>
                                        <div className="flex h-2 w-full overflow-hidden rounded-full bg-muted">
                                            {priorityOrder.map((priority) => {
                                                const count =
                                                    tasksByPriority[priority];

                                                if (count === 0) {
                                                    return null;
                                                }

                                                return (
                                                    <div
                                                        key={priority}
                                                        className={
                                                            PRIORITY_META[
                                                                priority
                                                            ].bar
                                                        }
                                                        style={{
                                                            width: `${percent(count, openPriorities)}%`,
                                                        }}
                                                        title={`${PRIORITY_META[priority].label}: ${count}`}
                                                    />
                                                );
                                            })}
                                        </div>

                                        <div className="flex flex-wrap gap-x-4 gap-y-2">
                                            {priorityOrder.map((priority) => (
                                                <span
                                                    key={priority}
                                                    className="flex items-center gap-1.5 text-xs text-muted-foreground"
                                                >
                                                    <span
                                                        className={cn(
                                                            'h-2 w-2 rounded-full',
                                                            PRIORITY_META[
                                                                priority
                                                            ].bar,
                                                        )}
                                                    />
                                                    {
                                                        PRIORITY_META[priority]
                                                            .label
                                                    }
                                                    <span className="text-muted-foreground tabular-nums">
                                                        {
                                                            tasksByPriority[
                                                                priority
                                                            ]
                                                        }
                                                    </span>
                                                </span>
                                            ))}
                                        </div>
                                    </>
                                )}
                            </div>
                        </div>
                    </Panel>

                    {/* Next deadlines */}
                    <Panel
                        title="Upcoming deadlines"
                        action={
                            <Link
                                href="/tasks"
                                className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                            >
                                All tasks
                                <ArrowRight className="h-3 w-3" />
                            </Link>
                        }
                    >
                        {upcoming.length === 0 ? (
                            <div className="flex h-full min-h-32 flex-col items-center justify-center gap-2 text-center">
                                <CircleDashed className="h-6 w-6 text-muted-foreground/60" />
                                <p className="text-sm text-muted-foreground">
                                    No dated tasks coming up.
                                </p>
                            </div>
                        ) : (
                            <ul className="divide-y divide-border">
                                {upcoming.map((task) => (
                                    <UpcomingRow key={task.id} task={task} />
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Project progress */}
                    <Panel
                        title="Project progress"
                        action={
                            <Link
                                href="/organisations"
                                className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                            >
                                Browse
                                <ArrowRight className="h-3 w-3" />
                            </Link>
                        }
                    >
                        {projects.length === 0 ? (
                            <div className="flex h-full min-h-32 flex-col items-center justify-center gap-2 text-center">
                                <FolderKanban className="h-6 w-6 text-muted-foreground/60" />
                                <p className="text-sm text-muted-foreground">
                                    No projects yet.
                                </p>
                            </div>
                        ) : (
                            <ul className="divide-y divide-border">
                                {projects.map((project) => (
                                    <ProjectRow
                                        key={project.id}
                                        project={project}
                                    />
                                ))}
                            </ul>
                        )}
                    </Panel>

                    {/* Organisations the user belongs to */}
                    <Panel title="Your organisations">
                        {organisations.length === 0 ? (
                            <div className="flex h-full min-h-32 flex-col items-center justify-center gap-3 text-center">
                                <Building2 className="h-6 w-6 text-muted-foreground/60" />
                                <p className="text-sm text-muted-foreground">
                                    You are not part of an organisation yet.
                                </p>
                                <Link
                                    href="/organisations"
                                    className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                                >
                                    <Plus className="h-3 w-3" />
                                    Create one
                                </Link>
                            </div>
                        ) : (
                            <ul className="divide-y divide-border">
                                {organisations.map((organisation) => (
                                    <li
                                        key={organisation.id}
                                        className="flex items-center justify-between gap-3 py-2.5"
                                    >
                                        <Link
                                            href={`/organisations/${organisation.id}`}
                                            className="flex min-w-0 items-center gap-2 text-sm font-medium text-foreground hover:underline"
                                        >
                                            <Building2 className="h-4 w-4 shrink-0 text-muted-foreground" />
                                            <span className="truncate">
                                                {organisation.name}
                                            </span>
                                        </Link>
                                        <span className="flex shrink-0 items-center gap-3 text-xs text-muted-foreground">
                                            <span className="inline-flex items-center gap-1">
                                                <Users className="h-3 w-3" />
                                                {organisation.members_count}
                                            </span>
                                            <span className="inline-flex items-center gap-1">
                                                <FolderKanban className="h-3 w-3" />
                                                {organisation.projects_count}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <Panel
                    title="Workload by assignee"
                    action={
                        <Link
                            href="/reports"
                            className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                        >
                            Full report
                            <ArrowRight className="h-3 w-3" />
                        </Link>
                    }
                >
                    {workload.length === 0 ? (
                        <div className="flex h-full min-h-24 flex-col items-center justify-center gap-2 text-center">
                            <Users className="h-6 w-6 text-muted-foreground/60" />
                            <p className="text-sm text-muted-foreground">
                                No open work is assigned yet.
                            </p>
                        </div>
                    ) : (
                        <ul className="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                            {workload.map((row) => (
                                <li key={row.id} className="space-y-1.5">
                                    <div className="flex items-center justify-between gap-2 text-xs">
                                        <span className="font-medium text-foreground/80">
                                            {row.name}
                                        </span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {row.open} open · {row.total} total
                                        </span>
                                    </div>
                                    <ProgressBar
                                        value={Math.round(
                                            (row.open / busiest) * 100,
                                        )}
                                        className={
                                            row.open / busiest > 0.66
                                                ? 'bg-priority-high-solid'
                                                : 'bg-primary'
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                {tasks.total === 0 && (
                    <div className="flex flex-col items-start gap-3 rounded-xl border border-dashed border-border bg-muted/40 px-5 py-6 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-3">
                            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-card text-muted-foreground">
                                <Timer className="h-4 w-4" />
                            </span>
                            <div>
                                <p className="text-sm font-medium text-foreground">
                                    Nothing on your plate yet
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Capture a quick task, then group the work
                                    into projects and teams.
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/tasks"
                            className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            Create your first task
                        </Link>
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};

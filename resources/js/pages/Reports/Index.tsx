import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    CheckCircle2,
    Copy,
    Gauge,
    Link2,
    Plus,
    Send,
    Trash2,
    Users,
    Webhook as WebhookIcon,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { toast } from 'sonner';
import { cn } from '@/lib/utils';
import type {
    AdminOrganisation,
    CalendarFeedItem,
    ProgressRollup,
    ReportsProps,
    ReportsProject,
    ReportsTeam,
    WebhookItem,
} from '@/types/reporting';

/**
 * Shared progress track for every rollup on the page.
 */
function Meter({ value, className }: { value: number; className?: string }) {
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

function rollupHint(progress: ProgressRollup): string {
    const parts = [`${progress.tasks_done}/${progress.tasks_total} tasks`];

    if (progress.steps_total > 0) {
        parts.push(`${progress.steps_done}/${progress.steps_total} steps`);
    }

    return parts.join(' · ');
}

function Panel({
    title,
    hint,
    children,
}: {
    title: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-xl border border-border bg-card">
            <header className="border-b border-border px-5 py-3.5">
                <h2 className="text-sm font-semibold text-foreground">
                    {title}
                </h2>
                {hint && (
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {hint}
                    </p>
                )}
            </header>
            <div className="p-5">{children}</div>
        </section>
    );
}

function ProjectProgress({ project }: { project: ReportsProject }) {
    return (
        <li className="space-y-1.5 py-2.5">
            <div className="flex items-center justify-between gap-3">
                <Link
                    href={`/projects/${project.id}`}
                    className="line-clamp-1 text-sm font-medium text-foreground hover:underline"
                >
                    {project.name}
                </Link>
                <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                    {project.progress.percent}%
                </span>
            </div>
            <Meter value={project.progress.percent} className="bg-success" />
            <p className="text-xs text-muted-foreground tabular-nums">
                {project.organisation?.name ?? 'Personal project'} ·{' '}
                {rollupHint(project.progress)}
            </p>
        </li>
    );
}

function TeamProgress({ team }: { team: ReportsTeam }) {
    return (
        <li className="space-y-1.5 py-2.5">
            <div className="flex items-center justify-between gap-3">
                <span className="line-clamp-1 text-sm font-medium text-foreground">
                    {team.name}
                </span>
                <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                    {team.progress.percent}%
                </span>
            </div>
            <Meter value={team.progress.percent} className="bg-primary" />
            <p className="text-xs text-muted-foreground tabular-nums">
                {team.project?.name ?? 'Project team'} ·{' '}
                {rollupHint(team.progress)}
            </p>
        </li>
    );
}

function CalendarFeedForm({
    projects,
    teams,
}: {
    projects: ReportsProject[];
    teams: ReportsTeam[];
}) {
    const { data, setData, post, processing, reset, errors } = useForm({
        name: '',
        project_id: '',
        team_id: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/calendar-feeds', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                toast.success('Calendar feed created.');
            },
        });
    };

    return (
        <form onSubmit={submit} className="space-y-2">
            <div className="grid gap-2 sm:grid-cols-3">
                <input
                    type="text"
                    required
                    placeholder="Feed name (e.g. My deadlines)"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                />
                <select
                    value={data.project_id}
                    onChange={(e) => setData('project_id', e.target.value)}
                    aria-label="Calendar feed project"
                    className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                >
                    <option value="">All visible projects</option>
                    {projects.map((project) => (
                        <option key={project.id} value={project.id}>
                            {project.name}
                        </option>
                    ))}
                </select>
                <select
                    value={data.team_id}
                    onChange={(e) => setData('team_id', e.target.value)}
                    aria-label="Calendar feed team"
                    className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                >
                    <option value="">Any team</option>
                    {teams.map((team) => (
                        <option key={team.id} value={team.id}>
                            {team.name}
                        </option>
                    ))}
                </select>
            </div>
            {Object.values(errors).map((error) => (
                <p key={error} className="text-xs text-destructive">
                    {error}
                </p>
            ))}
            <div className="flex justify-end">
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white disabled:opacity-50"
                >
                    <Plus className="h-3.5 w-3.5" />
                    Create feed
                </button>
            </div>
        </form>
    );
}

function FeedRow({ feed }: { feed: CalendarFeedItem }) {
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(feed.url);
            toast.success('Subscription URL copied.');
        } catch {
            toast.error('Could not copy the URL.');
        }
    };

    return (
        <li className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
                <p className="flex items-center gap-1.5 text-sm font-medium text-foreground">
                    <CalendarClock className="h-4 w-4 text-muted-foreground" />
                    {feed.name}
                </p>
                <p className="truncate text-xs text-muted-foreground">
                    {feed.project?.name ??
                        feed.team?.name ??
                        'All visible tasks'}{' '}
                    · {feed.url}
                </p>
            </div>
            <div className="flex shrink-0 items-center gap-1">
                <button
                    type="button"
                    onClick={copy}
                    className="inline-flex items-center gap-1 rounded-lg border border-border px-2 py-1 text-xs text-foreground hover:bg-muted dark:hover:bg-accent"
                >
                    <Copy className="h-3 w-3" />
                    Copy
                </button>
                <a
                    href={feed.url}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1 rounded-lg border border-border px-2 py-1 text-xs text-foreground hover:bg-muted dark:hover:bg-accent"
                >
                    <Link2 className="h-3 w-3" />
                    Open
                </a>
                <button
                    type="button"
                    onClick={() =>
                        router.delete(`/calendar-feeds/${feed.id}`, {
                            preserveScroll: true,
                        })
                    }
                    aria-label={`Delete ${feed.name}`}
                    className="dark: rounded-lg p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                >
                    <Trash2 className="h-3.5 w-3.5" />
                </button>
            </div>
        </li>
    );
}

function webhookTone(status: number | null): string {
    if (status === null) {
        return 'bg-border dark:bg-muted-foreground/40';
    }

    if (status >= 200 && status < 300) {
        return 'bg-success';
    }

    return 'bg-destructive';
}

function webhookStatusLabel(webhook: WebhookItem): string {
    if (webhook.last_status === null) {
        return 'Not fired yet';
    }

    if (webhook.last_status === 0) {
        return 'Endpoint unreachable';
    }

    return `Last HTTP ${webhook.last_status}`;
}

function WebhookComposer({
    organisation,
}: {
    organisation: AdminOrganisation;
}) {
    const { data, setData, post, processing, reset, errors } = useForm({
        name: '',
        url: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(`/organisations/${organisation.id}/webhooks`, {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                toast.success('Webhook added.');
            },
        });
    };

    return (
        <div className="rounded-xl border border-border">
            <header className="flex items-center justify-between border-b border-border px-4 py-2.5">
                <div>
                    <p className="text-sm font-medium text-foreground">
                        {organisation.name}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        Signed with HMAC-SHA256 · task.completed
                    </p>
                </div>
                <span className="rounded bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                    {organisation.webhooks.length} hook
                    {organisation.webhooks.length === 1 ? '' : 's'}
                </span>
            </header>

            <div className="space-y-3 p-4">
                {organisation.webhooks.length === 0 ? (
                    <p className="text-xs text-muted-foreground">
                        No endpoints yet. Add one below to receive a signed
                        payload whenever a task is completed.
                    </p>
                ) : (
                    <ul className="divide-y divide-border">
                        {organisation.webhooks.map((webhook) => (
                            <li
                                key={webhook.id}
                                className="flex flex-col gap-2 py-2.5 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <p className="flex items-center gap-1.5 text-sm font-medium text-foreground">
                                        <span
                                            className={cn(
                                                'h-2 w-2 rounded-full',
                                                webhookTone(
                                                    webhook.last_status,
                                                ),
                                            )}
                                        />
                                        {webhook.name}
                                    </p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {webhook.url} ·{' '}
                                        {webhookStatusLabel(webhook)}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                `/organisations/${organisation.id}/webhooks/${webhook.id}/test`,
                                                {},
                                                {
                                                    preserveScroll: true,
                                                    onSuccess: () =>
                                                        toast.success(
                                                            'Test payload sent.',
                                                        ),
                                                },
                                            )
                                        }
                                        className="inline-flex items-center gap-1 rounded-lg border border-border px-2 py-1 text-xs text-foreground hover:bg-muted dark:hover:bg-accent"
                                    >
                                        <Send className="h-3 w-3" />
                                        Test
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.delete(
                                                `/organisations/${organisation.id}/webhooks/${webhook.id}`,
                                                { preserveScroll: true },
                                            )
                                        }
                                        aria-label={`Delete ${webhook.name}`}
                                        className="dark: rounded-lg p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <form onSubmit={submit} className="space-y-2">
                    <div className="grid gap-2 sm:grid-cols-2">
                        <input
                            type="text"
                            required
                            placeholder="Endpoint name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                        />
                        <input
                            type="url"
                            required
                            placeholder="https://hooks.example.com/taskwire"
                            value={data.url}
                            onChange={(e) => setData('url', e.target.value)}
                            className="rounded-lg border border-border bg-card px-3 py-1.5 text-xs dark:bg-foreground"
                        />
                    </div>
                    {Object.values(errors).map((error) => (
                        <p key={error} className="text-xs text-destructive">
                            {error}
                        </p>
                    ))}
                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white disabled:opacity-50"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            Add webhook
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

/**
 * Reporting & automation hub: progress rollups, workload, iCal feeds and
 * organisation webhooks. Everything is scoped server-side by visibility.
 */
export default function Reports({
    projects,
    teams,
    workload,
    calendar_feeds: feeds,
    organisations,
}: ReportsProps) {
    const [showFeedForm, setShowFeedForm] = useState(false);
    const busiest = workload.reduce((max, row) => Math.max(max, row.open), 1);

    return (
        <>
            <Head title="Reports" />

            <div className="mx-auto w-full max-w-6xl min-w-0 space-y-6 px-4 py-8">
                <header className="flex flex-col justify-between gap-4 border-b border-border pb-6 sm:flex-row sm:items-end">
                    <div>
                        <Link
                            href="/dashboard"
                            className="inline-flex items-center gap-1 text-xs font-medium tracking-wider text-muted-foreground uppercase hover:text-foreground"
                        >
                            <ArrowLeft className="h-3 w-3" />
                            Dashboard
                        </Link>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight text-foreground">
                            Reports &amp; Automation
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Progress blends finished tasks with checklist steps,
                            workload surfaces bottlenecks, and deadlines stay in
                            sync through iCal and webhooks.
                        </p>
                    </div>

                    <div className="flex shrink-0 gap-2 text-xs text-muted-foreground">
                        <span className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-2">
                            <CheckCircle2 className="h-3.5 w-3.5 text-success" />
                            {projects.length} projects
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-2">
                            <Users className="h-3.5 w-3.5 text-primary" />
                            {teams.length} teams
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-2">
                            <CalendarClock className="h-3.5 w-3.5 text-workspace-violet" />
                            {feeds.length} feeds
                        </span>
                    </div>
                </header>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Panel
                        title="Project progress"
                        hint="Blended task + step completion"
                    >
                        {projects.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No visible projects yet.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {projects.map((project) => (
                                    <ProjectProgress
                                        key={project.id}
                                        project={project}
                                    />
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <div className="space-y-6">
                        <Panel
                            title="Team progress"
                            hint="Teams inside your visible projects"
                        >
                            {teams.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No teams yet.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border">
                                    {teams.map((team) => (
                                        <TeamProgress
                                            key={team.id}
                                            team={team}
                                        />
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <Panel
                            title="Assignee workload"
                            hint="Open tasks per person, busiest first"
                        >
                            {workload.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No open work is assigned yet.
                                </p>
                            ) : (
                                <ul className="space-y-3">
                                    {workload.map((row) => (
                                        <li key={row.id} className="space-y-1">
                                            <div className="flex items-center justify-between gap-2 text-xs">
                                                <span className="flex items-center gap-1.5 font-medium text-foreground">
                                                    <Gauge className="h-3 w-3 text-muted-foreground" />
                                                    {row.name}
                                                </span>
                                                <span className="text-muted-foreground tabular-nums">
                                                    {row.open} open ·{' '}
                                                    {row.total} total
                                                </span>
                                            </div>
                                            <Meter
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
                    </div>
                </div>

                <Panel
                    title="Calendar feeds"
                    hint="Read-only .ics subscriptions for expected-date deadlines"
                >
                    <div className="space-y-4">
                        {feeds.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No calendar feeds yet. Create one and subscribe
                                from Google Calendar, Apple Calendar or Outlook.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {feeds.map((feed) => (
                                    <FeedRow key={feed.id} feed={feed} />
                                ))}
                            </ul>
                        )}

                        {showFeedForm ? (
                            <CalendarFeedForm
                                projects={projects}
                                teams={teams}
                            />
                        ) : (
                            <button
                                type="button"
                                onClick={() => setShowFeedForm(true)}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground hover:bg-muted"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                New calendar feed
                            </button>
                        )}
                    </div>
                </Panel>

                <Panel
                    title="Webhooks"
                    hint="Outbound POSTs when a task moves to done, signed with HMAC-SHA256"
                >
                    {organisations.length === 0 ? (
                        <div className="flex items-start gap-3 rounded-lg border border-dashed border-border px-4 py-5">
                            <WebhookIcon className="mt-0.5 h-4 w-4 text-muted-foreground" />
                            <div>
                                <p className="text-sm font-medium text-foreground">
                                    No manageable organisations
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Ask an organisation owner or admin to add a
                                    webhook.
                                </p>
                            </div>
                        </div>
                    ) : (
                        <div className="grid gap-4 lg:grid-cols-2">
                            {organisations.map((organisation) => (
                                <WebhookComposer
                                    key={organisation.id}
                                    organisation={organisation}
                                />
                            ))}
                        </div>
                    )}
                </Panel>
            </div>
        </>
    );
}

Reports.layout = {
    breadcrumbs: [
        {
            title: 'Reports',
            href: '/reports',
        },
    ],
};

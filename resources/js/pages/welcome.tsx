import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarCheck,
    Circle,
    Columns3,
    Repeat,
    Users,
} from 'lucide-react';
import { BrandLogo } from '@/components/brand-logo';
import { PRIORITY_STYLES } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { dashboard, login, register } from '@/routes';

/**
 * One row of the product demonstration: the same task shape the app renders,
 * used here to show how a personal errand and delegated work share a screen.
 */
function DemoRow({
    title,
    priority,
    project,
    meta,
    done = false,
}: {
    title: string;
    priority: keyof typeof PRIORITY_STYLES;
    project?: string;
    meta?: string;
    done?: boolean;
}) {
    return (
        <li className="flex items-start gap-3 px-4 py-3">
            <span
                className={cn(
                    'mt-0.5 shrink-0',
                    done ? 'text-success' : 'text-muted-foreground/60',
                )}
            >
                <Circle className="h-4 w-4" strokeWidth={2.5} />
            </span>
            <div className="min-w-0">
                <p
                    className={cn(
                        'truncate text-sm font-medium',
                        done
                            ? 'text-muted-foreground line-through'
                            : 'text-card-foreground',
                    )}
                >
                    {title}
                </p>
                <div className="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-muted-foreground">
                    <span
                        className={cn(
                            'rounded-full px-1.5 py-0.5 font-medium capitalize',
                            PRIORITY_STYLES[priority],
                        )}
                    >
                        {priority}
                    </span>
                    {project && <span className="truncate">{project}</span>}
                    {meta && <span className="tabular-nums">{meta}</span>}
                </div>
            </div>
        </li>
    );
}

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Redone" />

            <div className="min-h-screen bg-background text-foreground">
                <header className="mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-2.5">
                        <BrandLogo className="size-8" />
                        <span className="text-[15px] font-semibold tracking-tight">
                            Redone
                        </span>
                    </Link>

                    <nav className="flex items-center gap-2 text-sm">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="hidden items-center gap-1.5 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition hover:bg-primary/90 sm:inline-flex"
                            >
                                Open dashboard
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="rounded-lg px-3 py-2 font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                >
                                    Log in
                                </Link>
                                <Link
                                    href={register()}
                                    className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition hover:bg-primary/90"
                                >
                                    Get started
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto grid w-full max-w-6xl items-center gap-14 px-6 pt-10 pb-20 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:px-8 lg:pt-16 lg:pb-28">
                    <div>
                        <h1 className="text-4xl leading-[1.05] font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                            One task.
                            <br />
                            Then the whole project.
                        </h1>

                        <p className="mt-6 max-w-[52ch] text-base leading-relaxed text-muted-foreground">
                            Redone captures a thought in a single bar — title,
                            priority, Enter. Projects, teams and delegated work
                            appear on the same screen the moment your list stops
                            being enough.
                        </p>

                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <Link
                                href={auth.user ? dashboard() : register()}
                                className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition hover:bg-primary/90"
                            >
                                {auth.user
                                    ? 'Open dashboard'
                                    : 'Start with a task'}
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                            <Link
                                href={auth.user ? '/tasks' : login()}
                                className="inline-flex items-center rounded-lg border border-border px-5 py-2.5 text-sm font-medium text-foreground transition hover:bg-muted"
                            >
                                {auth.user ? 'See my tasks' : 'Log in'}
                            </Link>
                        </div>

                        <dl className="mt-12 grid gap-6 border-t border-border pt-8 text-sm sm:grid-cols-3">
                            <div>
                                <dt className="flex items-center gap-1.5 font-medium">
                                    <CalendarCheck className="h-4 w-4 text-primary" />
                                    Capture first
                                </dt>
                                <dd className="mt-1 text-muted-foreground">
                                    One bar, one keystroke to save.
                                </dd>
                            </div>
                            <div>
                                <dt className="flex items-center gap-1.5 font-medium">
                                    <Columns3 className="h-4 w-4 text-primary" />
                                    Three views
                                </dt>
                                <dd className="mt-1 text-muted-foreground">
                                    List, board and calendar read the same
                                    tasks.
                                </dd>
                            </div>
                            <div>
                                <dt className="flex items-center gap-1.5 font-medium">
                                    <Users className="h-4 w-4 text-primary" />
                                    Room to grow
                                </dt>
                                <dd className="mt-1 text-muted-foreground">
                                    Teams, blockers and reports when you need
                                    them.
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {/* The mechanism, shown at two scales: a personal errand and
                        the delegated work that follows it. */}
                    <div className="space-y-4">
                        <section className="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                            <header className="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
                                <div>
                                    <p className="text-sm font-semibold">
                                        My Day
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Personal tasks
                                    </p>
                                </div>
                                <span className="rounded-full border border-border px-2 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums">
                                    3
                                </span>
                            </header>

                            <ul className="divide-y divide-border">
                                <DemoRow title="Buy milk" priority="low" />
                                <DemoRow
                                    title="Draft the Q3 proposal"
                                    priority="medium"
                                    project="Acme Studio"
                                    meta="Fri"
                                />
                                <DemoRow
                                    title="Book the design review"
                                    priority="high"
                                    project="Acme Studio / Design"
                                    meta="2/5 steps"
                                />
                            </ul>
                        </section>

                        <section className="rounded-xl border border-border bg-card p-4">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="size-2 rounded-full bg-workspace-indigo" />
                                        <p className="text-sm font-semibold">
                                            Acme Studio
                                        </p>
                                    </div>
                                    <p className="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <Users className="h-3.5 w-3.5" />4
                                        members · 2 teams
                                    </p>
                                </div>
                                <span className="rounded bg-success-surface px-1.5 py-0.5 text-[11px] font-medium text-success uppercase">
                                    Active
                                </span>
                            </div>

                            <div className="mt-4 space-y-2">
                                <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div className="h-full w-[62%] rounded-full bg-success" />
                                </div>
                                <div className="flex items-center justify-between text-xs text-muted-foreground tabular-nums">
                                    <span>5 of 8 tasks done</span>
                                    <span className="inline-flex items-center gap-1">
                                        <Repeat className="h-3 w-3" />
                                        Weekly review
                                    </span>
                                </div>
                            </div>
                        </section>
                    </div>
                </main>

                <footer className="mx-auto w-full max-w-6xl px-6 pb-10 text-xs text-muted-foreground lg:px-8">
                    Redone — personal tasks first, organisations when you need
                    them.
                </footer>
            </div>
        </>
    );
}

import { Head, Link } from '@inertiajs/react';
import { Building2, FolderKanban, Users } from 'lucide-react';

interface ProjectIndexItem {
    id: number;
    name: string;
    description: string | null;
    status: string;
    tasks_count: number;
    teams_count: number;
    organisation: { id: number; name: string } | null;
    progress: { percent: number; tasks_total: number };
}

export default function ProjectsIndex({
    projects,
}: {
    projects: ProjectIndexItem[];
}) {
    return (
        <>
            <Head title="Projects" />

            <div className="mx-auto w-full max-w-5xl min-w-0 space-y-6 px-4 py-8">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground">
                            Projects
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Every project you can reach, with its teams and
                            progress.
                        </p>
                    </div>

                    <Link
                        href="/organisations"
                        className="inline-flex items-center gap-1.5 self-start rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted"
                    >
                        <Building2 className="h-3.5 w-3.5" />
                        Organisations
                    </Link>
                </div>

                {projects.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-border bg-card p-10 text-center">
                        <FolderKanban className="mx-auto h-8 w-8 text-muted-foreground" />
                        <p className="mt-3 text-sm font-medium text-foreground">
                            No projects yet
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Projects are created inside an organisation.
                        </p>
                        <Link
                            href="/organisations"
                            className="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Go to organisations
                        </Link>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {projects.map((project) => (
                            <Link
                                key={project.id}
                                href={`/projects/${project.id}`}
                                className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 transition hover:border-primary/40 hover:shadow-sm focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20 focus-visible:outline-none"
                            >
                                <div>
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex min-w-0 items-center gap-2">
                                            <FolderKanban className="h-4 w-4 shrink-0 text-muted-foreground" />
                                            <h2 className="truncate font-semibold text-foreground">
                                                {project.name}
                                            </h2>
                                        </div>
                                        {project.organisation && (
                                            <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground">
                                                <Building2 className="h-3 w-3" />
                                                {project.organisation.name}
                                            </span>
                                        )}
                                    </div>
                                    <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">
                                        {project.description ||
                                            'No description provided.'}
                                    </p>
                                </div>

                                <div className="mt-4 flex items-center gap-2 text-xs text-muted-foreground">
                                    <div className="h-1 flex-1 overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full bg-success"
                                            style={{
                                                width: `${project.progress.percent}%`,
                                            }}
                                        />
                                    </div>
                                    <span className="shrink-0 tabular-nums">
                                        {project.progress.percent}%
                                    </span>
                                </div>

                                <div className="mt-4 flex flex-wrap items-center gap-4 border-t border-border pt-3 text-xs text-muted-foreground">
                                    <span className="capitalize">
                                        {project.status.replace('_', ' ')}
                                    </span>
                                    <span>{project.tasks_count} tasks</span>
                                    <span className="inline-flex items-center gap-1">
                                        <Users className="h-3.5 w-3.5" />
                                        {project.teams_count} teams
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
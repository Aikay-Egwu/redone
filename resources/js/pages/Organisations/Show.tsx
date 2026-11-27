import { Head, Link } from '@inertiajs/react';
import {
    Building2,
    FolderKanban,
    Mail,
    Pencil,
    Plus,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import InviteMemberModal from '@/components/Invitations/InviteMemberModal';
import DeleteProjectDialog from '@/components/Projects/DeleteProjectDialog';
import ProjectFormModal from '@/components/Projects/ProjectFormModal';
import type { ProjectStatus } from '@/types/projects';
import type { ProgressRollup } from '@/types/reporting';

interface OrganisationMember {
    id: number;
    name: string;
    email: string;
    pivot: {
        role: string;
    };
}

interface OrganisationProject {
    id: number;
    name: string;
    description: string | null;
    status: ProjectStatus;
    start_date: string | null;
    end_date: string | null;
    tasks_count: number;
    teams_count: number;
    can_manage: boolean;
    progress: ProgressRollup;
}

interface PendingInvitation {
    id: number;
    email: string;
    role: string;
    expires_at: string | null;
}

interface OrganisationDetail {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    members: OrganisationMember[];
    projects: OrganisationProject[];
    invitations: PendingInvitation[];
}

/**
 * Organisation overview: projects, members and pending invitations.
 *
 * Matches `OrganisationController::show` (members, projects with counts and
 * per-project management rights, unaccepted invitations).
 */
export default function OrganisationShow({
    organisation,
}: Readonly<{ organisation: OrganisationDetail }>) {
    const [inviteOpen, setInviteOpen] = useState(false);
    const [createOpen, setCreateOpen] = useState(false);
    const [editingProject, setEditingProject] =
        useState<OrganisationProject | null>(null);
    const [deletingProject, setDeletingProject] =
        useState<OrganisationProject | null>(null);

    /**
     * Pending invitations only store an email address, so there is nothing
     * to link to; the row is rendered as plain metadata.
     */
    const renderInvitation = (invitation: PendingInvitation) => (
        <li
            key={invitation.id}
            className="flex items-center justify-between py-2 text-xs"
        >
            <span className="inline-flex items-center gap-1.5 text-foreground">
                <Mail className="h-3.5 w-3.5 text-muted-foreground" />
                {invitation.email}
            </span>
            <span className="flex items-center gap-3 text-muted-foreground">
                <span className="rounded bg-muted px-2 py-0.5 capitalize">
                    {invitation.role}
                </span>
                {invitation.expires_at && (
                    <span>
                        expires{' '}
                        {new Date(invitation.expires_at).toLocaleDateString()}
                    </span>
                )}
            </span>
        </li>
    );

    return (
        <>
            <Head title={organisation.name} />

            <div className="mx-auto w-full max-w-5xl min-w-0 space-y-8 px-4 py-8">
                {/* Header */}
                <div className="flex flex-col justify-between gap-4 border-b border-border pb-6 sm:flex-row sm:items-start">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-medium tracking-wider text-muted-foreground uppercase">
                            <Building2 className="h-3.5 w-3.5" />
                            Organisation
                        </div>
                        <h1 className="mt-1 text-2xl font-semibold text-foreground">
                            {organisation.name}
                        </h1>
                        {organisation.description && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {organisation.description}
                            </p>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setInviteOpen(true)}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-card px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted"
                    >
                        <UserPlus className="h-3.5 w-3.5" />
                        Invite Member
                    </button>
                </div>

                {/* Projects */}
                <section className="space-y-4">
                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h2 className="text-base font-semibold text-foreground">
                                Projects
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Open a project to manage its teams,
                                responsibilities and tasks.
                            </p>
                        </div>

                        <button
                            type="button"
                            onClick={() => setCreateOpen(true)}
                            className="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            New project
                        </button>
                    </div>

                    {organisation.projects.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No projects in this organisation yet.
                        </p>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {organisation.projects.map((project) => (
                                <div
                                    key={project.id}
                                    className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 transition hover:border-border hover:shadow-sm"
                                >
                                    <Link
                                        href={`/projects/${project.id}`}
                                        className="block"
                                    >
                                        <div className="flex items-center gap-2">
                                            <FolderKanban className="h-4 w-4 text-muted-foreground" />
                                            <h3 className="font-semibold text-foreground">
                                                {project.name}
                                            </h3>
                                        </div>
                                        <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">
                                            {project.description ||
                                                'No description provided.'}
                                        </p>
                                    </Link>

                                    <div className="mt-3 flex items-center gap-2 text-xs text-muted-foreground">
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

                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3 text-xs text-muted-foreground">
                                        <div className="flex items-center gap-4">
                                            <span className="capitalize">
                                                {project.status.replace(
                                                    '_',
                                                    ' ',
                                                )}
                                            </span>
                                            <span>
                                                {project.tasks_count} tasks
                                            </span>
                                            <span>
                                                {project.teams_count} teams
                                            </span>
                                        </div>

                                        {project.can_manage && (
                                            <div className="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setEditingProject(
                                                            project,
                                                        )
                                                    }
                                                    aria-label={`Edit ${project.name}`}
                                                    className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground dark:hover:bg-accent"
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setDeletingProject(
                                                            project,
                                                        )
                                                    }
                                                    aria-label={`Delete ${project.name}`}
                                                    className="dark: rounded p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <div className="grid gap-6 md:grid-cols-2">
                    {/* Members */}
                    <section className="space-y-2">
                        <h2 className="flex items-center gap-2 text-base font-semibold text-foreground">
                            <Users className="h-4 w-4 text-muted-foreground" />
                            Members
                        </h2>

                        <ul className="divide-y divide-border rounded-xl border border-border bg-card px-4">
                            {organisation.members.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex items-center justify-between py-2.5 text-xs"
                                >
                                    <div>
                                        <p className="font-medium text-foreground">
                                            {member.name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {member.email}
                                        </p>
                                    </div>
                                    <span className="rounded bg-muted px-2 py-0.5 text-muted-foreground capitalize">
                                        {member.pivot.role}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>

                    {/* Pending invitations */}
                    <section className="space-y-2">
                        <h2 className="flex items-center gap-2 text-base font-semibold text-foreground">
                            <Mail className="h-4 w-4 text-muted-foreground" />
                            Pending Invitations
                        </h2>

                        {organisation.invitations.length === 0 ? (
                            <p className="rounded-xl border border-border bg-card px-4 py-3 text-xs text-muted-foreground">
                                No pending invitations.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border rounded-xl border border-border bg-card px-4">
                                {organisation.invitations.map(renderInvitation)}
                            </ul>
                        )}
                    </section>
                </div>
            </div>

            <InviteMemberModal
                open={inviteOpen}
                invitableType="organisation"
                invitableId={organisation.id}
                targetName={organisation.name}
                onClose={() => setInviteOpen(false)}
            />

            <ProjectFormModal
                open={createOpen}
                organisationId={organisation.id}
                onClose={() => setCreateOpen(false)}
            />

            <ProjectFormModal
                open={editingProject !== null}
                project={editingProject}
                onClose={() => setEditingProject(null)}
            />

            <DeleteProjectDialog
                open={deletingProject !== null}
                project={deletingProject}
                onClose={() => setDeletingProject(null)}
            />
        </>
    );
}

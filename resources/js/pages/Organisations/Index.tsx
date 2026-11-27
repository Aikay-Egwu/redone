import { Head, Link, useForm } from '@inertiajs/react';
import { Building2, FolderKanban, Plus, Users } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface OrganisationCard {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    members_count: number;
    projects_count: number;
}

export default function OrganisationsIndex({
    organisations,
}: {
    organisations: OrganisationCard[];
}) {
    const [showCreate, setShowCreate] = useState(false);
    const { data, setData, post, processing, reset, errors } = useForm({
        name: '',
        description: '',
    });

    const handleCreate = (e: FormEvent) => {
        e.preventDefault();
        post('/organisations', {
            onSuccess: () => {
                reset();
                setShowCreate(false);
            },
        });
    };

    return (
        <>
            <Head title="Organisations" />

            <div className="mx-auto w-full max-w-5xl min-w-0 space-y-6 px-4 py-8">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold text-foreground">
                            Organisations
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Group projects, teams, and shared responsibilities
                            across workspaces.
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={() => setShowCreate((v) => !v)}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-white hover:bg-primary/90"
                    >
                        <Plus className="h-4 w-4" />
                        New Organisation
                    </button>
                </div>

                {showCreate && (
                    <form
                        onSubmit={handleCreate}
                        className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                    >
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <input
                                    type="text"
                                    placeholder="Organisation name"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                />
                                {errors.name && (
                                    <p className="mt-1 text-xs text-destructive">
                                        {errors.name}
                                    </p>
                                )}
                            </div>
                            <input
                                type="text"
                                placeholder="Short description (optional)"
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowCreate(false)}
                                className="rounded-lg px-3 py-1.5 text-xs text-muted-foreground"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={processing}
                                className="rounded-lg bg-primary px-3.5 py-1.5 text-xs font-medium text-white"
                            >
                                Create
                            </button>
                        </div>
                    </form>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {organisations.map((org) => (
                        <Link
                            key={org.id}
                            href={`/organisations/${org.id}`}
                            className="flex flex-col justify-between rounded-xl border border-border bg-card p-5 transition hover:border-border hover:shadow-sm"
                        >
                            <div>
                                <div className="mb-2 flex items-center gap-2 text-foreground">
                                    <Building2 className="h-4 w-4 text-muted-foreground" />
                                    <h2 className="font-semibold">
                                        {org.name}
                                    </h2>
                                </div>
                                <p className="line-clamp-2 text-xs text-muted-foreground">
                                    {org.description ||
                                        'No description provided.'}
                                </p>
                            </div>

                            <div className="mt-4 flex items-center gap-4 border-t border-border pt-3 text-xs text-muted-foreground">
                                <span className="inline-flex items-center gap-1">
                                    <Users className="h-3.5 w-3.5" />
                                    {org.members_count} members
                                </span>
                                <span className="inline-flex items-center gap-1">
                                    <FolderKanban className="h-3.5 w-3.5" />
                                    {org.projects_count} projects
                                </span>
                            </div>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}

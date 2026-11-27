import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import type { FormEvent } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { ProjectManageable, ProjectStatus } from '@/types/projects';

const STATUS_OPTIONS: { value: ProjectStatus; label: string }[] = [
    { value: 'planning', label: 'Planning' },
    { value: 'active', label: 'Active' },
    { value: 'on_hold', label: 'On Hold' },
    { value: 'completed', label: 'Completed' },
    { value: 'archived', label: 'Archived' },
];

interface ProjectFormData {
    name: string;
    description: string;
    status: ProjectStatus;
    start_date: string;
    end_date: string;
    organisation_id: number | null;
}

interface ProjectFormModalProps {
    open: boolean;
    project?: ProjectManageable | null;
    organisationId?: number | null;
    onClose: () => void;
}

const toDateInput = (value: string | null | undefined): string =>
    value ? value.slice(0, 10) : '';

export default function ProjectFormModal({
    open,
    project,
    organisationId = null,
    onClose,
}: Readonly<ProjectFormModalProps>) {
    const { data, setData, post, patch, processing, errors, clearErrors } =
        useForm<ProjectFormData>({
            name: '',
            description: '',
            status: 'active',
            start_date: '',
            end_date: '',
            organisation_id: organisationId,
        });

    useEffect(() => {
        if (!open) return;

        clearErrors();

        if (project) {
            setData({
                name: project.name,
                description: project.description ?? '',
                status: project.status,
                start_date: toDateInput(project.start_date),
                end_date: toDateInput(project.end_date),
                organisation_id: null,
            });
        } else {
            setData({
                name: '',
                description: '',
                status: 'active',
                start_date: '',
                end_date: '',
                organisation_id: organisationId,
            });
        }
    }, [open, project, organisationId]);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (project) {
            patch(`/projects/${project.id}`, options);
        } else {
            post('/projects', options);
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) onClose();
            }}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {project ? 'Edit project' : 'New project'}
                    </DialogTitle>
                    <DialogDescription>
                        {project
                            ? 'Update the project details, dates or status.'
                            : 'Add a project to this organisation, then open it to manage teams and responsibilities.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-3">
                    <div>
                        <label
                            htmlFor="project-name"
                            className="mb-1 block text-xs font-medium text-foreground"
                        >
                            Name
                        </label>
                        <input
                            id="project-name"
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                        />
                        {errors.name && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors.name}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="project-description"
                            className="mb-1 block text-xs font-medium text-foreground"
                        >
                            Description
                        </label>
                        <textarea
                            id="project-description"
                            rows={3}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            placeholder="What is this project delivering?"
                            className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                        />
                        {errors.description && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors.description}
                            </p>
                        )}
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                htmlFor="project-status"
                                className="mb-1 block text-xs font-medium text-foreground"
                            >
                                Status
                            </label>
                            <select
                                id="project-status"
                                value={data.status}
                                onChange={(e) =>
                                    setData(
                                        'status',
                                        e.target.value as ProjectStatus,
                                    )
                                }
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            >
                                {STATUS_OPTIONS.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label
                                htmlFor="project-start-date"
                                className="mb-1 block text-xs font-medium text-foreground"
                            >
                                Starts
                            </label>
                            <input
                                id="project-start-date"
                                type="date"
                                value={data.start_date}
                                onChange={(e) =>
                                    setData('start_date', e.target.value)
                                }
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            />
                            {errors.start_date && (
                                <p className="mt-1 text-xs text-destructive">
                                    {errors.start_date}
                                </p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label
                            htmlFor="project-end-date"
                            className="mb-1 block text-xs font-medium text-foreground"
                        >
                            Ends
                        </label>
                        <input
                            id="project-end-date"
                            type="date"
                            value={data.end_date}
                            onChange={(e) =>
                                setData('end_date', e.target.value)
                            }
                            className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                        />
                        {errors.end_date && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors.end_date}
                            </p>
                        )}
                    </div>

                    <DialogFooter>
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg border border-border px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-primary px-4 py-2 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                        >
                            {project ? 'Save changes' : 'Create project'}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

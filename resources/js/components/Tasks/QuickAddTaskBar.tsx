import { useForm } from '@inertiajs/react';
import { SlidersHorizontal, Plus } from 'lucide-react';
import { FormEvent } from 'react';
import { TaskDraft, TaskPriority } from '@/types/tasks';

interface QuickAddTaskBarProps {
    defaultProjectId?: number | null;
    defaultTeamId?: number | null;
    onOpenMoreSettings: (draft: TaskDraft) => void;
}

const PRIORITIES: { value: TaskPriority; label: string }[] = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
    { value: 'urgent', label: 'Urgent' },
];

export default function QuickAddTaskBar({
    defaultProjectId = null,
    defaultTeamId = null,
    onOpenMoreSettings,
}: QuickAddTaskBarProps) {
    const { data, setData, post, processing, reset, errors } = useForm<{
        title: string;
        priority: TaskPriority;
        project_id: number | null;
        team_id: number | null;
    }>({
        title: '',
        priority: 'medium',
        project_id: defaultProjectId,
        team_id: defaultTeamId,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!data.title.trim() || processing) return;

        post('/tasks', {
            preserveScroll: true,
            onSuccess: () => reset('title'),
        });
    };

    return (
        <div className="rounded-xl border border-border bg-card p-3 shadow-xs">
            <form
                onSubmit={handleSubmit}
                className="flex flex-col gap-2 sm:flex-row sm:items-center"
            >
                <input
                    type="text"
                    value={data.title}
                    onChange={(e) => setData('title', e.target.value)}
                    placeholder="Add a quick task... (title + priority, press Enter)"
                    aria-label="Task title"
                    className="flex-1 rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/15 focus:outline-none"
                />

                <div className="flex items-center gap-2">
                    <select
                        value={data.priority}
                        onChange={(e) =>
                            setData('priority', e.target.value as TaskPriority)
                        }
                        aria-label="Task priority"
                        className="rounded-lg border border-input bg-card px-2.5 py-2 text-xs font-medium text-foreground focus:border-primary focus:outline-none"
                    >
                        {PRIORITIES.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </select>

                    <button
                        type="button"
                        onClick={() =>
                            onOpenMoreSettings({
                                title: data.title,
                                priority: data.priority,
                                project_id: data.project_id,
                                team_id: data.team_id,
                            })
                        }
                        title="More task settings (notes, project, dates, reminder, steps)"
                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground"
                    >
                        <SlidersHorizontal className="h-3.5 w-3.5" />
                        <span>More</span>
                    </button>

                    <button
                        type="submit"
                        disabled={processing || !data.title.trim()}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground transition hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        <span>Add</span>
                    </button>
                </div>
            </form>

            {errors.title && (
                <p className="mt-1.5 text-xs text-destructive">
                    {errors.title}
                </p>
            )}
        </div>
    );
}

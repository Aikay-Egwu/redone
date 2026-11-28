import { useForm } from '@inertiajs/react';
import { Plus, SlidersHorizontal } from 'lucide-react';
import { FormEvent, useState } from 'react';
import TaskScheduleControls from '@/components/Tasks/TaskScheduleControls';
import { toUtcIso } from '@/lib/tasks';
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
    // Remounting the schedule controls after a successful add clears their
    // internal custom-date state without lifting it into the form.
    const [scheduleKey, setScheduleKey] = useState(0);

    const { data, setData, post, processing, reset, errors, transform } =
        useForm<{
            title: string;
            priority: TaskPriority;
            project_id: number | null;
            team_id: number | null;
            expected_date: string;
            recurrence_rule: string;
        }>({
            title: '',
            priority: 'medium',
            project_id: defaultProjectId,
            team_id: defaultTeamId,
            expected_date: '',
            recurrence_rule: '',
        });

    transform((current) => ({
        ...current,
        expected_date: toUtcIso(current.expected_date),
        recurrence_rule: current.recurrence_rule.trim() || null,
    }));

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!data.title.trim() || processing) return;

        post('/tasks', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setScheduleKey((key) => key + 1);
            },
        });
    };

    return (
        <div className="relative overflow-hidden rounded-xl border border-primary/25 bg-gradient-to-br from-primary/5 via-card to-card p-3 shadow-sm ring-1 ring-primary/10">
            <div className="mb-2.5 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 px-0.5">
                <h2 className="inline-flex items-center gap-2 text-sm font-semibold text-foreground">
                    <span className="flex h-6 w-6 items-center justify-center rounded-md bg-primary/15 text-primary">
                        <Plus className="h-3.5 w-3.5" />
                    </span>
                    Add a task
                </h2>
                <span className="text-[11px] text-muted-foreground">
                    Enter saves · More adds dates, repeat and steps
                </span>
            </div>

            <form onSubmit={handleSubmit} className="space-y-2.5">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div className="relative flex-1">
                        <Plus className="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-primary" />
                        <input
                            type="text"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Add a quick task... (title + priority, press Enter)"
                            aria-label="Task title"
                            className="w-full rounded-lg border border-input bg-background py-2 pr-3 pl-9 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/15 focus:outline-none"
                        />
                    </div>

                    <div className="flex items-center gap-2">
                        <select
                            value={data.priority}
                            onChange={(e) =>
                                setData(
                                    'priority',
                                    e.target.value as TaskPriority,
                                )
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
                                    expected_date:
                                        data.expected_date || undefined,
                                    recurrence_rule:
                                        data.recurrence_rule || undefined,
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
                </div>

                <div className="border-t border-border pt-2.5">
                    <TaskScheduleControls
                        key={scheduleKey}
                        expectedDate={data.expected_date}
                        recurrenceRule={data.recurrence_rule}
                        onChange={(patch) =>
                            setData((current) => ({ ...current, ...patch }))
                        }
                        onCustomRule={(seed) =>
                            onOpenMoreSettings({
                                title: data.title,
                                priority: data.priority,
                                project_id: data.project_id,
                                team_id: data.team_id,
                                expected_date: data.expected_date || undefined,
                                recurrence_rule: seed,
                            })
                        }
                    />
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
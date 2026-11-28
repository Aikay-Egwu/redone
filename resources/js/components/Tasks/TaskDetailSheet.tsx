import { router, useForm, usePage } from '@inertiajs/react';
import {
    Activity,
    CheckCircle2,
    Link2,
    MessageSquare,
    Paperclip,
    Trash2,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import { useCallback, useEffect, useState } from 'react';
import TaskActivityPanel from '@/components/Tasks/TaskActivityPanel';
import TaskCommentsPanel from '@/components/Tasks/TaskCommentsPanel';
import TaskFilesPanel from '@/components/Tasks/TaskFilesPanel';
import TaskLinksPanel from '@/components/Tasks/TaskLinksPanel';
import { toDateTimeLocal, toUtcIso } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type {
    ProjectSummary,
    TaskDetailData,
    TaskDraft,
    TaskItem,
    TaskPriority,
    TaskStatus,
} from '@/types/tasks';

interface TaskDetailSheetProps {
    open: boolean;
    task: TaskItem | null;
    draft?: TaskDraft | null;
    projects: ProjectSummary[];
    onClose: () => void;
}

/**
 * A checklist row while the sheet is open; `id` is absent until the step has
 * been saved once.
 */
interface TaskStepDraft {
    id?: number;
    title: string;
    is_completed: boolean;
    sort_order: number;
}

type SheetTab = 'details' | 'comments' | 'activity' | 'files' | 'links';

const TABS: { id: SheetTab; label: string; icon: LucideIcon }[] = [
    { id: 'details', label: 'Details', icon: CheckCircle2 },
    { id: 'comments', label: 'Comments', icon: MessageSquare },
    { id: 'activity', label: 'Activity', icon: Activity },
    { id: 'files', label: 'Files', icon: Paperclip },
    { id: 'links', label: 'Links', icon: Link2 },
];

const REPEAT_PRESETS: { value: string; label: string }[] = [
    { value: 'FREQ=DAILY', label: 'Daily' },
    { value: 'FREQ=WEEKLY', label: 'Weekly' },
    { value: 'FREQ=MONTHLY', label: 'Monthly' },
];

const CUSTOM_REPEAT = '__custom__';

const isPresetRule = (rule: string): boolean =>
    REPEAT_PRESETS.some(
        (preset) => preset.value.toLowerCase() === rule.trim().toLowerCase(),
    );

export default function TaskDetailSheet({
    open,
    task,
    draft,
    projects,
    onClose,
}: TaskDetailSheetProps) {
    const isEditing = Boolean(task);
    const currentUserId = usePage().props.auth.user.id;
    const [customRepeat, setCustomRepeat] = useState(false);
    const [stepTitle, setStepTitle] = useState('');
    const [tab, setTab] = useState<SheetTab>('details');
    const [detail, setDetail] = useState<TaskDetailData | null>(null);
    const [detailLoading, setDetailLoading] = useState(false);

    const taskId = task?.id ?? null;

    const loadDetail = useCallback(async () => {
        if (taskId === null) {
            setDetail(null);

            return;
        }

        setDetailLoading(true);

        try {
            const response = await fetch(`/tasks/${taskId}/detail`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.ok) {
                setDetail((await response.json()) as TaskDetailData);
            }
        } catch {
            // Keep the last good payload; the panels stay usable.
        } finally {
            setDetailLoading(false);
        }
    }, [taskId]);

    const { data, setData, post, patch, processing, reset, errors, transform } =
        useForm<{
            title: string;
            notes: string;
            priority: TaskPriority;
            status: TaskStatus;
            project_id: number | '';
            team_id: number | '';
            expected_date: string;
            reminder_at: string;
            recurrence_rule: string;
            steps: TaskStepDraft[];
        }>({
            title: '',
            notes: '',
            priority: 'medium',
            status: 'todo',
            project_id: '',
            team_id: '',
            expected_date: '',
            reminder_at: '',
            recurrence_rule: '',
            steps: [],
        });

    // Translate the browser-friendly form values (empty strings, string ids)
    // into the nullable payload the request rules expect.
    transform((current) => ({
        ...current,
        project_id:
            current.project_id === '' ? null : Number(current.project_id),
        team_id: current.team_id === '' ? null : Number(current.team_id),
        expected_date: toUtcIso(current.expected_date),
        reminder_at: toUtcIso(current.reminder_at),
        recurrence_rule: current.recurrence_rule.trim() || null,
        // The staged order is the truth; send contiguous sort orders.
        steps: current.steps.map((step, index) => ({
            ...step,
            sort_order: index,
        })),
    }));

    useEffect(() => {
        if (!open) return;

        setStepTitle('');
        setTab('details');

        if (task) {
            const rule = task.recurrence_rule ?? '';
            setCustomRepeat(rule !== '' && !isPresetRule(rule));
            setData({
                title: task.title,
                notes: task.notes ?? '',
                priority: task.priority,
                status: task.status,
                project_id: task.project_id ?? '',
                team_id: task.team_id ?? '',
                expected_date: toDateTimeLocal(task.expected_date),
                reminder_at: toDateTimeLocal(task.reminder_at),
                recurrence_rule: rule,
                steps: task.steps.map((step) => ({
                    id: step.id,
                    title: step.title,
                    is_completed: step.is_completed,
                    sort_order: step.sort_order,
                })),
            });
        } else {
            reset();

            const rule = draft?.recurrence_rule ?? '';
            setCustomRepeat(rule !== '' && !isPresetRule(rule));
            setData({
                title: draft?.title ?? '',
                notes: '',
                priority: draft?.priority ?? 'medium',
                status: draft?.status ?? 'todo',
                project_id: draft?.project_id ?? '',
                team_id: draft?.team_id ?? '',
                expected_date: draft?.expected_date ?? '',
                reminder_at: '',
                recurrence_rule: rule,
                steps: [],
            });
        }
    }, [open, task, draft]);

    useEffect(() => {
        if (!open || taskId === null) {
            setDetail(null);

            return;
        }

        setDetail(null);
        void loadDetail();
    }, [open, taskId, loadDetail]);

    if (!open) return null;

    const selectedProject =
        projects.find((p) => p.id === Number(data.project_id)) ?? null;
    const availableTeams = selectedProject?.teams ?? [];
    const completedSteps = data.steps.filter(
        (step) => step.is_completed,
    ).length;

    // Match presets case-insensitively so a server-stored rule such as
    // "freq=weekly" still renders as "Weekly" instead of an empty select.
    const presetRule = REPEAT_PRESETS.find(
        (preset) =>
            preset.value.toLowerCase() ===
            data.recurrence_rule.trim().toLowerCase(),
    )?.value;
    const repeatValue = customRepeat
        ? CUSTOM_REPEAT
        : (presetRule ??
          (data.recurrence_rule.trim() === '' ? '' : CUSTOM_REPEAT));

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        if (isEditing && task) {
            patch(`/tasks/${task.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    void loadDetail();
                    router.reload();
                    onClose();
                },
            });
        } else {
            post('/tasks', {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
        }
    };

    const handleDelete = () => {
        if (!task) return;
        router.delete(`/tasks/${task.id}`, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    const handleToggleStep = (index: number) => {
        setData(
            'steps',
            data.steps.map((step, position) =>
                position === index
                    ? { ...step, is_completed: !step.is_completed }
                    : step,
            ),
        );
    };

    const handleRemoveStep = (index: number) => {
        setData(
            'steps',
            data.steps.filter((_, position) => position !== index),
        );
    };

    const handleAddStep = () => {
        const title = stepTitle.trim();

        if (title === '') return;

        setData('steps', [
            ...data.steps,
            { title, is_completed: false, sort_order: data.steps.length },
        ]);
        setStepTitle('');
    };

    const tabCount = (id: SheetTab): number | null => {
        if (detail === null) {
            return null;
        }

        switch (id) {
            case 'comments':
                return detail.comments.length;
            case 'files':
                return detail.attachments.length;
            case 'links':
                return detail.subtasks.length + detail.blockers.length;
            default:
                return null;
        }
    };

    const renderPanel = () => {
        if (task === null) {
            return null;
        }

        if (detail === null) {
            return (
                <p className="py-10 text-center text-sm text-muted-foreground">
                    {detailLoading ? 'Loading…' : 'Could not load the task.'}
                </p>
            );
        }

        switch (tab) {
            case 'comments':
                return (
                    <TaskCommentsPanel
                        taskId={task.id}
                        comments={detail.comments}
                        members={detail.members}
                        currentUserId={currentUserId}
                        onRefresh={() => void loadDetail()}
                    />
                );
            case 'activity':
                return <TaskActivityPanel activities={detail.activities} />;
            case 'files':
                return (
                    <TaskFilesPanel
                        taskId={task.id}
                        attachments={detail.attachments}
                        currentUserId={currentUserId}
                        onRefresh={() => void loadDetail()}
                    />
                );
            case 'links':
                return (
                    <TaskLinksPanel
                        task={task}
                        detail={detail}
                        onRefresh={() => void loadDetail()}
                    />
                );
            default:
                return null;
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex justify-end bg-black/40 backdrop-blur-[1px]">
            <div className="flex h-full w-full max-w-lg flex-col bg-card shadow-2xl">
                <div className="flex items-center justify-between border-b border-border px-5 py-4">
                    <div className="flex min-w-0 items-center gap-2">
                        <h2 className="truncate text-base font-semibold text-foreground">
                            {isEditing
                                ? 'Edit Task'
                                : 'New Task — More Settings'}
                        </h2>
                        {task?.is_blocked && (
                            <span className="shrink-0 rounded-full bg-priority-high px-2 py-0.5 text-[11px] font-medium text-priority-high-foreground">
                                Blocked
                            </span>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted dark:hover:bg-accent"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                {isEditing && (
                    <div
                        role="tablist"
                        aria-label="Task sections"
                        className="flex gap-1 overflow-x-auto border-b border-border px-3 py-2"
                    >
                        {TABS.map((entry) => {
                            const Icon = entry.icon;
                            const count = tabCount(entry.id);
                            const active = tab === entry.id;

                            return (
                                <button
                                    key={entry.id}
                                    type="button"
                                    role="tab"
                                    aria-selected={active}
                                    onClick={() => setTab(entry.id)}
                                    className={cn(
                                        'inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium transition',
                                        active
                                            ? 'bg-accent text-accent-foreground'
                                            : 'text-muted-foreground hover:bg-muted',
                                    )}
                                >
                                    <Icon className="h-3.5 w-3.5" />
                                    {entry.label}
                                    {count !== null && count > 0 && (
                                        <span
                                            className={cn(
                                                'rounded-full px-1.5 text-[11px] tabular-nums',
                                                active
                                                    ? 'bg-background/70'
                                                    : 'bg-muted text-muted-foreground dark:bg-muted-foreground/25',
                                            )}
                                        >
                                            {count}
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>
                )}

                {tab === 'details' ? (
                    <form
                        onSubmit={handleSubmit}
                        className="flex-1 space-y-4 overflow-y-auto px-5 py-4"
                    >
                        <div>
                            <label className="mb-1 block text-xs font-medium text-foreground">
                                Title
                            </label>
                            <input
                                type="text"
                                value={data.title}
                                onChange={(e) =>
                                    setData('title', e.target.value)
                                }
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            />
                            {errors.title && (
                                <p className="mt-1 text-xs text-destructive">
                                    {errors.title}
                                </p>
                            )}
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Priority
                                </label>
                                <select
                                    value={data.priority}
                                    onChange={(e) =>
                                        setData(
                                            'priority',
                                            e.target.value as TaskPriority,
                                        )
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                >
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Status
                                </label>
                                <select
                                    value={data.status}
                                    onChange={(e) =>
                                        setData(
                                            'status',
                                            e.target.value as TaskStatus,
                                        )
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                >
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">
                                        In Progress
                                    </option>
                                    <option value="review">In Review</option>
                                    <option value="done">Done</option>
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Project (Optional)
                                </label>
                                <select
                                    value={data.project_id}
                                    onChange={(e) => {
                                        const val =
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value);
                                        setData('project_id', val);
                                        setData('team_id', '');
                                    }}
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                >
                                    <option value="">
                                        Personal (No Project)
                                    </option>
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                            {p.organisation
                                                ? ` (${p.organisation.name})`
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Team (Optional)
                                </label>
                                <select
                                    value={data.team_id}
                                    disabled={availableTeams.length === 0}
                                    onChange={(e) =>
                                        setData(
                                            'team_id',
                                            e.target.value === ''
                                                ? ''
                                                : Number(e.target.value),
                                        )
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm disabled:opacity-50 dark:bg-foreground"
                                >
                                    <option value="">No Team</option>
                                    {availableTeams.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Expected Date
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.expected_date}
                                    onChange={(e) =>
                                        setData('expected_date', e.target.value)
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                />
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-medium text-foreground">
                                    Reminder
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.reminder_at}
                                    onChange={(e) =>
                                        setData('reminder_at', e.target.value)
                                    }
                                    className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                                />
                            </div>
                        </div>

                        <div>
                            <label
                                htmlFor="task-recurrence"
                                className="mb-1 block text-xs font-medium text-foreground"
                            >
                                Repeat
                            </label>
                            <select
                                id="task-recurrence"
                                value={repeatValue}
                                onChange={(e) => {
                                    if (e.target.value === CUSTOM_REPEAT) {
                                        setCustomRepeat(true);
                                        setData(
                                            'recurrence_rule',
                                            data.recurrence_rule ||
                                                'FREQ=WEEKLY',
                                        );

                                        return;
                                    }

                                    setCustomRepeat(false);
                                    setData('recurrence_rule', e.target.value);
                                }}
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            >
                                <option value="">Does not repeat</option>
                                {REPEAT_PRESETS.map((preset) => (
                                    <option
                                        key={preset.value}
                                        value={preset.value}
                                    >
                                        {preset.label}
                                    </option>
                                ))}
                                <option value={CUSTOM_REPEAT}>Custom…</option>
                            </select>

                            {customRepeat && (
                                <div className="mt-2">
                                    <input
                                        type="text"
                                        value={data.recurrence_rule}
                                        onChange={(e) =>
                                            setData(
                                                'recurrence_rule',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,WE"
                                        aria-label="Custom recurrence rule"
                                        aria-invalid={Boolean(
                                            errors.recurrence_rule,
                                        )}
                                        className="w-full rounded-lg border border-border bg-card px-3 py-2 font-mono text-xs dark:bg-foreground"
                                    />
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        FREQ=DAILY, WEEKLY or MONTHLY, with
                                        optional INTERVAL, BYDAY (weekly only)
                                        and UNTIL.
                                    </p>
                                </div>
                            )}

                            {errors.recurrence_rule && (
                                <p className="mt-1 text-xs text-destructive">
                                    {errors.recurrence_rule}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="mb-1 block text-xs font-medium text-foreground">
                                Description / Notes
                            </label>
                            <textarea
                                rows={4}
                                value={data.notes}
                                onChange={(e) =>
                                    setData('notes', e.target.value)
                                }
                                placeholder="Add context, links, or notes..."
                                className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                            />
                        </div>

                        <div className="rounded-lg border border-border p-3">
                            <p className="mb-2 text-xs font-medium text-foreground">
                                Steps ({completedSteps}/{data.steps.length})
                            </p>

                            {data.steps.length > 0 && (
                                <ul className="mb-2 space-y-1.5">
                                    {data.steps.map((step, index) => (
                                        <li
                                            key={step.id ?? `new-${index}`}
                                            className="flex items-center gap-2"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={step.is_completed}
                                                onChange={() =>
                                                    handleToggleStep(index)
                                                }
                                                aria-label={`Mark ${step.title} complete`}
                                                className="h-4 w-4 shrink-0 rounded border-border accent-success"
                                            />
                                            <span
                                                className={cn(
                                                    'flex-1 text-sm',
                                                    step.is_completed
                                                        ? 'text-muted-foreground line-through'
                                                        : 'text-foreground',
                                                )}
                                            >
                                                {step.title}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleRemoveStep(index)
                                                }
                                                aria-label={`Remove ${step.title}`}
                                                className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-destructive dark:hover:bg-accent"
                                            >
                                                <X className="h-3.5 w-3.5" />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}

                            <div className="flex items-center gap-2">
                                <input
                                    type="text"
                                    value={stepTitle}
                                    onChange={(e) =>
                                        setStepTitle(e.target.value)
                                    }
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            // Add the step instead of submitting.
                                            e.preventDefault();
                                            handleAddStep();
                                        }
                                    }}
                                    placeholder="Add a step..."
                                    aria-label="New step title"
                                    className="flex-1 rounded-lg border border-border bg-card px-3 py-1.5 text-sm dark:bg-foreground"
                                />
                                <button
                                    type="button"
                                    onClick={handleAddStep}
                                    className="rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent"
                                >
                                    Add
                                </button>
                            </div>

                            {errors.steps && (
                                <p className="mt-1 text-xs text-destructive">
                                    {errors.steps}
                                </p>
                            )}
                        </div>

                        <div className="flex items-center justify-between border-t border-border pt-4">
                            {isEditing ? (
                                <button
                                    type="button"
                                    onClick={handleDelete}
                                    className="dark: inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium text-destructive hover:bg-destructive/10"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Delete
                                </button>
                            ) : (
                                <div />
                            )}

                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={onClose}
                                    className="rounded-lg border border-border px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="rounded-lg bg-primary px-4 py-2 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                                >
                                    {isEditing ? 'Save Changes' : 'Create Task'}
                                </button>
                            </div>
                        </div>
                    </form>
                ) : (
                    <div className="flex-1 overflow-y-auto px-5 py-4">
                        {renderPanel()}
                    </div>
                )}
            </div>
        </div>
    );
}

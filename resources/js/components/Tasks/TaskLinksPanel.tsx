import { router } from '@inertiajs/react';
import { Ban, CheckCircle2, Link2, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { TASK_STATUS_STYLES, formatStatus } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { TaskDetailData, TaskItem, TaskReference } from '@/types/tasks';

interface TaskLinksPanelProps {
    task: TaskItem;
    detail: TaskDetailData;
    onRefresh: () => void;
}

/**
 * Links tab: subtasks plus the "blocked by" graph.
 *
 * Subtasks and blockers are saved immediately (unlike the details form) so
 * the team can reshape the plan without leaving the sheet.
 */
export default function TaskLinksPanel({
    task,
    detail,
    onRefresh,
}: TaskLinksPanelProps) {
    const [subtaskTitle, setSubtaskTitle] = useState('');
    const [blockerId, setBlockerId] = useState('');

    const refresh = () => {
        onRefresh();
        router.reload();
    };

    const addSubtask = () => {
        const title = subtaskTitle.trim();

        if (title === '') {
            return;
        }

        router.post(
            '/tasks',
            {
                title,
                parent_id: task.id,
                project_id: task.project_id,
                team_id: task.team_id,
                priority: 'medium',
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSubtaskTitle('');
                    refresh();
                    toast.success('Subtask created');
                },
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ??
                            'Could not create the subtask.',
                    ),
            },
        );
    };

    const addBlocker = () => {
        if (blockerId === '') {
            return;
        }

        router.post(
            `/tasks/${task.id}/dependencies`,
            { depends_on_task_id: Number(blockerId) },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBlockerId('');
                    refresh();
                },
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ?? 'Could not link the task.',
                    ),
            },
        );
    };

    const removeBlocker = (blocker: TaskReference) => {
        router.delete(`/tasks/${task.id}/dependencies/${blocker.id}`, {
            preserveScroll: true,
            onSuccess: () => refresh(),
            onError: () => toast.error('Could not remove the blocker.'),
        });
    };

    const blockerIds = new Set(detail.blockers.map((blocker) => blocker.id));
    const candidates = detail.linkable_tasks.filter(
        (candidate) => !blockerIds.has(candidate.id),
    );

    return (
        <div className="space-y-6">
            <section>
                <h3 className="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                    <CheckCircle2 className="h-3.5 w-3.5" />
                    Subtasks ({detail.subtasks.length})
                </h3>

                {detail.subtasks.length > 0 && (
                    <ul className="mb-2 space-y-1.5">
                        {detail.subtasks.map((subtask) => (
                            <li
                                key={subtask.id}
                                className="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <span className="min-w-0 flex-1 truncate text-foreground">
                                    {subtask.title}
                                </span>
                                <span
                                    className={cn(
                                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium capitalize',
                                        TASK_STATUS_STYLES[subtask.status],
                                    )}
                                >
                                    {formatStatus(subtask.status)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}

                <div className="flex items-center gap-2">
                    <input
                        type="text"
                        value={subtaskTitle}
                        onChange={(event) =>
                            setSubtaskTitle(event.target.value)
                        }
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                addSubtask();
                            }
                        }}
                        placeholder="Add a subtask..."
                        aria-label="New subtask title"
                        className="flex-1 rounded-lg border border-border bg-card px-3 py-1.5 text-sm dark:bg-foreground"
                    />
                    <button
                        type="button"
                        onClick={addSubtask}
                        className="inline-flex items-center gap-1 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        Add
                    </button>
                </div>
            </section>

            <section>
                <h3 className="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                    <Ban className="h-3.5 w-3.5" />
                    Blocked by ({detail.blockers.length})
                </h3>

                {detail.blockers.length > 0 ? (
                    <ul className="mb-2 space-y-1.5">
                        {detail.blockers.map((blocker) => (
                            <li
                                key={blocker.id}
                                className="flex items-center gap-2 rounded-lg border border-priority-high-solid/40 bg-priority-high px-3 py-2 text-sm"
                            >
                                <span className="min-w-0 flex-1 truncate text-foreground">
                                    {blocker.title}
                                </span>
                                <span
                                    className={cn(
                                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium capitalize',
                                        TASK_STATUS_STYLES[blocker.status],
                                    )}
                                >
                                    {formatStatus(blocker.status)}
                                </span>
                                <button
                                    type="button"
                                    onClick={() => removeBlocker(blocker)}
                                    aria-label={`Remove blocker ${blocker.title}`}
                                    className="shrink-0 rounded p-1 text-muted-foreground hover:bg-card hover:text-destructive dark:hover:bg-accent"
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="mb-2 text-sm text-muted-foreground">
                        Nothing blocks this task yet.
                    </p>
                )}

                <div className="flex items-center gap-2">
                    <select
                        value={blockerId}
                        onChange={(event) => setBlockerId(event.target.value)}
                        aria-label="Task that blocks this one"
                        className="min-w-0 flex-1 rounded-lg border border-border bg-card px-3 py-1.5 text-sm dark:bg-foreground"
                    >
                        <option value="">Choose a task...</option>
                        {candidates.map((candidate) => (
                            <option key={candidate.id} value={candidate.id}>
                                {candidate.title}
                            </option>
                        ))}
                    </select>
                    <button
                        type="button"
                        onClick={addBlocker}
                        disabled={blockerId === ''}
                        className="inline-flex items-center gap-1 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-foreground hover:bg-muted disabled:opacity-50 dark:hover:bg-accent"
                    >
                        <Link2 className="h-3.5 w-3.5" />
                        Link
                    </button>
                </div>
            </section>

            {detail.blocking.length > 0 && (
                <section>
                    <h3 className="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                        <Link2 className="h-3.5 w-3.5" />
                        Blocks ({detail.blocking.length})
                    </h3>
                    <ul className="space-y-1.5">
                        {detail.blocking.map((blocked) => (
                            <li
                                key={blocked.id}
                                className="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <span className="min-w-0 flex-1 truncate text-foreground">
                                    {blocked.title}
                                </span>
                                <span
                                    className={cn(
                                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium capitalize',
                                        TASK_STATUS_STYLES[blocked.status],
                                    )}
                                >
                                    {formatStatus(blocked.status)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

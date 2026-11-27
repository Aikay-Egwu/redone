import {
    Ban,
    Bell,
    Calendar,
    CheckCircle2,
    Circle,
    FolderKanban,
    MessageSquare,
    Paperclip,
    Repeat,
} from 'lucide-react';
import {
    PRIORITY_STYLES,
    completedStepCount,
    dueDateClass,
    formatDueDate,
    isOverdue,
} from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { TaskItem } from '@/types/tasks';

interface TaskListRowProps {
    task: TaskItem;
    onToggle: (task: TaskItem) => void;
    onOpen: (task: TaskItem) => void;
    showReminder?: boolean;
    showCompletedAt?: boolean;
}

/**
 * One compact task line, shared by the list view and My Day.
 */
export default function TaskListRow({
    task,
    onToggle,
    onOpen,
    showReminder = false,
    showCompletedAt = false,
}: Readonly<TaskListRowProps>) {
    const isDone = task.status === 'done';
    const recurrence = task.recurrence_label;
    const dueDate = formatDueDate(task.expected_date);
    const completedAt = formatDueDate(task.completed_at);
    const completedSteps = completedStepCount(task);

    return (
        <div className="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-muted/40">
            <div className="flex min-w-0 flex-1 items-center gap-3">
                <button
                    type="button"
                    onClick={() => onToggle(task)}
                    aria-label={
                        isDone ? 'Mark task incomplete' : 'Mark task complete'
                    }
                    className="shrink-0 text-muted-foreground transition-colors hover:text-success"
                >
                    {isDone ? (
                        <CheckCircle2 className="h-5 w-5 text-success" />
                    ) : (
                        <Circle className="h-5 w-5" />
                    )}
                </button>

                <button
                    type="button"
                    onClick={() => onOpen(task)}
                    className="min-w-0 flex-1 text-left"
                >
                    <p
                        className={cn(
                            'truncate text-sm font-medium',
                            isDone
                                ? 'text-muted-foreground line-through'
                                : 'text-foreground',
                        )}
                    >
                        {task.title}
                    </p>

                    <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        <span
                            className={cn(
                                'rounded-full px-2 py-0.5 font-medium capitalize',
                                PRIORITY_STYLES[task.priority],
                            )}
                        >
                            {task.priority}
                        </span>

                        {task.project && (
                            <span className="inline-flex items-center gap-1">
                                <FolderKanban className="h-3.5 w-3.5" />
                                {task.project.name}
                                {task.team ? ` / ${task.team.name}` : ''}
                            </span>
                        )}

                        {dueDate && (
                            <span
                                className={cn(
                                    'inline-flex items-center gap-1',
                                    dueDateClass(task),
                                )}
                            >
                                <Calendar className="h-3.5 w-3.5" />
                                {dueDate}
                                {isOverdue(task) && ' · overdue'}
                            </span>
                        )}

                        {showReminder && task.reminder_at && (
                            <span className="inline-flex items-center gap-1">
                                <Bell className="h-3.5 w-3.5" />
                                {new Date(task.reminder_at).toLocaleString(
                                    undefined,
                                    {
                                        month: 'short',
                                        day: 'numeric',
                                        hour: '2-digit',
                                        minute: '2-digit',
                                    },
                                )}
                            </span>
                        )}

                        {showCompletedAt && completedAt && (
                            <span className="inline-flex items-center gap-1">
                                <CheckCircle2 className="h-3.5 w-3.5" />
                                Completed {completedAt}
                            </span>
                        )}

                        {recurrence && (
                            <span className="inline-flex items-center gap-1">
                                <Repeat className="h-3.5 w-3.5" />
                                {recurrence}
                            </span>
                        )}

                        {task.is_blocked && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-priority-high px-2 py-0.5 font-medium text-priority-high-foreground">
                                <Ban className="h-3 w-3" />
                                Blocked
                            </span>
                        )}

                        {(task.comments_count ?? 0) > 0 && (
                            <span
                                className="inline-flex items-center gap-1 tabular-nums"
                                aria-label={`${task.comments_count} comments`}
                            >
                                <MessageSquare className="h-3.5 w-3.5" />
                                {task.comments_count}
                            </span>
                        )}

                        {(task.attachments_count ?? 0) > 0 && (
                            <span
                                className="inline-flex items-center gap-1 tabular-nums"
                                aria-label={`${task.attachments_count} attachments`}
                            >
                                <Paperclip className="h-3.5 w-3.5" />
                                {task.attachments_count}
                            </span>
                        )}

                        {task.steps.length > 0 && (
                            <span className="tabular-nums">
                                Steps: {completedSteps}/{task.steps.length}
                            </span>
                        )}
                    </div>
                </button>
            </div>
        </div>
    );
}

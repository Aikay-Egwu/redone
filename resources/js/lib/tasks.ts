import { router } from '@inertiajs/react';
import type { TaskItem, TaskPriority, TaskStatus } from '@/types/tasks';

/**
 * Priority chips. Low recedes, medium is calm, high warms, urgent blocks —
 * the ramp comes from the theme so both modes stay in step.
 */
export const PRIORITY_STYLES: Record<TaskPriority, string> = {
    low: 'bg-priority-low text-priority-low-foreground',
    medium: 'bg-priority-medium text-priority-medium-foreground',
    high: 'bg-priority-high text-priority-high-foreground',
    urgent: 'bg-priority-urgent text-priority-urgent-foreground',
};

export const PRIORITY_DOTS: Record<TaskPriority, string> = {
    low: 'bg-priority-low-solid',
    medium: 'bg-priority-medium-solid',
    high: 'bg-priority-high-solid',
    urgent: 'bg-priority-urgent-solid',
};

export const STATUS_ACCENTS: Record<
    TaskStatus,
    { label: string; dot: string; bar: string; column: string }
> = {
    todo: {
        label: 'To Do',
        dot: 'bg-status-todo',
        bar: 'bg-status-todo',
        column: 'border-border',
    },
    in_progress: {
        label: 'In Progress',
        dot: 'bg-status-progress',
        bar: 'bg-status-progress',
        column: 'border-status-progress/30',
    },
    review: {
        label: 'In Review',
        dot: 'bg-status-review',
        bar: 'bg-status-review',
        column: 'border-status-review/40',
    },
    done: {
        label: 'Done',
        dot: 'bg-status-done',
        bar: 'bg-status-done',
        column: 'border-status-done/40',
    },
};

/**
 * Flip a task between done and todo, shared by the list and My Day views.
 */
export function toggleTaskCompletion(
    task: Pick<TaskItem, 'id' | 'status'>,
): void {
    router.patch(
        `/tasks/${task.id}`,
        { status: task.status === 'done' ? 'todo' : 'done' },
        { preserveScroll: true },
    );
}

/**
 * Convert a `datetime-local` wall-clock value into the UTC ISO string the
 * server stores, so the visitor's timezone offset is preserved.
 */
export function toUtcIso(value: string): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date.toISOString();
}

/**
 * Format `expected_date` for a task row, keeping the wording short.
 */
export function formatDueDate(iso: string | null | undefined): string | null {
    if (!iso) {
        return null;
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return date.toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year:
            date.getFullYear() === new Date().getFullYear()
                ? undefined
                : 'numeric',
    });
}

export function isOverdue(
    task: Pick<TaskItem, 'expected_date' | 'status'>,
): boolean {
    if (!task.expected_date || task.status === 'done') {
        return false;
    }

    const due = new Date(task.expected_date);

    if (Number.isNaN(due.getTime())) {
        return false;
    }

    // Day granularity, mirroring the backend's `whereDate(... , '<', today)`.
    const startOfToday = new Date();
    startOfToday.setHours(0, 0, 0, 0);

    return due.getTime() < startOfToday.getTime();
}

/**
 * Colour class for a due date: red when overdue, muted when done.
 */
export function dueDateClass(
    task: Pick<TaskItem, 'expected_date' | 'status'>,
): string {
    if (task.status === 'done') {
        return 'text-muted-foreground';
    }

    return isOverdue(task) ? 'text-destructive' : 'text-muted-foreground';
}

export function completedStepCount(task: TaskItem): number {
    return task.steps.filter((step) => step.is_completed).length;
}

/**
 * `YYYY-MM-DD` in the visitor's local timezone, used to group calendar cells.
 */
export function toDateKey(date: Date): string {
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * Group tasks by the local calendar day of their expected date.
 */
export function groupTasksByDate(tasks: TaskItem[]): Map<string, TaskItem[]> {
    const grouped = new Map<string, TaskItem[]>();

    for (const task of tasks) {
        if (!task.expected_date) {
            continue;
        }

        const date = new Date(task.expected_date);

        if (Number.isNaN(date.getTime())) {
            continue;
        }

        const key = toDateKey(date);
        const bucket = grouped.get(key) ?? [];
        bucket.push(task);
        grouped.set(key, bucket);
    }

    for (const bucket of grouped.values()) {
        bucket.sort((a, b) => {
            const left = a.expected_date
                ? new Date(a.expected_date).getTime()
                : 0;
            const right = b.expected_date
                ? new Date(b.expected_date).getTime()
                : 0;

            return left - right;
        });
    }

    return grouped;
}

/**
 * Value for a `datetime-local` input, in the visitor's local timezone.
 */
export function toDateTimeLocal(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(
        date.getHours(),
    )}:${pad(date.getMinutes())}`;
}

/**
 * `datetime-local` value for a given day at 09:00, used when a calendar cell
 * seeds a new task.
 */
export function dayAtNine(date: Date): string {
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T09:00`;
}

/**
 * Pill styling for each workflow status, shared by the links panel and any
 * compact task reference.
 */
export const TASK_STATUS_STYLES: Record<TaskStatus, string> = {
    todo: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    in_progress: 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
    review: 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
    done: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
};

/**
 * Human label for a workflow status value.
 */
export function formatStatus(status: string): string {
    return status.replaceAll('_', ' ');
}

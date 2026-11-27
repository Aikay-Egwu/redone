import { formatTimestamp } from '@/lib/collaboration';
import type { TaskActivityItem } from '@/types/tasks';

interface TaskActivityPanelProps {
    activities: TaskActivityItem[];
}

/**
 * Describe an audit entry in plain language for the timeline.
 */
function describe(activity: TaskActivityItem): string {
    switch (activity.action) {
        case 'created':
            return 'created the task';
        case 'status_changed':
            return `moved the status from “${formatStatus(activity.old_value)}” to “${formatStatus(activity.new_value)}”`;
        case 'priority_changed':
            return `changed the priority from “${activity.old_value}” to “${activity.new_value}”`;
        case 'due_date_changed':
            return describeDueDate(activity.old_value, activity.new_value);
        case 'assignees_changed':
            return activity.new_value === null
                ? 'removed every assignee'
                : `set the assignees to ${activity.new_value}`;
        case 'commented':
            return 'commented on the task';
        case 'comment_deleted':
            return 'deleted a comment';
        case 'attachment_added':
            return `attached ${activity.new_value}`;
        case 'attachment_deleted':
            return `removed ${activity.old_value}`;
        case 'dependency_added':
            return `flagged the task as blocked by “${activity.new_value}”`;
        case 'dependency_removed':
            return `removed the blocker “${activity.old_value}”`;
        case 'subtask_added':
            return `added the subtask “${activity.new_value}”`;
        default:
            return activity.action.replaceAll('_', ' ');
    }
}

function formatStatus(value: string | null): string {
    return (value ?? 'unset').replaceAll('_', ' ');
}

function describeDueDate(
    oldValue: string | null,
    newValue: string | null,
): string {
    const format = (value: string | null) =>
        value
            ? new Date(value).toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              })
            : 'unset';

    return `changed the due date from “${format(oldValue)}” to “${format(newValue)}”`;
}

/**
 * Activity tab: the accountability trail (who changed what, when).
 */
export default function TaskActivityPanel({
    activities,
}: TaskActivityPanelProps) {
    if (activities.length === 0) {
        return (
            <p className="py-8 text-center text-sm text-muted-foreground">
                No activity recorded yet.
            </p>
        );
    }

    return (
        <ol className="space-y-3">
            {activities.map((activity) => (
                <li key={activity.id} className="flex gap-2.5">
                    <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-border dark:bg-muted-foreground/40" />
                    <div className="min-w-0 flex-1">
                        <p className="text-sm text-foreground">
                            <span className="font-medium text-foreground">
                                {activity.user?.name ?? 'Someone'}
                            </span>{' '}
                            {describe(activity)}
                        </p>
                        <p className="mt-0.5 text-[11px] text-muted-foreground">
                            {formatTimestamp(activity.created_at)}
                        </p>
                    </div>
                </li>
            ))}
        </ol>
    );
}

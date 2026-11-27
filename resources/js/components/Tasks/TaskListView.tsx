import TaskListRow from '@/components/Tasks/TaskListRow';
import type { TaskItem } from '@/types/tasks';

interface TaskListViewProps {
    tasks: TaskItem[];
    onToggle: (task: TaskItem) => void;
    onOpen: (task: TaskItem) => void;
    emptyMessage?: string;
    showCompletedAt?: boolean;
}

export default function TaskListView({
    tasks,
    onToggle,
    onOpen,
    emptyMessage = 'No tasks match this view. Add one above to get started.',
    showCompletedAt = false,
}: Readonly<TaskListViewProps>) {
    return (
        <div className="divide-y divide-border rounded-xl border border-border bg-card">
            {tasks.length === 0 ? (
                <div className="px-6 py-12 text-center text-sm text-muted-foreground">
                    {emptyMessage}
                </div>
            ) : (
                tasks.map((task) => (
                    <TaskListRow
                        key={task.id}
                        task={task}
                        onToggle={onToggle}
                        onOpen={onOpen}
                        showCompletedAt={showCompletedAt}
                    />
                ))
            )}
        </div>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import { ListTodo } from 'lucide-react';
import { useState } from 'react';
import TaskDetailSheet from '@/components/Tasks/TaskDetailSheet';
import TaskListView from '@/components/Tasks/TaskListView';
import { toggleTaskCompletion } from '@/lib/tasks';
import type { ProjectSummary, TaskFilters, TaskItem } from '@/types/tasks';

interface TasksCompletedProps {
    tasks: TaskItem[];
    projects: ProjectSummary[];
    filters: TaskFilters;
}

export default function TasksCompleted({
    tasks,
    projects,
    filters,
}: Readonly<TasksCompletedProps>) {
    const [editingTask, setEditingTask] = useState<TaskItem | null>(null);

    const applyProjectFilter = (projectId: string) => {
        router.get(
            '/tasks/completed',
            { project_id: projectId || undefined },
            { preserveState: true, preserveScroll: true },
        );
    };

    const activeHref = filters.project_id
        ? `/tasks?project_id=${filters.project_id}`
        : '/tasks';

    return (
        <>
            <Head title="Completed tasks" />

            <div className="mx-auto w-full max-w-6xl min-w-0 space-y-6 px-4 py-8">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground">
                            Completed tasks
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Finished work, most recently completed first.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={activeHref}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-sm text-foreground hover:bg-muted dark:hover:bg-accent"
                        >
                            <ListTodo className="h-4 w-4" />
                            Active tasks
                        </Link>

                        <select
                            value={filters.project_id ?? ''}
                            onChange={(e) => applyProjectFilter(e.target.value)}
                            aria-label="Filter completed tasks by project"
                            className="rounded-lg border border-border bg-card px-3 py-2 text-sm text-foreground"
                        >
                            <option value="">All completed</option>
                            {projects.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <TaskListView
                    tasks={tasks}
                    onToggle={toggleTaskCompletion}
                    onOpen={setEditingTask}
                    showCompletedAt
                    emptyMessage="Nothing completed yet. Finished tasks will collect here."
                />
            </div>

            <TaskDetailSheet
                open={editingTask !== null}
                task={editingTask}
                projects={projects}
                onClose={() => setEditingTask(null)}
            />
        </>
    );
}

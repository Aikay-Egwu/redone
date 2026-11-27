import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    Bell,
    CalendarClock,
    PartyPopper,
    Sun,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import TaskDetailSheet from '@/components/Tasks/TaskDetailSheet';
import TaskListRow from '@/components/Tasks/TaskListRow';
import { toggleTaskCompletion } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { MyDayProps, TaskItem } from '@/types/tasks';

type MyDaySectionKey = keyof MyDayProps['sections'];

const SECTIONS: {
    key: MyDaySectionKey;
    title: string;
    icon: LucideIcon;
    accent: string;
    empty: string;
}[] = [
    {
        key: 'overdue',
        title: 'Overdue',
        icon: AlertTriangle,
        accent: 'text-destructive',
        empty: 'Nothing overdue — you caught up.',
    },
    {
        key: 'today',
        title: 'Today',
        icon: Sun,
        accent: 'text-primary',
        empty: 'Nothing due today.',
    },
    {
        key: 'upcoming',
        title: 'Next 7 Days',
        icon: CalendarClock,
        accent: 'text-priority-high-foreground',
        empty: 'The week ahead is clear.',
    },
    {
        key: 'reminders',
        title: 'Reminders Due',
        icon: Bell,
        accent: 'text-success',
        empty: 'No reminders waiting.',
    },
];

export default function MyDayIndex({ sections, projects }: MyDayProps) {
    const [sheetOpen, setSheetOpen] = useState(false);
    const [editingTask, setEditingTask] = useState<TaskItem | null>(null);

    const openTask = (task: TaskItem) => {
        setEditingTask(task);
        setSheetOpen(true);
    };

    const isClear = SECTIONS.every(
        (section) => sections[section.key].count === 0,
    );

    return (
        <>
            <Head title="My Day" />

            <div className="mx-auto w-full max-w-4xl min-w-0 space-y-6 px-4 py-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-foreground">
                        My Day
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {sections.overdue.count + sections.today.count} task
                        {sections.overdue.count + sections.today.count === 1
                            ? ''
                            : 's'}{' '}
                        due today or earlier.
                    </p>
                </div>

                {isClear && (
                    <div className="flex items-center gap-3 rounded-xl border border-success/30 bg-success-surface px-4 py-3 text-sm text-success">
                        <PartyPopper className="h-4 w-4 shrink-0" />
                        Nothing due — you're clear.
                    </div>
                )}

                {SECTIONS.map((definition) => {
                    const section = sections[definition.key];
                    const Icon = definition.icon;

                    return (
                        <section
                            key={definition.key}
                            className="overflow-hidden rounded-xl border border-border bg-card"
                        >
                            <header className="flex items-center justify-between border-b border-border px-4 py-3">
                                <div className="flex items-center gap-2">
                                    <Icon
                                        className={cn(
                                            'h-4 w-4',
                                            definition.accent,
                                        )}
                                    />
                                    <h2 className="text-sm font-semibold text-foreground">
                                        {definition.title}
                                    </h2>
                                </div>
                                <span className="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                                    {section.count}
                                </span>
                            </header>

                            {section.tasks.length === 0 ? (
                                <p className="px-4 py-6 text-sm text-muted-foreground">
                                    {definition.empty}
                                </p>
                            ) : (
                                <div className="divide-y divide-border">
                                    {section.tasks.map((task) => (
                                        <TaskListRow
                                            key={task.id}
                                            task={task}
                                            onToggle={toggleTaskCompletion}
                                            onOpen={openTask}
                                            showReminder={
                                                definition.key === 'reminders'
                                            }
                                        />
                                    ))}
                                </div>
                            )}
                        </section>
                    );
                })}
            </div>

            <TaskDetailSheet
                open={sheetOpen}
                task={editingTask}
                projects={projects}
                onClose={() => {
                    setSheetOpen(false);
                    setEditingTask(null);
                }}
            />
        </>
    );
}

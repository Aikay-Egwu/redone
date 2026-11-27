import {
    ChevronLeft,
    ChevronRight,
    GripVertical,
    Plus,
    Repeat,
} from 'lucide-react';
import { useState } from 'react';
import type { DragEvent } from 'react';
import { PRIORITY_DOTS, groupTasksByDate, toDateKey } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { TaskItem } from '@/types/tasks';

const WEEKDAY_HEADERS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const MAX_CHIPS = 3;

interface TaskCalendarViewProps {
    tasks: TaskItem[];
    onOpenTask: (task: TaskItem) => void;
    onCreateOn: (date: Date) => void;
    onReschedule: (task: TaskItem, date: Date) => void;
}

/**
 * Month grid built with the native Date API (Monday first). Dragging a task
 * onto a day cell reschedules its expected date; tasks without a date sit in
 * the strip below so they can be dragged in.
 */
export default function TaskCalendarView({
    tasks,
    onOpenTask,
    onCreateOn,
    onReschedule,
}: Readonly<TaskCalendarViewProps>) {
    const [cursor, setCursor] = useState(() => {
        const now = new Date();

        return new Date(now.getFullYear(), now.getMonth(), 1);
    });
    const [draggingId, setDraggingId] = useState<number | null>(null);
    const [hoverDay, setHoverDay] = useState<string | null>(null);

    const grouped = groupTasksByDate(tasks);
    const unscheduled = tasks
        .filter((task) => !task.expected_date)
        .sort((a, b) => a.title.localeCompare(b.title));
    const monthStart = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
    const gridStart = new Date(monthStart);
    // Monday-first offset for the first of the month.
    gridStart.setDate(monthStart.getDate() - ((monthStart.getDay() + 6) % 7));

    const days = Array.from({ length: 42 }, (_, index) => {
        const date = new Date(gridStart);
        date.setDate(gridStart.getDate() + index);

        return date;
    });

    const todayKey = toDateKey(new Date());
    const monthLabel = cursor.toLocaleDateString(undefined, {
        month: 'long',
        year: 'numeric',
    });

    const shiftMonth = (delta: number) =>
        setCursor(
            (current) =>
                new Date(current.getFullYear(), current.getMonth() + delta, 1),
        );

    const startDrag = (event: DragEvent<HTMLElement>, task: TaskItem) => {
        event.dataTransfer.setData('text/plain', String(task.id));
        event.dataTransfer.effectAllowed = 'move';
        setDraggingId(task.id);
    };

    const dropOnDay = (event: DragEvent<HTMLDivElement>, day: Date) => {
        event.preventDefault();
        event.stopPropagation();
        setHoverDay(null);
        setDraggingId(null);

        const id = Number(event.dataTransfer.getData('text/plain'));
        const task = tasks.find((candidate) => candidate.id === id);
        const sameDay =
            task?.expected_date !== null &&
            task?.expected_date !== undefined &&
            toDateKey(new Date(task.expected_date)) === toDateKey(day);

        if (task && !sameDay) {
            onReschedule(task, day);
        }
    };

    return (
        <div className="space-y-4">
            <div className="rounded-xl border border-border bg-card">
                <div className="flex items-center justify-between border-b border-border px-4 py-3">
                    <h2 className="text-sm font-semibold text-foreground">
                        {monthLabel}
                    </h2>

                    <div className="flex items-center gap-1">
                        <button
                            type="button"
                            onClick={() => shiftMonth(-1)}
                            aria-label="Previous month"
                            className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted dark:hover:bg-accent"
                        >
                            <ChevronLeft className="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                const now = new Date();
                                setCursor(
                                    new Date(
                                        now.getFullYear(),
                                        now.getMonth(),
                                        1,
                                    ),
                                );
                            }}
                            className="rounded-lg border border-border px-2.5 py-1 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            onClick={() => shiftMonth(1)}
                            aria-label="Next month"
                            className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted dark:hover:bg-accent"
                        >
                            <ChevronRight className="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div className="grid grid-cols-7 border-b border-border bg-muted/40 text-center text-[11px] font-medium tracking-wide text-muted-foreground uppercase dark:bg-muted/60">
                    {WEEKDAY_HEADERS.map((label) => (
                        <div key={label} className="py-1.5">
                            {label}
                        </div>
                    ))}
                </div>

                <div className="grid grid-cols-7">
                    {days.map((day) => {
                        const key = toDateKey(day);
                        const dayTasks = grouped.get(key) ?? [];
                        const inMonth =
                            day.getMonth() === cursor.getMonth() &&
                            day.getFullYear() === cursor.getFullYear();
                        const isToday = key === todayKey;
                        const isDropTarget = hoverDay === key;

                        return (
                            <div
                                key={key}
                                onClick={() => onCreateOn(day)}
                                onDragOver={(event) => {
                                    event.preventDefault();
                                    setHoverDay(key);
                                }}
                                onDragLeave={() =>
                                    setHoverDay((current) =>
                                        current === key ? null : current,
                                    )
                                }
                                onDrop={(event) => dropOnDay(event, day)}
                                className={cn(
                                    'group /70 min-h-24 cursor-pointer border-r border-b border-border p-1.5 last:border-r-0',
                                    !inMonth &&
                                        'bg-muted/70 dark:bg-foreground/40',
                                    isDropTarget &&
                                        'bg-accent ring-2 ring-ring ring-inset',
                                )}
                            >
                                <div className="flex items-center justify-between">
                                    <span
                                        className={cn(
                                            'inline-flex h-5 min-w-5 items-center justify-center rounded-full text-xs',
                                            isToday
                                                ? 'bg-primary font-semibold text-white'
                                                : inMonth
                                                  ? 'text-foreground'
                                                  : 'text-muted-foreground',
                                        )}
                                    >
                                        {day.getDate()}
                                    </span>

                                    <button
                                        type="button"
                                        aria-label={`Create a task on ${day.toLocaleDateString()}`}
                                        onClick={(event) => {
                                            event.stopPropagation();
                                            onCreateOn(day);
                                        }}
                                        className="rounded p-0.5 text-muted-foreground opacity-0 transition group-hover:opacity-100 hover:text-foreground focus:opacity-100"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                    </button>
                                </div>

                                <ul className="mt-1 space-y-1">
                                    {dayTasks
                                        .slice(0, MAX_CHIPS)
                                        .map((task) => {
                                            const recurrence =
                                                task.recurrence_label;
                                            const isDone =
                                                task.status === 'done';

                                            return (
                                                <li key={task.id}>
                                                    <button
                                                        type="button"
                                                        draggable
                                                        onDragStart={(event) =>
                                                            startDrag(
                                                                event,
                                                                task,
                                                            )
                                                        }
                                                        onDragEnd={() => {
                                                            setDraggingId(null);
                                                            setHoverDay(null);
                                                        }}
                                                        onClick={(event) => {
                                                            event.stopPropagation();
                                                            onOpenTask(task);
                                                        }}
                                                        title={
                                                            recurrence
                                                                ? `${task.title} (${recurrence})`
                                                                : task.title
                                                        }
                                                        className={cn(
                                                            'flex w-full cursor-grab items-center gap-1 truncate rounded px-1 py-0.5 text-left text-[11px] hover:bg-muted dark:hover:bg-accent',
                                                            isDone
                                                                ? 'text-muted-foreground line-through'
                                                                : 'text-foreground',
                                                            draggingId ===
                                                                task.id &&
                                                                'opacity-40',
                                                        )}
                                                    >
                                                        <span
                                                            className={cn(
                                                                'h-1.5 w-1.5 shrink-0 rounded-full',
                                                                PRIORITY_DOTS[
                                                                    task
                                                                        .priority
                                                                ],
                                                            )}
                                                        />
                                                        <span className="truncate">
                                                            {task.title}
                                                        </span>
                                                        {recurrence && (
                                                            <Repeat className="h-2.5 w-2.5 shrink-0 opacity-60" />
                                                        )}
                                                    </button>
                                                </li>
                                            );
                                        })}
                                </ul>

                                {dayTasks.length > MAX_CHIPS && (
                                    <p className="mt-1 px-1 text-[11px] text-muted-foreground">
                                        +{dayTasks.length - MAX_CHIPS} more
                                    </p>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>

            {unscheduled.length > 0 && (
                <div className="rounded-xl border border-dashed border-border bg-muted/40 p-3">
                    <p className="mb-2 text-xs font-medium text-muted-foreground">
                        Unscheduled ({unscheduled.length}) — drag onto a day to
                        set an expected date
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {unscheduled.map((task) => (
                            <button
                                key={task.id}
                                type="button"
                                draggable
                                onDragStart={(event) => startDrag(event, task)}
                                onDragEnd={() => {
                                    setDraggingId(null);
                                    setHoverDay(null);
                                }}
                                onClick={() => onOpenTask(task)}
                                className={cn(
                                    'inline-flex cursor-grab items-center gap-1 rounded-lg border border-border bg-card px-2.5 py-1 text-xs font-medium text-foreground shadow-sm dark:bg-foreground',
                                    draggingId === task.id && 'opacity-40',
                                )}
                            >
                                <GripVertical className="h-3 w-3 text-muted-foreground" />
                                {task.title}
                            </button>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

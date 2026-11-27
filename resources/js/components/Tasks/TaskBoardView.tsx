import { Calendar, FolderKanban, Plus, Repeat } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { DragEvent } from 'react';
import {
    PRIORITY_STYLES,
    STATUS_ACCENTS,
    completedStepCount,
    dueDateClass,
    formatDueDate,
} from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { TaskItem, TaskStatus } from '@/types/tasks';

const COLUMNS: TaskStatus[] = ['todo', 'in_progress', 'review', 'done'];
const POSITION_STEP = 1000;

interface TaskBoardViewProps {
    tasks: TaskItem[];
    onOpen: (task: TaskItem) => void;
    onQuickAdd: (status: TaskStatus) => void;
    onMove: (task: TaskItem, status: TaskStatus, position: number) => void;
}

function byPosition(a: TaskItem, b: TaskItem): number {
    return a.position - b.position || a.id - b.id;
}

/**
 * Slot index for a card inside an ordered column. The midpoint keeps the
 * neighbours untouched; when two cards are adjacent, `+1` still lands the
 * newcomer on the correct side (ties break by recency on the server).
 */
function positionAt(column: TaskItem[], index: number): number {
    const before = column[index - 1];
    const after = column[index];

    if (before && after) {
        return Math.max(
            before.position + 1,
            Math.floor((before.position + after.position) / 2),
        );
    }

    if (before) {
        return before.position + POSITION_STEP;
    }

    if (after) {
        return Math.max(0, after.position - POSITION_STEP);
    }

    return POSITION_STEP;
}

/**
 * Kanban board with native HTML5 drag-and-drop. Drags reorder cards inside a
 * column or move them across columns; the card's status select is the
 * keyboard/screen-reader fallback because native DnD is pointer only.
 */
export default function TaskBoardView({
    tasks,
    onOpen,
    onQuickAdd,
    onMove,
}: Readonly<TaskBoardViewProps>) {
    const [cards, setCards] = useState<TaskItem[]>(tasks);
    const [draggingId, setDraggingId] = useState<number | null>(null);
    const [dropSlot, setDropSlot] = useState<{
        status: TaskStatus;
        index: number;
    } | null>(null);

    // Server data wins after every Inertia response (filter changes, saves).
    useEffect(() => {
        setCards(tasks);
    }, [tasks]);

    const columnOf = (status: TaskStatus): TaskItem[] =>
        cards.filter((task) => task.status === status).sort(byPosition);

    const move = (task: TaskItem, status: TaskStatus, index: number) => {
        const column = cards
            .filter(
                (candidate) =>
                    candidate.status === status && candidate.id !== task.id,
            )
            .sort(byPosition);
        const slot = Math.max(0, Math.min(index, column.length));
        const position = positionAt(column, slot);

        // Optimistic reorder so the card lands under the cursor immediately.
        setCards((current) => [
            ...current.filter((candidate) => candidate.id !== task.id),
            { ...task, status, position },
        ]);

        onMove(task, status, position);
    };

    const dropIndexFor = (status: TaskStatus): number => {
        const column = columnOf(status);
        const slot =
            dropSlot?.status === status ? dropSlot.index : column.length;

        return Math.max(0, Math.min(slot, column.length));
    };

    const handleDrop = (
        status: TaskStatus,
        event: DragEvent<HTMLDivElement>,
    ) => {
        event.preventDefault();

        const id = Number(event.dataTransfer.getData('text/plain'));
        const task = cards.find((candidate) => candidate.id === id);
        const index = dropIndexFor(status);

        setDropSlot(null);
        setDraggingId(null);

        if (!task) {
            return;
        }

        const column = columnOf(status);

        if (task.status === status) {
            const existingIndex = column.findIndex(
                (candidate) => candidate.id === task.id,
            );

            // Dropping back into the same slot is a no-op, not a save.
            if (index === existingIndex) {
                return;
            }
        }

        move(task, status, index);
    };

    const handleCardDragOver = (
        event: DragEvent<HTMLDivElement>,
        task: TaskItem,
        status: TaskStatus,
    ) => {
        if (draggingId === null) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (task.id === draggingId) {
            return;
        }

        const rect = event.currentTarget.getBoundingClientRect();
        const after = event.clientY - rect.top > rect.height / 2;
        const column = columnOf(status).filter(
            (candidate) => candidate.id !== draggingId,
        );
        const index = column.findIndex((candidate) => candidate.id === task.id);

        setDropSlot({
            status,
            index: index + (after ? 1 : 0),
        });
    };

    return (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            {COLUMNS.map((status) => {
                const meta = STATUS_ACCENTS[status];
                const columnTasks = columnOf(status);
                const activeSlot =
                    dropSlot?.status === status ? dropSlot.index : null;

                return (
                    <div
                        key={status}
                        onDragOver={(event) => {
                            event.preventDefault();
                            setDropSlot({ status, index: columnTasks.length });
                        }}
                        onDrop={(event) => handleDrop(status, event)}
                        className={cn(
                            'flex min-h-[26rem] flex-col gap-3 rounded-xl border bg-muted/40 p-3',
                            meta.column,
                            activeSlot !== null && 'ring-2 ring-primary/30',
                        )}
                    >
                        <div className="flex items-center justify-between px-0.5">
                            <div className="flex items-center gap-2">
                                <span
                                    className={cn(
                                        'h-2 w-2 rounded-full',
                                        meta.dot,
                                    )}
                                />
                                <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                    {meta.label}
                                </h3>
                                <span className="rounded-full border border-border bg-background px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums">
                                    {columnTasks.length}
                                </span>
                            </div>

                            <button
                                type="button"
                                onClick={() => onQuickAdd(status)}
                                aria-label={`Add a task to ${meta.label}`}
                                className="rounded p-1 text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                            >
                                <Plus className="h-3.5 w-3.5" />
                            </button>
                        </div>

                        <div className="flex flex-1 flex-col gap-2">
                            {columnTasks.map((task, index) => (
                                <div key={task.id} className="relative">
                                    {activeSlot === index && (
                                        <span className="absolute -top-1 right-0 left-0 z-10 h-0.5 rounded-full bg-primary" />
                                    )}

                                    <BoardCard
                                        task={task}
                                        dragging={draggingId === task.id}
                                        onOpen={onOpen}
                                        onMove={move}
                                        onDragStart={() =>
                                            setDraggingId(task.id)
                                        }
                                        onDragEnd={() => {
                                            setDraggingId(null);
                                            setDropSlot(null);
                                        }}
                                        onDragOver={(event) =>
                                            handleCardDragOver(
                                                event,
                                                task,
                                                status,
                                            )
                                        }
                                    />
                                </div>
                            ))}

                            {columnTasks.length > 0 &&
                                activeSlot === columnTasks.length && (
                                    <span className="h-0.5 rounded-full bg-primary" />
                                )}

                            {columnTasks.length === 0 && (
                                <p className="rounded-lg border border-dashed border-border px-2 py-4 text-center text-[11px] text-muted-foreground">
                                    Drop tasks here
                                </p>
                            )}
                        </div>
                    </div>
                );
            })}
        </div>
    );
}

interface BoardCardProps {
    task: TaskItem;
    dragging: boolean;
    onOpen: (task: TaskItem) => void;
    onMove: (task: TaskItem, status: TaskStatus, position: number) => void;
    onDragStart: () => void;
    onDragEnd: () => void;
    onDragOver: (event: DragEvent<HTMLDivElement>) => void;
}

function BoardCard({
    task,
    dragging,
    onOpen,
    onMove,
    onDragStart,
    onDragEnd,
    onDragOver,
}: Readonly<BoardCardProps>) {
    const isDone = task.status === 'done';
    const recurrence = task.recurrence_label;
    const dueDate = formatDueDate(task.expected_date);
    const completedSteps = completedStepCount(task);

    return (
        <article
            draggable
            onDragStart={(event) => {
                event.dataTransfer.setData('text/plain', String(task.id));
                event.dataTransfer.effectAllowed = 'move';
                onDragStart();
            }}
            onDragEnd={onDragEnd}
            onDragOver={onDragOver}
            className={cn(
                'cursor-grab space-y-2 rounded-lg border border-border bg-card p-3 shadow-xs transition',
                dragging && 'opacity-40',
            )}
        >
            <button
                type="button"
                onClick={() => onOpen(task)}
                className={cn(
                    'block w-full text-left text-sm font-medium',
                    isDone
                        ? 'text-muted-foreground line-through'
                        : 'text-card-foreground',
                )}
            >
                {task.title}
            </button>

            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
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
                    </span>
                )}

                {recurrence && (
                    <span className="inline-flex items-center gap-1">
                        <Repeat className="h-3.5 w-3.5" />
                        {recurrence}
                    </span>
                )}

                {task.steps.length > 0 && (
                    <span className="tabular-nums">
                        Steps: {completedSteps}/{task.steps.length}
                    </span>
                )}
            </div>

            <label className="sr-only" htmlFor={`board-status-${task.id}`}>
                Status for {task.title}
            </label>
            <select
                id={`board-status-${task.id}`}
                value={task.status}
                onChange={(event) =>
                    onMove(
                        task,
                        event.target.value as TaskStatus,
                        Number.MAX_SAFE_INTEGER,
                    )
                }
                className="w-full rounded-md border border-input bg-background px-2 py-1 text-xs text-foreground"
            >
                {COLUMNS.map((status) => (
                    <option key={status} value={status}>
                        {STATUS_ACCENTS[status].label}
                    </option>
                ))}
            </select>
        </article>
    );
}

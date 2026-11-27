import { CalendarDays, Columns3, List } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

export type TaskView = 'list' | 'board' | 'calendar';

interface TaskViewSwitcherProps {
    value: TaskView;
    onChange: (view: TaskView) => void;
}

const VIEWS: { value: TaskView; label: string; icon: LucideIcon }[] = [
    { value: 'list', label: 'List', icon: List },
    { value: 'board', label: 'Board', icon: Columns3 },
    { value: 'calendar', label: 'Calendar', icon: CalendarDays },
];

export default function TaskViewSwitcher({
    value,
    onChange,
}: Readonly<TaskViewSwitcherProps>) {
    return (
        <div
            role="group"
            aria-label="Task view"
            className="inline-flex items-center gap-1 rounded-lg border border-border bg-muted p-1"
        >
            {VIEWS.map((view) => {
                const Icon = view.icon;
                const isActive = value === view.value;

                return (
                    <button
                        key={view.value}
                        type="button"
                        aria-pressed={isActive}
                        onClick={() => onChange(view.value)}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition',
                            isActive
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <Icon className="h-3.5 w-3.5" />
                        <span>{view.label}</span>
                    </button>
                );
            })}
        </div>
    );
}

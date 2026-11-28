import { Link, useForm, type InertiaLinkProps } from '@inertiajs/react';
import {
    Building2,
    CalendarCheck,
    House,
    Plus,
    Settings,
    type LucideIcon,
} from 'lucide-react';
import { type FormEvent, useState } from 'react';
import TaskScheduleControls from '@/components/Tasks/TaskScheduleControls';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUtcIso } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { edit } from '@/routes/profile';
import type { TaskPriority } from '@/types/tasks';

type BottomNavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Path prefix used to highlight the item on its detail pages. */
    match: string;
    icon: LucideIcon;
};

const navItems: BottomNavItem[] = [
    { title: 'Home', href: dashboard(), match: '/dashboard', icon: House },
    { title: 'My Day', href: '/my-day', match: '/my-day', icon: CalendarCheck },
    {
        title: 'Organisations',
        href: '/organisations',
        match: '/organisations',
        icon: Building2,
    },
    { title: 'Settings', href: edit(), match: '/settings', icon: Settings },
];

const priorities: { value: TaskPriority; label: string }[] = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
    { value: 'urgent', label: 'Urgent' },
];

export function MobileBottomNav() {
    const [creatingTask, setCreatingTask] = useState(false);

    return (
        <>
            <nav
                aria-label="Mobile navigation"
                className="fixed inset-x-0 bottom-0 z-40 border-t border-sidebar-border bg-sidebar text-sidebar-foreground md:hidden"
            >
                <div className="relative mx-auto flex h-16 max-w-md items-stretch justify-around px-2 pb-[env(safe-area-inset-bottom)]">
                    {navItems.slice(0, 2).map((item) => (
                        <BottomNavLink key={item.title} item={item} />
                    ))}

                    <div className="w-16 shrink-0" aria-hidden="true" />

                    {navItems.slice(2).map((item) => (
                        <BottomNavLink key={item.title} item={item} />
                    ))}

                    <button
                        type="button"
                        onClick={() => setCreatingTask(true)}
                        aria-label="New task"
                        title="New task"
                        className="absolute top-0 left-1/2 flex size-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg ring-4 shadow-primary/30 ring-sidebar transition hover:bg-primary/90 focus-visible:ring-4 focus-visible:ring-primary/40 focus-visible:outline-none"
                    >
                        <Plus className="size-6" strokeWidth={2.25} />
                    </button>
                </div>
            </nav>

            <NewTaskDialog open={creatingTask} onOpenChange={setCreatingTask} />
        </>
    );
}

function BottomNavLink({ item }: { item: BottomNavItem }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const active = isCurrentOrParentUrl(item.match);

    return (
        <Link
            href={item.href}
            prefetch
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex min-w-0 flex-1 flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium transition-colors',
                active
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground',
            )}
        >
            <item.icon className="size-5" strokeWidth={active ? 2.25 : 1.9} />
            <span className="max-w-full truncate">{item.title}</span>
        </Link>
    );
}

function NewTaskDialog({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const { data, setData, post, processing, errors, reset, clearErrors, transform } =
        useForm<{
            title: string;
            priority: TaskPriority;
            expected_date: string;
            recurrence_rule: string;
        }>({
            title: '',
            priority: 'medium',
            expected_date: '',
            recurrence_rule: '',
        });

    transform((current) => ({
        ...current,
        expected_date: toUtcIso(current.expected_date),
        recurrence_rule: current.recurrence_rule.trim() || null,
    }));

    const handleOpenChange = (next: boolean) => {
        if (!next) {
            reset();
            clearErrors();
        }

        onOpenChange(next);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (!data.title.trim() || processing) {
            return;
        }

        post('/tasks', {
            preserveScroll: true,
            onSuccess: () => handleOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New task</DialogTitle>
                    <DialogDescription>
                        Capture it now — add a date or repeat, then open the
                        task later for projects and steps.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-3">
                    <div className="space-y-1.5">
                        <label
                            htmlFor="mobile-new-task-title"
                            className="text-sm font-medium text-foreground"
                        >
                            Title
                        </label>
                        <input
                            id="mobile-new-task-title"
                            type="text"
                            autoFocus
                            value={data.title}
                            onChange={(event) =>
                                setData('title', event.target.value)
                            }
                            placeholder="What needs to be done?"
                            className="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/15 focus:outline-none"
                        />
                        {errors.title && (
                            <p className="text-xs text-destructive">
                                {errors.title}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <label
                            htmlFor="mobile-new-task-priority"
                            className="text-sm font-medium text-foreground"
                        >
                            Priority
                        </label>
                        <select
                            id="mobile-new-task-priority"
                            value={data.priority}
                            onChange={(event) =>
                                setData(
                                    'priority',
                                    event.target.value as TaskPriority,
                                )
                            }
                            className="w-full rounded-lg border border-input bg-card px-2.5 py-2 text-sm font-medium text-foreground focus:border-primary focus:outline-none"
                        >
                            {priorities.map((priority) => (
                                <option
                                    key={priority.value}
                                    value={priority.value}
                                >
                                    {priority.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="border-t border-border pt-3">
                        <TaskScheduleControls
                            key={String(open)}
                            expectedDate={data.expected_date}
                            recurrenceRule={data.recurrence_rule}
                            onChange={(patch) =>
                                setData((current) => ({
                                    ...current,
                                    ...patch,
                                }))
                            }
                        />
                    </div>

                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => handleOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || !data.title.trim()}
                        >
                            Add task
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

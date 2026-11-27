import { router, usePage } from '@inertiajs/react';
import {
    Bookmark,
    Building2,
    CalendarCheck,
    CheckCircle2,
    FolderKanban,
    LayoutGrid,
    ListTodo,
    Plus,
    Search,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { toast } from 'sonner';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type {
    SavedViewFilterValue,
    SearchResults,
} from '@/types/command-palette';

const MAX_ITEMS = 12;
const MIN_SEARCH_LENGTH = 2;

interface PaletteItem {
    id: string;
    label: string;
    hint?: string;
    icon: LucideIcon;
    run: () => void;
}

/**
 * Turn a saved filter object into a task-board URL.
 */
function savedViewHref(filters: Record<string, SavedViewFilterValue>): string {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(filters)) {
        if (value === null || value === '' || value === false) {
            continue;
        }

        if (Array.isArray(value)) {
            for (const entry of value) {
                params.append(`${key}[]`, String(entry));
            }

            continue;
        }

        params.set(key, String(value));
    }

    const queryString = params.toString();

    return queryString === '' ? '/tasks' : `/tasks?${queryString}`;
}

/**
 * Cmd/Ctrl+K palette: jump anywhere the user can see, or capture a task
 * without leaving the keyboard. Mounted once by the sidebar layout.
 */
export default function CommandPalette() {
    const { commandPalette } = usePage().props;
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const [results, setResults] = useState<SearchResults | null>(null);

    const close = () => {
        setOpen(false);
        setQuery('');
        setResults(null);
        setActiveIndex(0);
    };

    const visit = (href: string) => () => {
        close();
        router.visit(href);
    };

    const createTask = (title: string) => {
        const trimmed = title.trim();

        if (trimmed === '') {
            return;
        }

        close();

        router.post(
            '/tasks',
            { title: trimmed, priority: 'medium' },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(`Task created: ${trimmed}`),
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ??
                            'Could not create the task.',
                    ),
            },
        );
    };

    const navigationItems = useMemo<PaletteItem[]>(() => {
        const items: PaletteItem[] = [
            {
                id: 'nav-dashboard',
                label: 'Dashboard',
                icon: LayoutGrid,
                run: visit('/dashboard'),
            },
            {
                id: 'nav-my-day',
                label: 'My Day',
                icon: CalendarCheck,
                run: visit('/my-day'),
            },
            {
                id: 'nav-tasks',
                label: 'Tasks',
                icon: ListTodo,
                run: visit('/tasks'),
            },
            {
                id: 'nav-completed',
                label: 'Completed',
                icon: CheckCircle2,
                run: visit('/tasks/completed'),
            },
        ];

        for (const organisation of commandPalette?.organisations ?? []) {
            items.push({
                id: `organisation-${organisation.id}`,
                label: organisation.name,
                hint: 'Organisation',
                icon: Building2,
                run: visit(`/organisations/${organisation.id}`),
            });
        }

        for (const project of commandPalette?.projects ?? []) {
            items.push({
                id: `project-${project.id}`,
                label: project.name,
                hint: project.organisation?.name ?? 'Project',
                icon: FolderKanban,
                run: visit(`/projects/${project.id}`),
            });
        }

        return items;
    }, [commandPalette]);

    const searchItems = useMemo<PaletteItem[]>(() => {
        if (results === null) {
            return [];
        }

        const items: PaletteItem[] = [];

        for (const task of results.tasks) {
            items.push({
                id: `search-task-${task.id}`,
                label: task.title,
                hint: task.project?.name ?? 'Task',
                icon: ListTodo,
                run: visit(`/tasks?task=${task.id}`),
            });
        }

        for (const project of results.projects) {
            items.push({
                id: `search-project-${project.id}`,
                label: project.name,
                hint: project.organisation?.name ?? 'Project',
                icon: FolderKanban,
                run: visit(`/projects/${project.id}`),
            });
        }

        for (const organisation of results.organisations) {
            items.push({
                id: `search-organisation-${organisation.id}`,
                label: organisation.name,
                hint: 'Organisation',
                icon: Building2,
                run: visit(`/organisations/${organisation.id}`),
            });
        }

        for (const view of results.saved_views) {
            items.push({
                id: `search-view-${view.id}`,
                label: view.name,
                hint: 'Saved view',
                icon: Bookmark,
                run: visit(savedViewHref(view.filters)),
            });
        }

        return items;
    }, [results]);

    const items = useMemo<PaletteItem[]>(() => {
        const needle = query.trim().toLowerCase();

        const matches =
            needle === ''
                ? navigationItems
                : navigationItems.filter(
                      (item) =>
                          item.label.toLowerCase().includes(needle) ||
                          (item.hint ?? '').toLowerCase().includes(needle),
                  );

        const capture: PaletteItem[] =
            query.trim() === ''
                ? []
                : [
                      {
                          id: 'capture-task',
                          label: `Create task: ${query.trim()}`,
                          hint: 'Quick capture',
                          icon: Plus,
                          run: () => createTask(query),
                      },
                  ];

        // Search hits come first so Enter opens the task that matched;
        // capture stays as the fallback for free-typed task titles.
        return [
            ...(query.trim().length >= MIN_SEARCH_LENGTH ? searchItems : []),
            ...matches,
            ...capture,
        ].slice(0, MAX_ITEMS);
    }, [navigationItems, searchItems, query]);

    const active = items[Math.min(activeIndex, Math.max(items.length - 1, 0))];

    useEffect(() => {
        const onKeyDown = (event: globalThis.KeyboardEvent) => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setOpen(true);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    useEffect(() => {
        setActiveIndex(0);
    }, [query, open, results]);

    useEffect(() => {
        const needle = query.trim();

        if (needle.length < MIN_SEARCH_LENGTH) {
            setResults(null);

            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            fetch(`/search?q=${encodeURIComponent(needle)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) =>
                    response.ok
                        ? (response.json() as Promise<SearchResults>)
                        : null,
                )
                .then((data) => {
                    if (data !== null) {
                        setResults(data);
                    }
                })
                .catch(() => {
                    // Aborts are expected while typing; failed searches just
                    // leave the navigation results in place.
                });
        }, 180);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [query]);

    const onInputKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActiveIndex((current) =>
                items.length === 0 ? 0 : (current + 1) % items.length,
            );

            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((current) =>
                items.length === 0
                    ? 0
                    : (current - 1 + items.length) % items.length,
            );

            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            active?.run();
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    setOpen(true);
                } else {
                    close();
                }
            }}
        >
            <DialogContent className="top-[12%] max-w-[calc(100%-2rem)] translate-y-0 gap-0 p-0 sm:max-w-xl [&>button]:hidden">
                <DialogTitle className="sr-only">Command palette</DialogTitle>
                <DialogDescription className="sr-only">
                    Search tasks, comments and projects, or type to create a
                    task.
                </DialogDescription>

                <div className="flex items-center gap-2 border-b border-border px-3">
                    <Search className="h-4 w-4 shrink-0 text-muted-foreground" />
                    <input
                        autoFocus
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={onInputKeyDown}
                        placeholder="Search tasks, notes, comments, projects…"
                        role="combobox"
                        aria-expanded
                        aria-controls="command-palette-list"
                        aria-activedescendant={active?.id}
                        aria-label="Command palette search"
                        className="h-11 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                    />
                    <kbd className="rounded border border-border px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground">
                        Esc
                    </kbd>
                </div>

                <ul
                    id="command-palette-list"
                    role="listbox"
                    aria-label="Command results"
                    className="max-h-80 overflow-y-auto p-1.5"
                >
                    {items.length === 0 ? (
                        <li className="px-3 py-6 text-center text-sm text-muted-foreground">
                            No matching tasks, projects or pages.
                        </li>
                    ) : (
                        items.map((item, index) => {
                            const Icon = item.icon;
                            const isActive = item.id === active?.id;

                            return (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        id={item.id}
                                        role="option"
                                        aria-selected={isActive}
                                        onMouseEnter={() =>
                                            setActiveIndex(index)
                                        }
                                        onClick={() => item.run()}
                                        className={cn(
                                            'flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-sm transition',
                                            isActive
                                                ? 'bg-muted text-foreground'
                                                : 'text-foreground',
                                        )}
                                    >
                                        <Icon className="h-4 w-4 shrink-0 text-muted-foreground" />
                                        <span className="min-w-0 flex-1 truncate">
                                            {item.label}
                                        </span>
                                        {item.hint && (
                                            <span className="shrink-0 text-xs text-muted-foreground">
                                                {item.hint}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            );
                        })
                    )}
                </ul>

                <div className="flex items-center gap-3 border-t border-border px-3 py-2 text-[11px] text-muted-foreground">
                    <span>↑↓ to navigate</span>
                    <span>↵ to select</span>
                    <span className="ml-auto">⌘K</span>
                </div>
            </DialogContent>
        </Dialog>
    );
}

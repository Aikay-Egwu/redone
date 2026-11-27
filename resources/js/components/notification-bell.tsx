import { router } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

interface NotificationPayload {
    type?: string;
    task_id?: number | null;
    task_title?: string;
    title?: string;
    actor_name?: string;
    excerpt?: string;
    url?: string;
}

interface NotificationItem {
    id: string;
    data: NotificationPayload;
    read_at: string | null;
    created_at: string | null;
}

interface NotificationFeed {
    unread_count: number;
    items: NotificationItem[];
}

const POLL_INTERVAL = 30_000;

function csrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function post(url: string): Promise<void> {
    await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
    });
}

function describe(item: NotificationItem): { title: string; body: string } {
    const data = item.data;

    if (data.type === 'mention') {
        return {
            title: `${data.actor_name ?? 'A teammate'} mentioned you`,
            body: data.excerpt ?? data.task_title ?? '',
        };
    }

    return {
        title: data.title ?? data.task_title ?? 'Notification',
        body: data.task_title ?? '',
    };
}

/**
 * Header bell: polls the notification feed and links mentions straight to
 * the task sheet.
 */
export default function NotificationBell() {
    const [feed, setFeed] = useState<NotificationFeed>({
        unread_count: 0,
        items: [],
    });
    const [open, setOpen] = useState(false);

    const load = useCallback(async () => {
        try {
            const response = await fetch('/notifications', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.ok) {
                setFeed((await response.json()) as NotificationFeed);
            }
        } catch {
            // A transient network failure should not break the header.
        }
    }, []);

    useEffect(() => {
        void load();

        const timer = window.setInterval(() => void load(), POLL_INTERVAL);

        return () => window.clearInterval(timer);
    }, [load]);

    const openItem = async (item: NotificationItem) => {
        setOpen(false);

        if (item.read_at === null) {
            await post(`/notifications/${item.id}/read`);
        }

        router.visit(item.data.url ?? '/tasks');
    };

    const markAllRead = async () => {
        await post('/notifications/read-all');
        await load();
    };

    return (
        <DropdownMenu open={open} onOpenChange={setOpen}>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label={`Notifications${
                        feed.unread_count > 0
                            ? ` (${feed.unread_count} unread)`
                            : ''
                    }`}
                    className="relative inline-flex h-9 w-9 items-center justify-center rounded-md text-muted-foreground hover:bg-muted dark:hover:bg-accent"
                >
                    <Bell className="h-5 w-5" />
                    {feed.unread_count > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[11px] font-semibold text-white">
                            {feed.unread_count > 9 ? '9+' : feed.unread_count}
                        </span>
                    )}
                </button>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                align="end"
                className="w-80 p-0"
                aria-label="Notifications"
            >
                <div className="flex items-center justify-between border-b border-border px-3 py-2">
                    <span className="text-sm font-semibold text-foreground">
                        Notifications
                    </span>
                    {feed.unread_count > 0 && (
                        <button
                            type="button"
                            onClick={() => void markAllRead()}
                            className="text-xs text-primary hover:underline"
                        >
                            Mark all read
                        </button>
                    )}
                </div>

                <ul className="max-h-80 overflow-y-auto">
                    {feed.items.length === 0 ? (
                        <li className="px-3 py-6 text-center text-sm text-muted-foreground">
                            You are all caught up.
                        </li>
                    ) : (
                        feed.items.map((item) => {
                            const { title, body } = describe(item);

                            return (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => void openItem(item)}
                                        className={cn(
                                            'flex w-full flex-col gap-0.5 border-b border-border px-3 py-2.5 text-left last:border-b-0 hover:bg-muted dark:hover:bg-accent',
                                            item.read_at === null &&
                                                'bg-accent/60',
                                        )}
                                    >
                                        <span className="flex items-center gap-2">
                                            {item.read_at === null && (
                                                <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-primary" />
                                            )}
                                            <span className="truncate text-sm font-medium text-foreground">
                                                {title}
                                            </span>
                                        </span>
                                        {body !== '' && (
                                            <span className="line-clamp-2 pl-3.5 text-xs text-muted-foreground">
                                                {body}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            );
                        })
                    )}
                </ul>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

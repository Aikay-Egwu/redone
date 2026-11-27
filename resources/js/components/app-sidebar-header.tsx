import { usePage } from '@inertiajs/react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import NotificationBell from '@/components/notification-bell';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * Sections that never declare their own breadcrumbs still need to say where
 * you are; the first URL segment is enough to name them.
 */
const SECTIONS: Record<string, string> = {
    tasks: 'Tasks',
    completed: 'Completed',
    'my-day': 'My Day',
    organisations: 'Organisations',
    projects: 'Projects',
    teams: 'Teams',
    reports: 'Reports',
    settings: 'Settings',
};

function sectionFor(url: string): BreadcrumbItemType[] {
    const segment = url.split('?')[0].split('/').filter(Boolean)[0];
    const title = segment ? SECTIONS[segment] : undefined;

    return title ? [{ title, href: `/${segment}` }] : [];
}

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { url } = usePage();
    const items = breadcrumbs.length > 0 ? breadcrumbs : sectionFor(url);

    return (
        <header className="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/50 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={items} />
            </div>
            <div className="ml-auto">
                <NotificationBell />
            </div>
        </header>
    );
}

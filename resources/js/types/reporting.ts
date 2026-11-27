/**
 * Shapes returned by `ReportsController` and embedded in the dashboard,
 * project and organisation payloads.
 */

export interface ProgressRollup {
    tasks_total: number;
    tasks_done: number;
    steps_total: number;
    steps_done: number;
    task_percent: number;
    step_percent: number;
    percent: number;
}

export interface WorkloadRow {
    id: number;
    name: string;
    open: number;
    total: number;
}

export interface CalendarFeedItem {
    id: number;
    name: string;
    token: string;
    url: string;
    project_id: number | null;
    team_id: number | null;
    project?: { id: number; name: string } | null;
    team?: { id: number; name: string } | null;
}

export interface WebhookItem {
    id: number;
    organisation_id: number;
    name: string;
    url: string;
    event: string;
    is_active: boolean;
    last_triggered_at: string | null;
    last_status: number | null;
}

export interface AdminOrganisation {
    id: number;
    name: string;
    webhooks: WebhookItem[];
}

export interface ReportsProject {
    id: number;
    name: string;
    status: string;
    organisation?: { id: number; name: string } | null;
    tasks_count: number;
    completed_tasks_count: number;
    progress: ProgressRollup;
}

export interface ReportsTeam {
    id: number;
    name: string;
    project_id: number;
    project?: { id: number; name: string } | null;
    progress: ProgressRollup;
}

export interface ReportsProps {
    projects: ReportsProject[];
    teams: ReportsTeam[];
    workload: WorkloadRow[];
    calendar_feeds: CalendarFeedItem[];
    organisations: AdminOrganisation[];
}

import type { ProgressRollup, WorkloadRow } from './reporting';
import type { TaskPriority, TaskStatus } from './tasks';

/**
 * Shapes returned by `DashboardController`.
 *
 * Keep these in sync with the `Inertia::render('dashboard', …)` payload.
 */

export interface DashboardTaskStats {
    total: number;
    open: number;
    completed: number;
    overdue: number;
    due_today: number;
    completed_this_week: number;
    assigned_to_me: number;
    completion_rate: number;
}

export interface DashboardStats {
    tasks: DashboardTaskStats;
    projects: { total: number };
    teams: { total: number };
    organisations: { total: number };
}

export interface UpcomingTask {
    id: number;
    project_id: number | null;
    title: string;
    priority: TaskPriority;
    status: TaskStatus;
    expected_date: string | null;
    project?: { id: number; name: string } | null;
}

export interface DashboardProject {
    id: number;
    name: string;
    status: string;
    tasks_count: number;
    completed_tasks_count: number;
    progress: ProgressRollup;
}

export interface DashboardOrganisation {
    id: number;
    name: string;
    members_count: number;
    projects_count: number;
}

export interface DashboardProps {
    stats: DashboardStats;
    tasksByStatus: Record<TaskStatus, number>;
    tasksByPriority: Record<TaskPriority, number>;
    projects: DashboardProject[];
    organisations: DashboardOrganisation[];
    upcoming: UpcomingTask[];
    workload: WorkloadRow[];
}

export type TaskPriority = 'low' | 'medium' | 'high' | 'urgent';
export type TaskStatus = 'todo' | 'in_progress' | 'review' | 'done';

export interface UserSummary {
    id: number;
    name: string;
    email: string;
}

export interface TeamSummary {
    id: number;
    project_id: number;
    name: string;
}

export interface ProjectSummary {
    id: number;
    organisation_id: number | null;
    name: string;
    organisation?: { id: number; name: string } | null;
    teams: TeamSummary[];
}

export interface TaskStepItem {
    id: number;
    task_id: number;
    title: string;
    is_completed: boolean;
    sort_order: number;
}

export interface TaskItem {
    id: number;
    created_by: number;
    project_id: number | null;
    team_id: number | null;
    parent_id?: number | null;
    title: string;
    notes: string | null;
    priority: TaskPriority;
    status: TaskStatus;
    position: number;
    expected_date: string | null;
    reminder_at: string | null;
    reminder_sent_at?: string | null;
    completed_at: string | null;
    recurrence_rule: string | null;
    recurrence_parent_id: number | null;
    recurrence_label: string | null;
    is_blocked?: boolean;
    open_blockers_count?: number;
    comments_count?: number;
    attachments_count?: number;
    subtasks_count?: number;
    project?: ProjectSummary | null;
    team?: TeamSummary | null;
    assignees: UserSummary[];
    steps: TaskStepItem[];
}

export interface CommentAttachmentItem {
    id: number;
    name: string;
    mime_type: string | null;
    size: number;
    download_url: string;
}

export interface CommentItem {
    id: number;
    parent_id: number | null;
    body: string;
    created_at: string | null;
    user: UserSummary;
    mentioned_users: UserSummary[];
    attachments: CommentAttachmentItem[];
}

export interface TaskActivityItem {
    id: number;
    action: string;
    field: string | null;
    old_value: string | null;
    new_value: string | null;
    user: UserSummary | null;
    created_at: string | null;
}

export interface TaskAttachmentItem {
    id: number;
    name: string;
    mime_type: string | null;
    size: number;
    created_at: string | null;
    user: UserSummary;
    download_url: string;
}

export interface TaskReference {
    id: number;
    title: string;
    status: TaskStatus;
    priority?: TaskPriority;
}

export interface LinkableTask {
    id: number;
    title: string;
    status: TaskStatus;
}

export interface TaskDetailData {
    task: TaskItem;
    comments: CommentItem[];
    activities: TaskActivityItem[];
    attachments: TaskAttachmentItem[];
    blockers: TaskReference[];
    blocking: TaskReference[];
    subtasks: TaskReference[];
    members: UserSummary[];
    linkable_tasks: LinkableTask[];
}

export interface TaskFilters {
    q?: string;
    project_id?: string | number;
    team_id?: string | number;
    personal_only?: boolean | string;
    assigned?: 'me' | '';
    status?: TaskStatus | 'open' | 'all' | '';
    priority?: TaskPriority | '';
    priorities?: TaskPriority[];
    due?: 'overdue' | 'today' | 'week' | '';
    view?: 'list' | 'board' | 'calendar' | '';
}

export interface SavedViewItem {
    id: number;
    name: string;
    filters: TaskFilters;
}

/**
 * Pre-filled values when the detail sheet opens in create mode.
 */
export interface TaskDraft {
    title: string;
    priority: TaskPriority;
    status?: TaskStatus;
    expected_date?: string;
    recurrence_rule?: string;
    project_id?: number | null;
    team_id?: number | null;
}

export interface MyDaySection {
    count: number;
    tasks: TaskItem[];
}

export interface MyDayProps {
    sections: {
        overdue: MyDaySection;
        today: MyDaySection;
        upcoming: MyDaySection;
        reminders: MyDaySection;
    };
    projects: ProjectSummary[];
}

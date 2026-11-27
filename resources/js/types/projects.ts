export type ProjectStatus =
    | 'planning'
    | 'active'
    | 'on_hold'
    | 'completed'
    | 'archived';

export interface ProjectManageable {
    id: number;
    name: string;
    description: string | null;
    status: ProjectStatus;
    start_date: string | null;
    end_date: string | null;
}

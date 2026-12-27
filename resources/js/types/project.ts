export type ProjectType = 'client' | 'internal' | 'pitch';

export type ProjectStatus = 'planned' | 'active' | 'on_hold' | 'completed' | 'cancelled';

export type DeliveryStatus =
    | 'not_started'
    | 'in_progress'
    | 'delivered'
    | 'accepted'
    | 'rejected';

export type TaskStatus = 'todo' | 'in_progress' | 'done' | 'blocked';

export type TaskPriority = 'low' | 'medium' | 'high' | 'urgent';

export interface ProjectOption<T = string> {
    value: T;
    label: string;
    color: string;
}

export interface ProjectOptions {
    project_types: ProjectOption<ProjectType>[];
    statuses: (ProjectOption<ProjectStatus> & { is_terminal: boolean })[];
    delivery_statuses: ProjectOption<DeliveryStatus>[];
}

export interface Project {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    project_type: ProjectType;
    project_type_label: string;
    project_type_color: string;
    status: ProjectStatus;
    status_label: string;
    status_color: string;
    delivery_status: DeliveryStatus | null;
    delivery_status_label: string | null;
    delivery_status_color: string | null;
    start_date: string | null;
    deadline: string | null;
    project_value: string | null;
    project_cost: string | null;
    currency: string;
    billable: boolean;
    is_active: boolean;
    is_overdue: boolean;
    minutes_logged?: number;
    company: { id: number; uuid: string; name: string } | null;
    lead: { id: number; name: string } | null;
    milestones_count?: number;
    tasks_count?: number;
}

export interface Milestone {
    id: number;
    uuid: string;
    project_id: number;
    name: string;
    description: string | null;
    due_date: string | null;
    completed_at: string | null;
    is_completed: boolean;
    is_billable: boolean;
    amount: string | null;
    sort_order: number;
    is_overdue: boolean;
    tasks?: Task[];
}

export interface Task {
    id: number;
    uuid: string;
    project_id: number;
    milestone_id: number | null;
    title: string;
    description: string | null;
    status: TaskStatus;
    status_label: string;
    status_color: string;
    priority: TaskPriority;
    priority_label: string;
    priority_color: string;
    due_date: string | null;
    completed_at: string | null;
    is_overdue: boolean;
    assignee: { id: number; name: string } | null;
    milestone?: { id: number; uuid: string; name: string } | null;
}

export interface TimeLog {
    id: number;
    uuid: string;
    project_id: number;
    task_id: number | null;
    user_id: number;
    log_date: string;
    minutes: number;
    notes: string | null;
    is_billable: boolean;
    user: { id: number; name: string } | null;
    task?: { id: number; uuid: string; title: string } | null;
    created_at: string;
}

export interface ProjectDetail extends Project {
    notes: string | null;
    created_by: { id: number; name: string } | null;
    created_at: string | null;
    milestones: Milestone[];
    tasks: Task[];
    time_logs: TimeLog[];
}

export interface UserOption {
    id: number;
    name: string;
}

export interface CompanyOption {
    id: number;
    uuid: string;
    name: string;
}
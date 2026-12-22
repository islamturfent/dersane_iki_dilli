export interface ApiResponse<T = unknown> {
  ok: boolean;
  message?: string;
  [key: string]: unknown;
  data?: T;
}

export interface KanbanChecklistItem {
  id: number;
  card_id: number;
  title: string;
  is_done: number;
  position?: number;
}

export interface KanbanComment {
  id: number;
  body: string;
  author: string;
  initials: string;
  avatar_url: string;
  created_at: string;
}

export interface KanbanCard {
  id: number;
  list_id: number;
  board_id: number;
  title: string;
  description: string | null;
  label_text: string | null;
  label_color: string | null;
  cover_color: string | null;
  priority: 'dusuk' | 'normal' | 'yuksek' | 'acil';
  due_date: string | null;
  student_id: number | null;
  assigned_to: number | null;
  is_completed: number;
  assignee_name?: string | null;
  assignee_first?: string | null;
  assignee_last?: string | null;
  assignee_avatar?: string | null;
  student_name?: string | null;
  checklists?: KanbanChecklistItem[];
  comments?: KanbanComment[];
}

export interface KanbanList {
  id: number;
  board_id: number;
  title: string;
  color: string;
  position: number;
}

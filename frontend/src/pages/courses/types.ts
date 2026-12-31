export interface Course {
  id: string;
  title: string;
  description?: string | null;
  is_published: boolean;
  subject?: { id: string; name: string } | null;
  instructor?: { id: string; name: string } | null;
  class_groups: { id: string; name: string }[];
  class_group_ids: string[];
  lessons_count: number;
  completed_count: number;
}

export interface Question {
  text: string;
  options: string[];
  /** Só é enviada a quem gere o curso. */
  correct?: number;
}

export interface Lesson {
  id: string;
  topic?: string | null;
  title: string;
  type: "lesson" | "quiz";
  content?: string | null;
  video_url?: string | null;
  material_url?: string | null;
  duration_minutes?: number | null;
  questions?: Question[] | null;
  pass_score?: number | null;
  max_attempts?: number | null;
  completed: boolean;
  attempts_used: number;
  best_score?: number | null;
}

export interface CourseDetail extends Course {
  lessons: Lesson[];
  can_edit: boolean;
}

export const percent = (done: number, total: number) => (total ? Math.round((done / total) * 100) : 0);

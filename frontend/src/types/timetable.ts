export interface Timetable {
  id: string;
  tenant_id: string;
  class_group_id: string;
  course_offering_id: string;
  teacher_id: string;
  classroom_id: string;
  day_of_week: number; // 1=Segunda ... 7=Domingo
  start_time: string; // HH:mm
  end_time: string; // HH:mm
  effective_from: string;
  effective_until?: string;
  is_recurring: boolean;
  notes?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  class_group?: {
    id: string;
    name: string;
    code: string;
  };
  course_offering?: {
    id: string;
    subject: {
      id: string;
      name: string;
      code: string;
    };
  };
  teacher?: {
    id: string;
    name: string;
    email: string;
  };
  classroom?: {
    id: string;
    name: string;
    code: string;
    capacity: number;
  };
}

export interface TimetablePaginatedResponse {
  data: Timetable[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface TimetableFilters {
  class_group_id?: string;
  teacher_id?: string;
  classroom_id?: string;
  day_of_week?: number;
  per_page?: number;
  page?: number;
}

export interface StoreTimetableRequest {
  class_group_id: string;
  course_offering_id: string;
  teacher_id: string;
  classroom_id: string;
  day_of_week: number;
  start_time: string;
  end_time: string;
  effective_from: string;
  effective_until?: string;
  is_recurring?: boolean;
  notes?: string;
}

export interface UpdateTimetableRequest {
  class_group_id?: string;
  course_offering_id?: string;
  teacher_id?: string;
  classroom_id?: string;
  day_of_week?: number;
  start_time?: string;
  end_time?: string;
  effective_from?: string;
  effective_until?: string;
  is_recurring?: boolean;
  notes?: string;
}

export interface TimetableSlot {
  id: string;
  subject: string;
  teacher: string;
  classroom: string;
  start_time: string;
  end_time: string;
}

export interface DaySchedule {
  day: number;
  name: string;
  slots: TimetableSlot[];
}

export interface ClassGroupSchedule {
  class_group: {
    id: string;
    name: string;
    code: string;
  };
  schedule: Record<number, DaySchedule>;
}

export interface TeacherSchedule {
  teacher: {
    id: string;
    name: string;
    email: string;
  };
  schedule: Record<number, DaySchedule>;
}

export const DAYS_OF_WEEK = [
  { value: 1, label: 'Segunda-feira', short: 'Seg' },
  { value: 2, label: 'Terça-feira', short: 'Ter' },
  { value: 3, label: 'Quarta-feira', short: 'Qua' },
  { value: 4, label: 'Quinta-feira', short: 'Qui' },
  { value: 5, label: 'Sexta-feira', short: 'Sex' },
  { value: 6, label: 'Sábado', short: 'Sáb' },
  { value: 7, label: 'Domingo', short: 'Dom' },
];

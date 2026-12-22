export type AttendanceStatus = 'present' | 'absent' | 'late' | 'justified_absent' | 'excused';

export interface Attendance {
  id: string;
  tenant_id: string;
  academic_enrollment_id: string;
  course_offering_id: string;
  teacher_id: string;
  date: string;
  status: AttendanceStatus;
  justification?: string;
  justified_by?: string;
  justified_at?: string;
  check_in_time?: string;
  check_out_time?: string;
  notes?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  academic_enrollment?: {
    id: string;
    student: {
      id: string;
      name: string;
      email: string;
    };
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
  };
  justified_by_user?: {
    id: string;
    name: string;
  };
}

export interface AttendancePaginatedResponse {
  data: Attendance[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface AttendanceFilters {
  academic_enrollment_id?: string;
  course_offering_id?: string;
  date_from?: string;
  date_to?: string;
  status?: AttendanceStatus | "";
  per_page?: number;
  page?: number;
}

export interface StoreAttendanceRequest {
  academic_enrollment_id: string;
  course_offering_id: string;
  date: string;
  status: AttendanceStatus;
  justification?: string;
  check_in_time?: string;
  check_out_time?: string;
  notes?: string;
}

export interface UpdateAttendanceRequest {
  status?: AttendanceStatus;
  justification?: string;
  check_in_time?: string;
  check_out_time?: string;
  notes?: string;
}

export interface JustifyAttendanceRequest {
  justification: string;
}

export interface AttendanceReportByClassGroup {
  class_group_id: string;
  course_offering_id: string;
  period: {
    from: string;
    to: string;
  };
  students: Array<{
    student: {
      id: string;
      name: string;
      email: string;
    };
    enrollment_id: string;
    total_classes: number;
    present: number;
    absent: number;
    late: number;
    justified_absent: number;
    excused: number;
    attendance_rate: number;
    records: Attendance[];
  }>;
}

export type DisciplineType = 'warning' | 'detention' | 'suspension' | 'expulsion' | 'other';
export type DisciplineSeverity = 'low' | 'medium' | 'high' | 'critical';

export interface AttendanceDiscipline {
  id: string;
  tenant_id: string;
  student_id: string;
  reported_by: string;
  date: string;
  type: DisciplineType;
  severity: DisciplineSeverity;
  description: string;
  location?: string;
  witnesses?: string[];
  action_taken?: string;
  action_date?: string;
  resolved_by?: string;
  resolved_at?: string;
  notes?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  student?: {
    id: string;
    name: string;
    email: string;
  };
  reported_by_user?: {
    id: string;
    name: string;
  };
  resolved_by_user?: {
    id: string;
    name: string;
  };
}

export interface AttendanceDisciplinePaginatedResponse {
  data: AttendanceDiscipline[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface AttendanceDisciplineFilters {
  student_id?: string;
  type?: DisciplineType | "";
  severity?: DisciplineSeverity | "";
  date_from?: string;
  date_to?: string;
  resolved?: boolean;
  per_page?: number;
  page?: number;
}

export interface StoreAttendanceDisciplineRequest {
  student_id: string;
  date: string;
  type: DisciplineType;
  severity: DisciplineSeverity;
  description: string;
  location?: string;
  witnesses?: string[];
  action_taken?: string;
  action_date?: string;
  notes?: string;
}

export interface UpdateAttendanceDisciplineRequest {
  type?: DisciplineType;
  severity?: DisciplineSeverity;
  description?: string;
  location?: string;
  witnesses?: string[];
  action_taken?: string;
  action_date?: string;
  notes?: string;
}

export interface ResolveDisciplineRequest {
  action_taken: string;
  notes?: string;
}

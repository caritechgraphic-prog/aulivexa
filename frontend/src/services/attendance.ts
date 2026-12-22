import api from "./api";
import type {
  Attendance,
  AttendancePaginatedResponse,
  AttendanceFilters,
  StoreAttendanceRequest,
  UpdateAttendanceRequest,
  JustifyAttendanceRequest,
  AttendanceReportByClassGroup,
  AttendanceDiscipline,
  AttendanceDisciplinePaginatedResponse,
  AttendanceDisciplineFilters,
  StoreAttendanceDisciplineRequest,
  UpdateAttendanceDisciplineRequest,
  ResolveDisciplineRequest,
} from "@/types/attendance";

export const attendanceService = {
  // Attendance
  async getAll(filters?: AttendanceFilters): Promise<AttendancePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/attendances?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Attendance> {
    const response = await api.get(`/v1/attendances/${id}`);
    return response.data;
  },

  async create(data: StoreAttendanceRequest): Promise<Attendance> {
    const response = await api.post("/v1/attendances", data);
    return response.data;
  },

  async update(id: string, data: UpdateAttendanceRequest): Promise<Attendance> {
    const response = await api.put(`/v1/attendances/${id}`, data);
    return response.data;
  },

  async justify(id: string, data: JustifyAttendanceRequest): Promise<Attendance> {
    const response = await api.post(`/v1/attendances/${id}/justify`, data);
    return response.data;
  },

  async delete(id: string): Promise<void> {
    await api.delete(`/v1/attendances/${id}`);
  },

  async getReportByClassGroup(
    classGroupId: string,
    courseOfferingId: string,
    dateFrom: string,
    dateTo: string
  ): Promise<AttendanceReportByClassGroup> {
    const params = new URLSearchParams({
      class_group_id: classGroupId,
      course_offering_id: courseOfferingId,
      date_from: dateFrom,
      date_to: dateTo,
    });
    const response = await api.get(`/v1/attendances/report/class-group?${params.toString()}`);
    return response.data;
  },

  // Attendance Discipline
  async getDisciplines(filters?: AttendanceDisciplineFilters): Promise<AttendanceDisciplinePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/attendance-disciplines?${params.toString()}`);
    return response.data;
  },

  async getDisciplineById(id: string): Promise<AttendanceDiscipline> {
    const response = await api.get(`/v1/attendance-disciplines/${id}`);
    return response.data;
  },

  async createDiscipline(data: StoreAttendanceDisciplineRequest): Promise<AttendanceDiscipline> {
    const response = await api.post("/v1/attendance-disciplines", data);
    return response.data;
  },

  async updateDiscipline(id: string, data: UpdateAttendanceDisciplineRequest): Promise<AttendanceDiscipline> {
    const response = await api.put(`/v1/attendance-disciplines/${id}`, data);
    return response.data;
  },

  async resolveDiscipline(id: string, data: ResolveDisciplineRequest): Promise<AttendanceDiscipline> {
    const response = await api.post(`/v1/attendance-disciplines/${id}/resolve`, data);
    return response.data;
  },

  async deleteDiscipline(id: string): Promise<void> {
    await api.delete(`/v1/attendance-disciplines/${id}`);
  },
};

export default attendanceService;

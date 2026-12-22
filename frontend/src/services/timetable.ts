import api from "./api";
import type {
  Timetable,
  TimetablePaginatedResponse,
  TimetableFilters,
  StoreTimetableRequest,
  UpdateTimetableRequest,
  ClassGroupSchedule,
  TeacherSchedule,
} from "@/types/timetable";

export const timetableService = {
  async getAll(filters?: TimetableFilters): Promise<TimetablePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/timetables?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Timetable> {
    const response = await api.get(`/v1/timetables/${id}`);
    return response.data;
  },

  async create(data: StoreTimetableRequest): Promise<Timetable> {
    const response = await api.post("/v1/timetables", data);
    return response.data;
  },

  async update(id: string, data: UpdateTimetableRequest): Promise<Timetable> {
    const response = await api.put(`/v1/timetables/${id}`, data);
    return response.data;
  },

  async delete(id: string): Promise<void> {
    await api.delete(`/v1/timetables/${id}`);
  },

  async getByClassGroup(classGroupId: string): Promise<ClassGroupSchedule> {
    const response = await api.get(`/v1/timetables/class-group/${classGroupId}`);
    return response.data;
  },

  async getByTeacher(teacherId: string): Promise<TeacherSchedule> {
    const response = await api.get(`/v1/timetables/teacher/${teacherId}`);
    return response.data;
  },
};

export default timetableService;

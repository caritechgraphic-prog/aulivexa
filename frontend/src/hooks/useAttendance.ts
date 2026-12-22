import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { attendanceService } from "@/services/attendance";
import type {
  AttendanceFilters,
  StoreAttendanceRequest,
  UpdateAttendanceRequest,
  JustifyAttendanceRequest,
  AttendanceDisciplineFilters,
  StoreAttendanceDisciplineRequest,
  UpdateAttendanceDisciplineRequest,
  ResolveDisciplineRequest,
} from "@/types/attendance";

// Attendance hooks
export function useAttendances(filters?: AttendanceFilters) {
  return useQuery({
    queryKey: ["attendances", filters],
    queryFn: () => attendanceService.getAll(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useAttendance(id: string) {
  return useQuery({
    queryKey: ["attendance", id],
    queryFn: () => attendanceService.getById(id),
    enabled: !!id,
  });
}

export function useCreateAttendance() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: StoreAttendanceRequest) => attendanceService.create(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["attendances"] });
    },
  });
}

export function useUpdateAttendance() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: UpdateAttendanceRequest }) =>
      attendanceService.update(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["attendances"] });
      queryClient.invalidateQueries({ queryKey: ["attendance", id] });
    },
  });
}

export function useJustifyAttendance() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: JustifyAttendanceRequest }) =>
      attendanceService.justify(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["attendances"] });
      queryClient.invalidateQueries({ queryKey: ["attendance", id] });
    },
  });
}

export function useDeleteAttendance() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => attendanceService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["attendances"] });
    },
  });
}

export function useAttendanceReportByClassGroup(
  classGroupId: string,
  courseOfferingId: string,
  dateFrom: string,
  dateTo: string
) {
  return useQuery({
    queryKey: ["attendance-report", classGroupId, courseOfferingId, dateFrom, dateTo],
    queryFn: () =>
      attendanceService.getReportByClassGroup(classGroupId, courseOfferingId, dateFrom, dateTo),
    enabled: !!classGroupId && !!courseOfferingId && !!dateFrom && !!dateTo,
  });
}

// Attendance Discipline hooks
export function useAttendanceDisciplines(filters?: AttendanceDisciplineFilters) {
  return useQuery({
    queryKey: ["attendance-disciplines", filters],
    queryFn: () => attendanceService.getDisciplines(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useAttendanceDiscipline(id: string) {
  return useQuery({
    queryKey: ["attendance-discipline", id],
    queryFn: () => attendanceService.getDisciplineById(id),
    enabled: !!id,
  });
}

export function useCreateAttendanceDiscipline() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: StoreAttendanceDisciplineRequest) =>
      attendanceService.createDiscipline(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["attendance-disciplines"] });
    },
  });
}

export function useUpdateAttendanceDiscipline() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: UpdateAttendanceDisciplineRequest }) =>
      attendanceService.updateDiscipline(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["attendance-disciplines"] });
      queryClient.invalidateQueries({ queryKey: ["attendance-discipline", id] });
    },
  });
}

export function useResolveAttendanceDiscipline() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: ResolveDisciplineRequest }) =>
      attendanceService.resolveDiscipline(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["attendance-disciplines"] });
      queryClient.invalidateQueries({ queryKey: ["attendance-discipline", id] });
    },
  });
}

export function useDeleteAttendanceDiscipline() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => attendanceService.deleteDiscipline(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["attendance-disciplines"] });
    },
  });
}

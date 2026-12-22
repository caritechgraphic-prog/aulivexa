import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { timetableService } from "@/services/timetable";
import type {
  TimetableFilters,
  StoreTimetableRequest,
  UpdateTimetableRequest,
} from "@/types/timetable";

export function useTimetables(filters?: TimetableFilters) {
  return useQuery({
    queryKey: ["timetables", filters],
    queryFn: () => timetableService.getAll(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useTimetable(id: string) {
  return useQuery({
    queryKey: ["timetable", id],
    queryFn: () => timetableService.getById(id),
    enabled: !!id,
  });
}

export function useCreateTimetable() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: StoreTimetableRequest) => timetableService.create(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["timetables"] });
    },
  });
}

export function useUpdateTimetable() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: UpdateTimetableRequest }) =>
      timetableService.update(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["timetables"] });
      queryClient.invalidateQueries({ queryKey: ["timetable", id] });
    },
  });
}

export function useDeleteTimetable() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => timetableService.delete(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["timetables"] });
    },
  });
}

export function useClassGroupSchedule(classGroupId: string) {
  return useQuery({
    queryKey: ["class-group-schedule", classGroupId],
    queryFn: () => timetableService.getByClassGroup(classGroupId),
    enabled: !!classGroupId,
  });
}

export function useTeacherSchedule(teacherId: string) {
  return useQuery({
    queryKey: ["teacher-schedule", teacherId],
    queryFn: () => timetableService.getByTeacher(teacherId),
    enabled: !!teacherId,
  });
}

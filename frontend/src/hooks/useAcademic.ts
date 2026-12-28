 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { PaginatedResponse } from "@/types/core";
 
 export interface EducationLevel {
   id: string;
   name: string;
   code: string;
   description?: string;
   order: number;
   is_active: boolean;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface AcademicProgram {
   id: string;
   name: string;
   code: string;
   description?: string;
   education_level_id: string;
   education_level?: EducationLevel;
   duration_years: number;
   is_active: boolean;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface Subject {
   id: string;
   name: string;
   code: string;
   description?: string;
   education_level_id?: string;
   program_id?: string;
   credits: number;
   weekly_hours: number;
   is_core: boolean;
   is_active: boolean;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface ClassGroup {
   id: string;
   name: string;
   code: string;
   academic_year_id: string;
   academic_program_id?: string;
   education_level_id?: string;
   main_teacher_id?: string;
   capacity: number;
   room?: string;
   schedule?: Record<string, unknown>;
   is_active: boolean;
   tenant_id: string;
   branch_id?: string;
   created_at: string;
   updated_at: string;
   academic_year?: { id: string; name: string };
   academic_program?: { id: string; name: string };
   main_teacher?: { id: string; name: string };
   students_count?: number;
 }
 
 export interface Classroom {
   id: string;
   name: string;
   code: string;
   capacity: number;
   building?: string;
   floor?: string;
   room_type: 'classroom' | 'lab' | 'auditorium' | 'gym' | 'library' | 'other';
   equipment?: string[];
   is_active: boolean;
   tenant_id: string;
   branch_id?: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface AcademicPeriod {
   id: string;
   name: string;
   code: string;
   academic_year_id: string;
   start_date: string;
   end_date: string;
   is_current: boolean;
   type: 'semester' | 'trimester' | 'quarter' | 'monthly' | 'custom';
   order: number;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 // Education Levels
 export function useEducationLevels() {
   return useQuery<EducationLevel[]>({
     queryKey: ['education-levels'],
     queryFn: async () => {
       const response = await api.get('/v1/education-levels');
       return response.data;
     },
   });
 }
 
 export function useCreateEducationLevel() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<EducationLevel>) => {
       const response = await api.post('/v1/education-levels', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['education-levels'] }),
   });
 }
 
 // Academic Programs
 export function useAcademicPrograms(params?: { education_level_id?: string }) {
   return useQuery<AcademicProgram[]>({
     queryKey: ['academic-programs', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.education_level_id) searchParams.append('education_level_id', params.education_level_id);
       const response = await api.get(`/v1/academic-programs?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useCreateAcademicProgram() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<AcademicProgram>) => {
       const response = await api.post('/v1/academic-programs', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['academic-programs'] }),
   });
 }
 
 // Subjects
 export function useSubjects(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   education_level_id?: string;
   program_id?: string;
   is_active?: boolean;
 }) {
   return useQuery<PaginatedResponse<Subject>>({
     queryKey: ['subjects', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.education_level_id) searchParams.append('education_level_id', params.education_level_id);
       if (params?.program_id) searchParams.append('program_id', params.program_id);
       if (params?.is_active !== undefined) searchParams.append('is_active', params.is_active.toString());
       const response = await api.get(`/v1/subjects?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useCreateSubject() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<Subject>) => {
       const response = await api.post('/v1/subjects', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['subjects'] }),
   });
 }
 
 // Class Groups
 export function useClassGroups(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   academic_year_id?: string;
   academic_program_id?: string;
   is_active?: boolean;
 }) {
   return useQuery<PaginatedResponse<ClassGroup>>({
     queryKey: ['class-groups', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.academic_year_id) searchParams.append('academic_year_id', params.academic_year_id);
       if (params?.academic_program_id) searchParams.append('academic_program_id', params.academic_program_id);
       if (params?.is_active !== undefined) searchParams.append('is_active', params.is_active.toString());
       const response = await api.get(`/v1/class-groups?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useClassGroup(id: string) {
   return useQuery<ClassGroup>({
     queryKey: ['class-group', id],
     queryFn: async () => {
       const response = await api.get(`/v1/class-groups/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateClassGroup() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<ClassGroup>) => {
       const response = await api.post('/v1/class-groups', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['class-groups'] }),
   });
 }
 
 export function useUpdateClassGroup() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<ClassGroup> }) => {
       const response = await api.put(`/v1/class-groups/${id}`, data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['class-groups'] }),
   });
 }
 
 // Classrooms
 export function useClassrooms(params?: { branch_id?: string; is_active?: boolean }) {
   return useQuery<Classroom[]>({
     queryKey: ['classrooms', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.branch_id) searchParams.append('branch_id', params.branch_id);
       if (params?.is_active !== undefined) searchParams.append('is_active', params.is_active.toString());
       const response = await api.get(`/v1/classrooms?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 // Academic Periods
 export function useAcademicPeriods(params?: { academic_year_id?: string; is_current?: boolean }) {
   return useQuery<AcademicPeriod[]>({
     queryKey: ['academic-periods', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.academic_year_id) searchParams.append('academic_year_id', params.academic_year_id);
       if (params?.is_current !== undefined) searchParams.append('is_current', params.is_current.toString());
       const response = await api.get(`/v1/academic-periods?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useCurrentAcademicPeriod() {
   return useQuery<AcademicPeriod | null>({
     queryKey: ['current-academic-period'],
     queryFn: async () => {
       const response = await api.get('/v1/academic-periods/current');
       return response.data;
     },
   });
 }
 
 // Course Offerings
 export function useCourseOfferings(params?: {
   class_group_id?: string;
   subject_id?: string;
   teacher_id?: string;
   academic_period_id?: string;
 }) {
   return useQuery<PaginatedResponse<unknown>>({
     queryKey: ['course-offerings', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.class_group_id) searchParams.append('class_group_id', params.class_group_id);
       if (params?.subject_id) searchParams.append('subject_id', params.subject_id);
       if (params?.teacher_id) searchParams.append('teacher_id', params.teacher_id);
       if (params?.academic_period_id) searchParams.append('academic_period_id', params.academic_period_id);
       const response = await api.get(`/v1/course-offerings?${searchParams.toString()}`);
       return response.data;
     },
   });
 }

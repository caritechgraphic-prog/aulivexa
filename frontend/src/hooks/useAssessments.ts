 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { PaginatedResponse } from "@/types/core";
 
 export interface Assessment {
   id: string;
   name: string;
   description?: string;
   type: 'test' | 'exam' | 'assignment' | 'project' | 'oral' | 'practical' | 'participation';
   academic_period_id: string;
   subject_id: string;
   class_group_id: string;
   teacher_id: string;
   max_score: number;
   weight: number;
   assessment_date: string;
   is_published: boolean;
   tenant_id: string;
   created_at: string;
   updated_at: string;
   subject?: { id: string; name: string; code: string };
   class_group?: { id: string; name: string };
   academic_period?: { id: string; name: string };
 }
 
 export interface Grade {
   id: string;
   assessment_id: string;
   student_id: string;
   student?: { id: string; name: string };
   score: number;
   graded_at: string;
   graded_by: string;
   comments?: string;
   is_final: boolean;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface AssessmentCriterion {
   id: string;
   assessment_id: string;
   name: string;
   description?: string;
   max_score: number;
   weight: number;
   order: number;
 }
 
 export interface GradeScale {
   id: string;
   name: string;
   description?: string;
   min_score: number;
   max_score: number;
   letter_grade: string;
   grade_point: number;
   color?: string;
   tenant_id: string;
   is_default: boolean;
 }
 
 export function useAssessments(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   subject_id?: string;
   class_group_id?: string;
   academic_period_id?: string;
   type?: string;
 }) {
   return useQuery<PaginatedResponse<Assessment>>({
     queryKey: ['assessments', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.subject_id) searchParams.append('subject_id', params.subject_id);
       if (params?.class_group_id) searchParams.append('class_group_id', params.class_group_id);
       if (params?.academic_period_id) searchParams.append('academic_period_id', params.academic_period_id);
       if (params?.type) searchParams.append('type', params.type);
       const response = await api.get(`/v1/assessments?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useAssessment(id: string) {
   return useQuery<Assessment>({
     queryKey: ['assessment', id],
     queryFn: async () => {
       const response = await api.get(`/v1/assessments/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateAssessment() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<Assessment>) => {
       const response = await api.post('/v1/assessments', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['assessments'] }),
   });
 }
 
 export function useUpdateAssessment() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<Assessment> }) => {
       const response = await api.put(`/v1/assessments/${id}`, data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['assessments'] }),
   });
 }
 
 export function useDeleteAssessment() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (id: string) => {
       await api.delete(`/v1/assessments/${id}`);
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['assessments'] }),
   });
 }
 
 // Grades
 export function useGrades(params?: {
   assessment_id?: string;
   student_id?: string;
   class_group_id?: string;
   subject_id?: string;
 }) {
   return useQuery<Grade[]>({
     queryKey: ['grades', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.assessment_id) searchParams.append('assessment_id', params.assessment_id);
       if (params?.student_id) searchParams.append('student_id', params.student_id);
       if (params?.class_group_id) searchParams.append('class_group_id', params.class_group_id);
       if (params?.subject_id) searchParams.append('subject_id', params.subject_id);
       const response = await api.get(`/v1/grades?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useCreateGrade() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<Grade>) => {
       const response = await api.post('/v1/grades', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['grades'] }),
   });
 }
 
 export function useBulkCreateGrades() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: { assessment_id: string; grades: Partial<Grade>[] }) => {
       const response = await api.post('/v1/grades/bulk', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['grades'] }),
   });
 }
 
 // Grade Scales
 export function useGradeScales() {
   return useQuery<GradeScale[]>({
     queryKey: ['grade-scales'],
     queryFn: async () => {
       const response = await api.get('/v1/grade-scales');
       return response.data;
     },
   });
 }

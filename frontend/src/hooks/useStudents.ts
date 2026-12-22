 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { Student, PaginatedResponse } from "@/types/core";
 
 export interface StudentFormData {
   name: string;
   email: string;
   phone?: string;
   birth_date?: string;
   gender?: 'M' | 'F' | 'O';
   document_type?: string;
   document_number?: string;
   address?: string;
   guardian_name?: string;
   guardian_email?: string;
   guardian_phone?: string;
   class_group_id?: string;
   academic_year_id?: string;
 }
 
 export function useStudents(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   class_group_id?: string;
   academic_year_id?: string;
   status?: string;
 }) {
   return useQuery<PaginatedResponse<Student>>({
     queryKey: ['students', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.class_group_id) searchParams.append('class_group_id', params.class_group_id);
       if (params?.academic_year_id) searchParams.append('academic_year_id', params.academic_year_id);
       if (params?.status) searchParams.append('status', params.status);
       
       const response = await api.get(`/v1/students?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useStudent(id: string) {
   return useQuery<Student>({
     queryKey: ['student', id],
     queryFn: async () => {
       const response = await api.get(`/v1/students/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateStudent() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async (data: StudentFormData) => {
       const response = await api.post('/v1/students', data);
       return response.data;
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['students'] });
     },
   });
 }
 
 export function useUpdateStudent() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<StudentFormData> }) => {
       const response = await api.put(`/v1/students/${id}`, data);
       return response.data;
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['students'] });
     },
   });
 }
 
 export function useDeleteStudent() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async (id: string) => {
       await api.delete(`/v1/students/${id}`);
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['students'] });
     },
   });
 }
 
 export function useEnrollStudent() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async ({ studentId, classGroupId, academicYearId }: { 
       studentId: string; 
       classGroupId: string; 
       academicYearId: string;
     }) => {
       const response = await api.post(`/v1/students/${studentId}/enroll`, {
         class_group_id: classGroupId,
         academic_year_id: academicYearId,
       });
       return response.data;
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['students'] });
     },
   });
 }

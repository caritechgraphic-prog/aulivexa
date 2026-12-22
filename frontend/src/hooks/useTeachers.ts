 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { PaginatedResponse } from "@/types/core";
 
 export interface Teacher {
   id: string;
   user_id: string;
   employee_number: string;
   hire_date: string;
   qualification: string;
   specialization: string;
   department?: string;
   status: 'active' | 'inactive' | 'on_leave' | 'terminated';
   user: {
     id: string;
     name: string;
     email: string;
     phone?: string;
     avatar?: string;
   };
   tenant_id: string;
   branch_id?: string;
   created_at: string;
   updated_at: string;
 }
 
 export interface TeacherFormData {
   name: string;
   email: string;
   phone?: string;
   birth_date?: string;
   gender?: 'M' | 'F' | 'O';
   document_type?: string;
   document_number?: string;
   address?: string;
   employee_number: string;
   hire_date: string;
   qualification: string;
   specialization: string;
   department?: string;
   subjects?: string[];
   class_groups?: string[];
 }
 
 export function useTeachers(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   department?: string;
   status?: string;
 }) {
   return useQuery<PaginatedResponse<Teacher>>({
     queryKey: ['teachers', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.department) searchParams.append('department', params.department);
       if (params?.status) searchParams.append('status', params.status);
       
       const response = await api.get(`/v1/teachers?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useTeacher(id: string) {
   return useQuery<Teacher>({
     queryKey: ['teacher', id],
     queryFn: async () => {
       const response = await api.get(`/v1/teachers/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateTeacher() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async (data: TeacherFormData) => {
       const response = await api.post('/v1/teachers', data);
       return response.data;
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['teachers'] });
     },
   });
 }
 
 export function useUpdateTeacher() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<TeacherFormData> }) => {
       const response = await api.put(`/v1/teachers/${id}`, data);
       return response.data;
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['teachers'] });
     },
   });
 }
 
 export function useDeleteTeacher() {
   const queryClient = useQueryClient();
   
   return useMutation({
     mutationFn: async (id: string) => {
       await api.delete(`/v1/teachers/${id}`);
     },
     onSuccess: () => {
       queryClient.invalidateQueries({ queryKey: ['teachers'] });
     },
   });
 }

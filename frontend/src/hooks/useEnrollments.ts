 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { PaginatedResponse } from "@/types/core";
 
 export interface Enrollment {
   id: string;
   student_id: string;
   student?: { id: string; name: string; email: string };
   class_group_id: string;
   class_group?: { id: string; name: string; code: string };
   academic_year_id: string;
   academic_year?: { id: string; name: string };
   enrollment_date: string;
   status: 'active' | 'inactive' | 'transferred' | 'graduated' | 'dropped' | 'suspended';
   enrollment_type: 'new' | 'returning' | 'transfer' | 're-enrollment';
   previous_school?: string;
   notes?: string;
   tenant_id: string;
   created_at: string;
   updated_at: string;
 }
 
 export function useEnrollments(params?: {
   page?: number;
   per_page?: number;
   search?: string;
   student_id?: string;
   class_group_id?: string;
   academic_year_id?: string;
   status?: string;
 }) {
   return useQuery<PaginatedResponse<Enrollment>>({
     queryKey: ['enrollments', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.search) searchParams.append('search', params.search);
       if (params?.student_id) searchParams.append('student_id', params.student_id);
       if (params?.class_group_id) searchParams.append('class_group_id', params.class_group_id);
       if (params?.academic_year_id) searchParams.append('academic_year_id', params.academic_year_id);
       if (params?.status) searchParams.append('status', params.status);
       const response = await api.get(`/v1/enrollments?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useEnrollment(id: string) {
   return useQuery<Enrollment>({
     queryKey: ['enrollment', id],
     queryFn: async () => {
       const response = await api.get(`/v1/enrollments/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateEnrollment() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<Enrollment>) => {
       const response = await api.post('/v1/enrollments', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['enrollments'] }),
   });
 }
 
 export function useUpdateEnrollment() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<Enrollment> }) => {
       const response = await api.put(`/v1/enrollments/${id}`, data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['enrollments'] }),
   });
 }
 
 export function useTransferStudent() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ enrollmentId, newClassGroupId, reason }: { 
       enrollmentId: string; 
       newClassGroupId: string; 
       reason: string;
     }) => {
       const response = await api.post(`/v1/enrollments/${enrollmentId}/transfer`, {
         new_class_group_id: newClassGroupId,
         reason,
       });
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['enrollments'] }),
   });
 }
 
 export function useDropStudent() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ enrollmentId, reason }: { enrollmentId: string; reason: string }) => {
       const response = await api.post(`/v1/enrollments/${enrollmentId}/drop`, { reason });
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['enrollments'] }),
   });
 }
 
 export function useReEnrollStudent() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ enrollmentId, classGroupId, academicYearId }: { 
       enrollmentId: string; 
       classGroupId: string; 
       academicYearId: string;
     }) => {
       const response = await api.post(`/v1/enrollments/${enrollmentId}/reenroll`, {
         class_group_id: classGroupId,
         academic_year_id: academicYearId,
       });
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['enrollments'] }),
   });
 }

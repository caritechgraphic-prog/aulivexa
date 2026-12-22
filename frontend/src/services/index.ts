import api from './api';
export { api };
export { default as attendanceService } from './attendance';
export { default as communicationService } from './communication';
export { default as subscriptionsService } from './subscriptions';
export { default as timetableService } from './timetable';

// Core API services
export const coreService = {
  // Institutions
  getInstitutions: (params?: any) => api.get('/v1/institutions', { params }),
  getInstitution: (id: string) => api.get(`/v1/institutions/${id}`),
  createInstitution: (data: any) => api.post('/v1/institutions', data),
  updateInstitution: (id: string, data: any) => api.put(`/v1/institutions/${id}`, data),
  deleteInstitution: (id: string) => api.delete(`/v1/institutions/${id}`),
  activateInstitution: (id: string) => api.post(`/v1/institutions/${id}/activate`),
  suspendInstitution: (id: string) => api.post(`/v1/institutions/${id}/suspend`),

  // Academic Years
  getAcademicYears: (params?: any) => api.get('/v1/academic-years', { params }),
  getAcademicYear: (id: string) => api.get(`/v1/academic-years/${id}`),
  createAcademicYear: (data: any) => api.post('/v1/academic-years', data),
  updateAcademicYear: (id: string, data: any) => api.put(`/v1/academic-years/${id}`, data),
  deleteAcademicYear: (id: string) => api.delete(`/v1/academic-years/${id}`),

  // Branches
  getBranches: (params?: any) => api.get('/v1/branches', { params }),
  getBranch: (id: string) => api.get(`/v1/branches/${id}`),
  createBranch: (data: any) => api.post('/v1/branches', data),
  updateBranch: (id: string, data: any) => api.put(`/v1/branches/${id}`, data),
  deleteBranch: (id: string) => api.delete(`/v1/branches/${id}`),

  // Tenant Settings
  getSettings: (params?: any) => api.get('/v1/settings', { params }),
  getSetting: (key: string) => api.get(`/v1/settings/${key}`),
  updateSetting: (key: string, data: any) => api.put(`/v1/settings/${key}`, data),
};
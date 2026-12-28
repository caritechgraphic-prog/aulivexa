import { Navigate, Route, Routes } from "react-router-dom";
import { ProtectedRoute } from "@/components/auth/ProtectedRoute";
import { SuperAdminRoute } from "@/components/auth/SuperAdminRoute";
import { AuthProvider } from "@/contexts/AuthContext";
import { Layout } from "@/layouts/Layout";
import { AcademicPage } from "@/pages/academic/AcademicPage";
import { AssessmentsPage } from "@/pages/assessments/AssessmentsPage";
import { AttendanceDisciplinesPage } from "@/pages/attendance/AttendanceDisciplinesPage";
import { AttendancesPage } from "@/pages/attendance/AttendancesPage";
import { LoginPage } from "@/pages/auth/LoginPage";
import { AccountPage, ForgotPasswordPage, ResetPasswordPage } from "@/pages/auth/PasswordPages";
import { AnnouncementsPage } from "@/pages/communication/AnnouncementsPage";
import { MessagesPage } from "@/pages/communication/MessagesPage";
import { NotificationsPage } from "@/pages/communication/NotificationsPage";
import { DashboardPage } from "@/pages/DashboardPage";
import { EnrollmentsPage } from "@/pages/enrollments/EnrollmentsPage";
import { FinancePage } from "@/pages/finance/FinancePage";
import { InstitutionFormPage } from "@/pages/institutions/InstitutionFormPage";
import { InstitutionsPage } from "@/pages/institutions/InstitutionsPage";
import { StudentsPage } from "@/pages/students/StudentsPage";
import { InvoicesPage } from "@/pages/subscriptions/InvoicesPage";
import { ManagePlansPage } from "@/pages/subscriptions/ManagePlansPage";
import { PlansPage } from "@/pages/subscriptions/PlansPage";
import { SubscriptionsPage } from "@/pages/subscriptions/SubscriptionsPage";
import { TeachersPage } from "@/pages/teachers/TeachersPage";
import { TimetablesPage } from "@/pages/timetables/TimetablesPage";
import { UsersPage } from "@/pages/users/UsersPage";

function App() {
  return (
    <AuthProvider>
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="/reset-password" element={<ResetPasswordPage />} />
        <Route path="/plans" element={<PlansPage />} />

        <Route element={<ProtectedRoute />}>
          <Route element={<Layout />}>
            <Route path="/" element={<Navigate to="/dashboard" replace />} />
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/account" element={<AccountPage />} />
            <Route path="/students" element={<StudentsPage />} />
            <Route path="/enrollments" element={<EnrollmentsPage />} />
            <Route path="/teachers" element={<TeachersPage />} />
            <Route path="/academic" element={<AcademicPage />} />
            <Route path="/assessments" element={<AssessmentsPage />} />
            <Route path="/finance" element={<FinancePage />} />
            <Route path="/attendances" element={<AttendancesPage />} />
            <Route path="/attendance-disciplines" element={<AttendanceDisciplinesPage />} />
            <Route path="/timetables" element={<TimetablesPage />} />
            <Route path="/notifications" element={<NotificationsPage />} />
            <Route path="/messages" element={<MessagesPage />} />
            <Route path="/announcements" element={<AnnouncementsPage />} />
            <Route path="/users" element={<UsersPage />} />
            <Route path="/subscription" element={<SubscriptionsPage />} />
            <Route path="/invoices" element={<InvoicesPage />} />

            <Route element={<SuperAdminRoute />}>
              <Route path="/institutions" element={<InstitutionsPage />} />
              <Route path="/institutions/new" element={<InstitutionFormPage />} />
              <Route path="/institutions/:id/edit" element={<InstitutionFormPage />} />
              <Route path="/subscriptions" element={<SubscriptionsPage />} />
              <Route path="/plans/manage" element={<ManagePlansPage />} />
            </Route>
          </Route>
        </Route>

        <Route path="*" element={<Navigate to="/dashboard" replace />} />
      </Routes>
    </AuthProvider>
  );
}

export default App;

import { Routes, Route, Navigate } from "react-router-dom";
import { AuthProvider } from "@/contexts/AuthContext";
import { Layout } from "@/layouts/Layout";
import { LoginPage } from "@/pages/auth/LoginPage";
import { DashboardPage } from "@/pages/DashboardPage";
import { InstitutionsPage } from "@/pages/institutions/InstitutionsPage";
import { InstitutionFormPage } from "@/pages/institutions/InstitutionFormPage";
import { AttendancesPage } from "@/pages/attendance/AttendancesPage";
import { AttendanceDisciplinesPage } from "@/pages/attendance/AttendanceDisciplinesPage";
import { TimetablesPage } from "@/pages/timetables/TimetablesPage";
import { NotificationsPage } from "@/pages/communication/NotificationsPage";
import { MessagesPage } from "@/pages/communication/MessagesPage";
import { AnnouncementsPage } from "@/pages/communication/AnnouncementsPage";
import { PlansPage } from "@/pages/subscriptions/PlansPage";
import { SubscriptionsPage } from "@/pages/subscriptions/SubscriptionsPage";
import { InvoicesPage } from "@/pages/subscriptions/InvoicesPage";
import { StudentsPage } from "@/pages/students/StudentsPage";
import { TeachersPage } from "@/pages/teachers/TeachersPage";
import { FinancePage } from "@/pages/finance/FinancePage";
import { ProtectedRoute } from "@/components/auth/ProtectedRoute";
import { SuperAdminRoute } from "@/components/auth/SuperAdminRoute";

function App() {
  return (
    <AuthProvider>
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/plans" element={<PlansPage />} />

        <Route element={<ProtectedRoute />}>
          <Route element={<Layout />}>
            <Route path="/" element={<Navigate to="/dashboard" replace />} />
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/students" element={<StudentsPage />} />
            <Route path="/teachers" element={<TeachersPage />} />
            <Route path="/finance" element={<FinancePage />} />
            <Route path="/attendances" element={<AttendancesPage />} />
            <Route path="/attendance-disciplines" element={<AttendanceDisciplinesPage />} />
            <Route path="/timetables" element={<TimetablesPage />} />
            <Route path="/notifications" element={<NotificationsPage />} />
            <Route path="/messages" element={<MessagesPage />} />
            <Route path="/announcements" element={<AnnouncementsPage />} />
            <Route path="/subscription" element={<SubscriptionsPage />} />
            <Route path="/invoices" element={<InvoicesPage />} />

            <Route element={<SuperAdminRoute />}>
              <Route path="/institutions" element={<InstitutionsPage />} />
              <Route path="/institutions/new" element={<InstitutionFormPage />} />
              <Route path="/institutions/:id/edit" element={<InstitutionFormPage />} />
              <Route path="/subscriptions" element={<SubscriptionsPage />} />
            </Route>
          </Route>
        </Route>

        <Route path="*" element={<Navigate to="/dashboard" replace />} />
      </Routes>
    </AuthProvider>
  );
}

export default App;

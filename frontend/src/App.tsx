import { Suspense } from "react";
import { Navigate, Route, Routes, useSearchParams } from "react-router-dom";
import { ProtectedRoute } from "@/components/auth/ProtectedRoute";
import { SuperAdminRoute } from "@/components/auth/SuperAdminRoute";
import { PageLoader } from "@/components/PageLoader";
import { AuthProvider, useAuth } from "@/contexts/AuthContext";
import { page } from "@/lib/page";

const Layout = page(() => import("@/layouts/Layout"), "Layout");
const LandingPage = page(() => import("@/pages/landing/LandingPage"), "LandingPage");
const AcademicPage = page(() => import("@/pages/academic/AcademicPage"), "AcademicPage");
const AssessmentsPage = page(() => import("@/pages/assessments/AssessmentsPage"), "AssessmentsPage");
const AttendanceDisciplinesPage = page(() => import("@/pages/attendance/AttendanceDisciplinesPage"), "AttendanceDisciplinesPage");
const AttendancesPage = page(() => import("@/pages/attendance/AttendancesPage"), "AttendancesPage");
const LoginPage = page(() => import("@/pages/auth/LoginPage"), "LoginPage");
const AccountPage = page(() => import("@/pages/auth/PasswordPages"), "AccountPage");
const ForgotPasswordPage = page(() => import("@/pages/auth/PasswordPages"), "ForgotPasswordPage");
const ResetPasswordPage = page(() => import("@/pages/auth/PasswordPages"), "ResetPasswordPage");
const AnnouncementsPage = page(() => import("@/pages/communication/AnnouncementsPage"), "AnnouncementsPage");
const MessagesPage = page(() => import("@/pages/communication/MessagesPage"), "MessagesPage");
const NotificationsPage = page(() => import("@/pages/communication/NotificationsPage"), "NotificationsPage");
const CoursePage = page(() => import("@/pages/courses/CoursePage"), "CoursePage");
const CoursesPage = page(() => import("@/pages/courses/CoursesPage"), "CoursesPage");
const DashboardPage = page(() => import("@/pages/DashboardPage"), "DashboardPage");
const EnrollmentsPage = page(() => import("@/pages/enrollments/EnrollmentsPage"), "EnrollmentsPage");
const FinancePage = page(() => import("@/pages/finance/FinancePage"), "FinancePage");
const InstitutionFormPage = page(() => import("@/pages/institutions/InstitutionFormPage"), "InstitutionFormPage");
const InstitutionsPage = page(() => import("@/pages/institutions/InstitutionsPage"), "InstitutionsPage");
const StudentsPage = page(() => import("@/pages/students/StudentsPage"), "StudentsPage");
const InvoicesPage = page(() => import("@/pages/subscriptions/InvoicesPage"), "InvoicesPage");
const ManagePlansPage = page(() => import("@/pages/subscriptions/ManagePlansPage"), "ManagePlansPage");
const PlansPage = page(() => import("@/pages/subscriptions/PlansPage"), "PlansPage");
const SubscriptionsPage = page(() => import("@/pages/subscriptions/SubscriptionsPage"), "SubscriptionsPage");
const TeachersPage = page(() => import("@/pages/teachers/TeachersPage"), "TeachersPage");
const TimetablesPage = page(() => import("@/pages/timetables/TimetablesPage"), "TimetablesPage");
const ContactPage = page(() => import("@/pages/platform/ContactPage"), "ContactPage");
const UsersPage = page(() => import("@/pages/users/UsersPage"), "UsersPage");

/** Visitantes veem a apresentação; quem já entrou segue para o painel, salvo em /?ver=site. */
function Home() {
  const { user, isLoading } = useAuth();
  const [params] = useSearchParams();
  if (params.get("ver") === "site") return <LandingPage />;
  if (isLoading) return <PageLoader />;
  return user ? <Navigate to="/dashboard" replace /> : <LandingPage />;
}

function App() {
  return (
    <AuthProvider>
      <Suspense fallback={<PageLoader />}>
      <Routes>
        <Route path="/" element={<Home />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="/reset-password" element={<ResetPasswordPage />} />
        <Route path="/plans" element={<PlansPage />} />

        <Route element={<ProtectedRoute />}>
          <Route element={<Layout />}>
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/account" element={<AccountPage />} />
            <Route path="/students" element={<StudentsPage />} />
            <Route path="/enrollments" element={<EnrollmentsPage />} />
            <Route path="/teachers" element={<TeachersPage />} />
            <Route path="/academic" element={<AcademicPage />} />
            <Route path="/assessments" element={<AssessmentsPage />} />
            <Route path="/courses" element={<CoursesPage />} />
            <Route path="/courses/:id" element={<CoursePage />} />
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
              <Route path="/contact-settings" element={<ContactPage />} />
            </Route>
          </Route>
        </Route>

        <Route path="*" element={<Navigate to="/dashboard" replace />} />
      </Routes>
      </Suspense>
    </AuthProvider>
  );
}

export default App;

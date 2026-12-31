import { Suspense, useState, type FormEvent } from "react";
import { Link, NavLink, Outlet, useLocation, useNavigate } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { PageLoader } from "@/components/PageLoader";
import { useAuth } from "@/contexts/AuthContext";
import { api } from "@/services/api";
import { fetchList } from "@/lib/resource";

interface NavItem {
  to: string;
  icon: string;
  label: string;
  permission?: string;
  /** Necessário quando a permissão não identifica o módulo. */
  module?: string;
  /** Página da plataforma: não precisa de instituição selecionada. */
  platform?: boolean;
  superAdmin?: boolean;
  tenantOnly?: boolean;
}

const NAV: NavItem[] = [
  { to: "/dashboard", icon: "fa-tachometer-alt", label: "Dashboard", platform: true },
  { to: "/institutions", icon: "fa-university", label: "Instituições", superAdmin: true, platform: true },
  { to: "/plans/manage", icon: "fa-tags", label: "Planos", superAdmin: true, platform: true },
  { to: "/contact-settings", icon: "fa-address-book", label: "Contactos do site", superAdmin: true, platform: true },
  { to: "/subscriptions", icon: "fa-money-bill-wave", label: "Assinaturas", superAdmin: true, platform: true },
  { to: "/students", icon: "fa-user-graduate", label: "Alunos", permission: "students.view" },
  { to: "/enrollments", icon: "fa-id-card", label: "Matrículas", permission: "students.view", module: "enrollments" },
  { to: "/teachers", icon: "fa-chalkboard-teacher", label: "Professores", permission: "teachers.view" },
  { to: "/academic", icon: "fa-school", label: "Estrutura Académica", permission: "academic.view" },
  { to: "/assessments", icon: "fa-star", label: "Avaliações e Notas", permission: "assessments.view" },
  { to: "/courses", icon: "fa-laptop", label: "Cursos online", permission: "courses.view" },
  { to: "/attendances", icon: "fa-user-check", label: "Presenças", permission: "attendance.view" },
  { to: "/attendance-disciplines", icon: "fa-gavel", label: "Disciplina", permission: "attendance.view" },
  { to: "/timetables", icon: "fa-calendar-alt", label: "Horários", permission: "timetables.view" },
  { to: "/finance", icon: "fa-coins", label: "Financeiro", permission: "finance.view" },
  { to: "/announcements", icon: "fa-bullhorn", label: "Comunicados", module: "communication" },
  { to: "/messages", icon: "fa-envelope", label: "Mensagens", module: "communication" },
  { to: "/notifications", icon: "fa-bell", label: "Notificações" },
  { to: "/users", icon: "fa-users-cog", label: "Utilizadores", permission: "users.view" },
  { to: "/subscription", icon: "fa-credit-card", label: "Minha Assinatura", permission: "subscriptions.view", platform: true, tenantOnly: true },
  { to: "/invoices", icon: "fa-file-invoice", label: "Faturas", permission: "subscriptions.view", platform: true },
];

function useUnread(kind: "messages" | "notifications", enabled: boolean) {
  const { data } = useQuery({
    queryKey: ["unread", kind],
    queryFn: async () => (await api.get<{ unread_count: number }>(`/v1/${kind}/unread-count`)).data.unread_count,
    enabled,
    refetchInterval: 60_000,
  });
  return data ?? 0;
}

export function Layout() {
  const { user, logout, hasRole, hasModule, hasPermission, tenantId, selectTenant } = useAuth();
  const { pathname } = useLocation();
  const navigate = useNavigate();
  const [open, setOpen] = useState(false);
  const isSuperAdmin = hasRole("super-admin");
  const unread: Record<string, number> = {
    "/messages": useUnread("messages", !!tenantId && hasModule("communication")),
    "/notifications": useUnread("notifications", !!tenantId),
  };
  const { data: institutions } = useQuery({
    queryKey: ["institution-selector"],
    queryFn: () => fetchList<{ id: string; name: string }>("institutions", { per_page: 200 }),
    enabled: isSuperAdmin,
  });

  const items = NAV.filter(
    (item) =>
      (!item.superAdmin || isSuperAdmin) &&
      (!item.tenantOnly || !isSuperAdmin) &&
      (!item.permission || hasPermission(item.permission)) &&
      (!item.module || hasModule(item.module)) &&
      (item.platform || !!tenantId)
  );
  const current = NAV.find((item) => pathname === item.to);
  const module = current?.module ?? current?.permission?.split(".")[0];
  const moduleOff = !!module && !hasModule(module);
  const needsTenant = !!current && !current.platform && !tenantId;

  const searchStudents = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const term = String(new FormData(event.currentTarget).get("q")).trim();
    if (term) navigate(`/students?search=${encodeURIComponent(term)}`);
    event.currentTarget.reset();
  };

  return (
    <div className="min-h-screen bg-slate-50">
      {open && <div className="fixed inset-0 z-40 bg-gray-900/50 lg:hidden" onClick={() => setOpen(false)} />}
      <aside className={`fixed inset-y-0 left-0 z-50 w-64 bg-navy-900 flex flex-col transition-transform lg:translate-x-0 ${open ? "translate-x-0" : "-translate-x-full"}`}>
        <div className="flex h-16 shrink-0 items-center gap-3 px-5">
          <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-600 text-white"><i className="fas fa-graduation-cap" /></span>
          <span className="text-lg font-bold tracking-wide text-white">AULIVEXA</span>
        </div>
        <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-1 [scrollbar-color:#1b3164_transparent] [scrollbar-width:thin]">
          {items.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              onClick={() => setOpen(false)}
              className={({ isActive }) =>
                `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                  isActive ? "bg-primary-600 text-white" : "text-slate-300 hover:bg-navy-700 hover:text-white"
                }`
              }
            >
              <i className={`fas ${item.icon} w-5 mr-3 text-center`} />
              <span className="flex-1">{item.label}</span>
              {unread[item.to] > 0 && <span className="px-2 text-xs rounded-full bg-red-600 text-white">{unread[item.to]}</span>}
            </NavLink>
          ))}
        </nav>
        <div className="shrink-0 p-3 border-t border-navy-700">
          <NavLink to="/account" onClick={() => setOpen(false)} className="flex items-center rounded-lg p-2 hover:bg-navy-700">
            <span className="h-10 w-10 shrink-0 rounded-full bg-primary-600 text-white flex items-center justify-center font-bold">
              {user?.name.charAt(0).toUpperCase()}
            </span>
            <span className="ml-3 min-w-0">
              <span className="block text-sm font-medium text-white truncate">{user?.name}</span>
              <span className="block text-xs text-slate-400 truncate">{user?.email}</span>
            </span>
          </NavLink>
          <button type="button" onClick={logout} className="mt-1 w-full flex items-center px-3 py-2 text-sm font-medium text-slate-300 rounded-lg hover:bg-navy-700 hover:text-white">
            <i className="fas fa-sign-out-alt w-5 mr-3" />
            Sair
          </button>
        </div>
      </aside>

      <div className="lg:pl-64">
        <header className="sticky top-0 z-30 bg-navy-900 flex items-center justify-between gap-4 h-16 px-4 sm:px-6 lg:px-8">
          <div className="flex items-center min-w-0">
            <button type="button" className="lg:hidden mr-4 text-white" aria-label="Abrir menu" onClick={() => setOpen(true)}>
              <i className="fas fa-bars" />
            </button>
            <span className="font-semibold text-white truncate">{isSuperAdmin ? "Super Admin" : user?.tenant?.name ?? "AULIVEXA"}</span>
          </div>
          <div className="flex min-w-0 items-center justify-end gap-3">
          {!!tenantId && hasPermission("students.view") && (
            <form onSubmit={searchStudents} role="search" className="relative hidden md:block">
              <i className="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400" />
              <input name="q" type="search" aria-label="Pesquisar alunos" placeholder="Pesquisar alunos..." className="w-64 rounded-lg border-0 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary-400" />
            </form>
          )}
          {!!tenantId && (
            <Link to="/notifications" aria-label={`Notificações${unread["/notifications"] ? ` (${unread["/notifications"]} por ler)` : ""}`} className="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-200 hover:bg-navy-700 hover:text-white">
              <i className="fas fa-bell" />
              {unread["/notifications"] > 0 && <span className="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-navy-900" />}
            </Link>
          )}
          {isSuperAdmin && (
            <select aria-label="Instituição ativa" value={tenantId ?? ""} onChange={(e) => selectTenant(e.target.value || null)} className="min-w-0 max-w-[16rem] rounded-lg border border-navy-700 bg-navy-800 px-3 py-2 text-sm text-white">
              <option value="">Plataforma (sem instituição)</option>
              {institutions?.data.map((institution) => <option key={institution.id} value={institution.id}>{institution.name}</option>)}
            </select>
          )}
          </div>
        </header>
        <main className="p-4 sm:p-6 lg:p-8">
          {user?.tenant && !["active", "trial"].includes(user.tenant.status) && (
            <div className="mb-6 bg-yellow-50 text-yellow-800 p-4 rounded-lg text-sm">
              A instituição está suspensa ou cancelada. Apenas a assinatura e as faturas estão disponíveis.
            </div>
          )}
          {needsTenant ? (
            <p className="text-gray-600">Selecione uma instituição no topo da página para ver estes dados.</p>
          ) : moduleOff ? (
            <p className="text-gray-600">Este módulo não está ativo na sua instituição.</p>
          ) : (
            <Suspense fallback={<PageLoader />}><Outlet key={tenantId ?? "platform"} /></Suspense>
          )}
        </main>
      </div>
    </div>
  );
}

import { Outlet, NavLink, useNavigate } from "react-router-dom";
import { useAuth } from "@/contexts/AuthContext";
 
 export function Layout() {
   const { user, logout, hasRole } = useAuth();
   const navigate = useNavigate();
 
   const handleLogout = () => {
     logout();
     navigate("/login");
   };
 
   const isSuperAdmin = hasRole("super-admin");
 
   return (
     <div className="min-h-screen bg-gray-50">
       {/* Sidebar */}
       <aside className="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-lg transform transition-transform duration-300 ease-in-out lg:translate-x-0">
         <div className="flex h-16 items-center justify-between px-4 border-b border-gray-200">
           <h1 className="text-xl font-bold text-primary-600">AULIVEXA</h1>
         </div>
         
         <nav className="p-4 space-y-1">
           <NavLink
             to="/dashboard"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-tachometer-alt w-5 h-5 mr-3" />
             Dashboard
           </NavLink>
 
           <NavLink
             to="/notifications"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-bell w-5 h-5 mr-3" />
             Notificações
           </NavLink>
 
           <NavLink
             to="/messages"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-envelope w-5 h-5 mr-3" />
             Mensagens
           </NavLink>
 
           <NavLink
             to="/announcements"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-bullhorn w-5 h-5 mr-3" />
             Comunicados
           </NavLink>
 
           <NavLink
             to="/attendances"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-user-check w-5 h-5 mr-3" />
             Presenças
           </NavLink>
 
           <NavLink
             to="/attendance-disciplines"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-gavel w-5 h-5 mr-3" />
             Disciplina
           </NavLink>
 
           <NavLink
             to="/timetables"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-calendar-alt w-5 h-5 mr-3" />
             Horários
           </NavLink>
 
           {/* Subscription navigation for tenant users */}
           {!isSuperAdmin && user?.tenant_id && (
             <>
               <NavLink
                 to="/subscription"
                 className={({ isActive }) =>
                   `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                     isActive
                       ? "bg-primary-50 text-primary-700"
                       : "text-gray-700 hover:bg-gray-100"
                   }`
                 }
               >
                 <i className="fas fa-credit-card w-5 h-5 mr-3" />
                 Minha Assinatura
               </NavLink>
 
               <NavLink
                 to="/invoices"
                 className={({ isActive }) =>
                   `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                     isActive
                       ? "bg-primary-50 text-primary-700"
                       : "text-gray-700 hover:bg-gray-100"
                   }`
                 }
               >
                 <i className="fas fa-file-invoice w-5 h-5 mr-3" />
                 Faturas
               </NavLink>
             </>
           )}
 
           {isSuperAdmin && (
             <NavLink
               to="/institutions"
               className={({ isActive }) =>
                 `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                   isActive
                     ? "bg-primary-50 text-primary-700"
                     : "text-gray-700 hover:bg-gray-100"
                 }`
               }
             >
               <i className="fas fa-university w-5 h-5 mr-3" />
               Instituições
             </NavLink>
           )}
 
           {isSuperAdmin && (
             <NavLink
               to="/subscriptions"
               className={({ isActive }) =>
                 `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                   isActive
                     ? "bg-primary-50 text-primary-700"
                     : "text-gray-700 hover:bg-gray-100"
                 }`
               }
             >
               <i className="fas fa-money-bill-wave w-5 h-5 mr-3" />
               Assinaturas
             </NavLink>
           )}
 
           <NavLink
             to="/students"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-user-graduate w-5 h-5 mr-3" />
             Alunos
           </NavLink>
 
           <NavLink
             to="/teachers"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-chalkboard-teacher w-5 h-5 mr-3" />
             Professores
           </NavLink>
 
           <NavLink
             to="/finance"
             className={({ isActive }) =>
               `flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors ${
                 isActive
                   ? "bg-primary-50 text-primary-700"
                   : "text-gray-700 hover:bg-gray-100"
               }`
             }
           >
             <i className="fas fa-coins w-5 h-5 mr-3" />
             Financeiro
           </NavLink>
         </nav>
 
         <div className="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-200">
           <div className="flex items-center px-3 py-2">
             <div className="flex-shrink-0">
               <img className="h-10 w-10 rounded-full bg-gray-200" src={`https://ui-avatars.com/api/?name=${encodeURIComponent(user?.name || "User")}&background=0ea5e9&color=fff`} alt="" />
             </div>
             <div className="ml-3 flex-1 min-w-0">
               <p className="text-sm font-medium text-gray-900 truncate">{user?.name}</p>
               <p className="text-xs text-gray-500 truncate">{user?.email}</p>
             </div>
           </div>
           <button
             onClick={handleLogout}
             className="mt-3 w-full flex items-center px-3 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100 transition-colors"
           >
             <i className="fas fa-sign-out-alt w-5 h-5 mr-3" />
             Sair
           </button>
         </div>
       </aside>
 
       {/* Main Content */}
       <div className="lg:pl-64">
         {/* Top Bar */}
         <header className="sticky top-0 z-40 bg-white shadow-sm">
           <div className="flex items-center justify-between h-16 px-4 sm:px-6 lg:px-8">
             <h1 className="text-lg font-semibold text-gray-900">
               {isSuperAdmin ? "Super Admin" : user?.tenant?.name || "AULIVEXA"}
             </h1>
             <div className="flex items-center space-x-4">
               <span className="text-sm text-gray-500">
                 {user?.tenant ? `Instituição: ${user.tenant.name}` : "Plataforma Global"}
               </span>
             </div>
           </div>
         </header>
 
         {/* Page Content */}
         <main className="p-4 sm:p-6 lg:p-8">
           <Outlet />
         </main>
       </div>
     </div>
   );
 }

import { useAuth } from "@/contexts/AuthContext";
 
 export function DashboardPage() {
   const { user, hasRole } = useAuth();
   const isSuperAdmin = hasRole("super-admin");
 
   const stats = [
     { label: "Instituições", value: "0", icon: "fas fa-university" },
     { label: "Alunos", value: "0", icon: "fas fa-user-graduate" },
     { label: "Professores", value: "0", icon: "fas fa-chalkboard-teacher" },
     { label: "Pagamentos", value: "R$ 0,00", icon: "fas fa-coins" },
   ];
 
   return (
     <div className="space-y-6">
       <div className="flex items-center justify-between">
         <div>
           <h1 className="text-2xl font-bold text-gray-900">Dashboard</h1>
           <p className="text-gray-600 mt-1">
             {isSuperAdmin ? "Visão geral da plataforma" : `Bem-vindo, ${user?.name}`}
           </p>
         </div>
         {isSuperAdmin && (
           <a
             href="/institutions/new"
             className="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors"
           >
             <i className="fas fa-plus w-5 h-5 mr-2" />
             Nova Instituição
           </a>
         )}
       </div>
 
       <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
         {stats.map((stat, index) => (
           <div key={index} className="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
             <div className="flex items-center justify-between">
               <div>
                 <p className="text-sm font-medium text-gray-500">{stat.label}</p>
                 <p className="mt-1 text-3xl font-bold text-gray-900">{stat.value}</p>
               </div>
               <div className="text-4xl text-primary-600">
                 <i className={stat.icon} />
               </div>
             </div>
           </div>
         ))}
       </div>
 
       <div className="bg-white rounded-xl shadow-sm border border-gray-100">
         <div className="p-6 border-b border-gray-100">
           <h2 className="text-lg font-semibold text-gray-900">Ações Rápidas</h2>
         </div>
         <div className="p-6">
           <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
             {isSuperAdmin ? (
               <>
                 <a
                   href="/institutions"
                   className="flex flex-col items-center p-4 rounded-lg border border-gray-200 hover:border-primary-300 hover:bg-primary-50 transition-colors"
                 >
                   <i className="fas fa-university w-8 h-8 text-primary-600 mb-2" />
                   <span className="text-sm font-medium text-gray-700 text-center">Instituições</span>
                 </a>
                 <a
                   href="/institutions/new"
                   className="flex flex-col items-center p-4 rounded-lg border border-gray-200 hover:border-primary-300 hover:bg-primary-50 transition-colors"
                 >
                   <i className="fas fa-plus-circle w-8 h-8 text-primary-600 mb-2" />
                   <span className="text-sm font-medium text-gray-700 text-center">Nova Instituição</span>
                 </a>
               </>
             ) : (
               <>
                 <a
                   href="/students"
                   className="flex flex-col items-center p-4 rounded-lg border border-gray-200 hover:border-primary-300 hover:bg-primary-50 transition-colors"
                 >
                   <i className="fas fa-user-graduate w-8 h-8 text-primary-600 mb-2" />
                   <span className="text-sm font-medium text-gray-700 text-center">Alunos</span>
                 </a>
                 <a
                   href="/teachers"
                   className="flex flex-col items-center p-4 rounded-lg border border-gray-200 hover:border-primary-300 hover:bg-primary-50 transition-colors"
                 >
                   <i className="fas fa-chalkboard-teacher w-8 h-8 text-primary-600 mb-2" />
                   <span className="text-sm font-medium text-gray-700 text-center">Professores</span>
                 </a>
               </>
             )}
             <a
               href="/finance"
               className="flex flex-col items-center p-4 rounded-lg border border-gray-200 hover:border-primary-300 hover:bg-primary-50 transition-colors"
             >
               <i className="fas fa-coins w-8 h-8 text-primary-600 mb-2" />
               <span className="text-sm font-medium text-gray-700 text-center">Financeiro</span>
             </a>
           </div>
         </div>
       </div>
     </div>
   );
 }

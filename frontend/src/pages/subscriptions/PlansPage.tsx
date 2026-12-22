
import { usePlans } from "@/hooks/useSubscriptions";
import type { Plan } from "@/types/subscriptions";
import { SUBSCRIPTION_STATUS_LABELS, SUBSCRIPTION_STATUS_COLORS } from "@/types/subscriptions";

export function PlansPage() {
  const { data, isLoading, error } = usePlans();

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar planos</div>;

  return (
    <div className="p-6">
      <div className="mb-8 text-center">
        <h1 className="text-3xl font-bold text-gray-900">Planos e Preços</h1>
        <p className="mt-2 text-gray-600 max-w-2xl mx-auto">
          Escolha o plano ideal para sua instituição. Todos os planos incluem acesso completo à plataforma.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl mx-auto">
        {data?.data
          .filter((plan) => plan.is_active)
          .sort((a, b) => a.sort_order - b.sort_order)
          .map((plan) => (
            <div
              key={plan.id}
              className={`relative bg-white rounded-xl shadow-lg p-6 border ${
                plan.is_popular ? "border-primary-500 ring-2 ring-primary-500" : "border-gray-200"
              }`}
            >
              {plan.is_popular && (
                <div className="absolute -top-3 left-1/2 -translate-x-1/2">
                  <span className="bg-primary-600 text-white text-xs font-bold px-3 py-1 rounded-full">
                    Mais Popular
                  </span>
                </div>
              )}

              <div className="text-center mb-6">
                <h3 className="text-xl font-bold text-gray-900">{plan.name}</h3>
                {plan.description && (
                  <p className="mt-2 text-gray-600 text-sm">{plan.description}</p>
                )}
              </div>

              <div className="mb-6 text-center">
                <div className="flex items-baseline justify-center space-x-1">
                  <span className="text-4xl font-bold text-gray-900">
                    {plan.formatted_price_monthly || `R$ ${plan.price_monthly.toFixed(2).replace(".", ",")}`}
                  </span>
                  <span className="text-gray-500">/mês</span>
                </div>
                <div className="mt-2 text-sm text-gray-500">
                  ou <span className="font-medium text-gray-900">
                    {plan.formatted_price_yearly || `R$ ${plan.price_yearly.toFixed(2).replace(".", ",")}`}
                  </span>/ano
                  {plan.yearly_discount_percent && (
                    <span className="ml-2 px-2 py-0.5 bg-green-100 text-green-800 text-xs rounded">
                      -{plan.yearly_discount_percent}%
                    </span>
                  )}
                </div>
              </div>

              <div className="mb-6 space-y-3">
                {plan.max_students && (
                  <div className="flex items-center text-sm text-gray-600">
                    <i className="fas fa-user-graduate w-5 h-5 mr-2 text-green-500" />
                    <span>Até {plan.max_students.toLocaleString()} alunos</span>
                  </div>
                )}
                {plan.max_teachers && (
                  <div className="flex items-center text-sm text-gray-600">
                    <i className="fas fa-chalkboard-teacher w-5 h-5 mr-2 text-green-500" />
                    <span>Até {plan.max_teachers} professores</span>
                  </div>
                )}
                {plan.max_branches && (
                  <div className="flex items-center text-sm text-gray-600">
                    <i className="fas fa-building w-5 h-5 mr-2 text-green-500" />
                    <span>Até {plan.max_branches} filiais</span>
                  </div>
                )}
                {plan.max_storage_gb && (
                  <div className="flex items-center text-sm text-gray-600">
                    <i className="fas fa-database w-5 h-5 mr-2 text-green-500" />
                    <span>{plan.max_storage_gb} GB de armazenamento</span>
                  </div>
                )}
              </div>

              {plan.features && plan.features.length > 0 && (
                <div className="mb-6">
                  <h4 className="text-sm font-medium text-gray-700 mb-3">Recursos incluídos:</h4>
                  <ul className="space-y-2">
                    {plan.features.map((feature, index) => (
                      <li key={index} className="flex items-start text-sm text-gray-600">
                        <i className="fas fa-check w-5 h-5 mr-2 text-green-500 flex-shrink-0 mt-0.5" />
                        <span>{feature}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              <button className={`w-full py-3 rounded-lg font-medium transition-colors ${
                plan.is_popular
                  ? "bg-primary-600 text-white hover:bg-primary-700"
                  : "bg-gray-100 text-gray-700 hover:bg-gray-200"
              }`}>
                Selecionar Plano
              </button>
            </div>
          ))}
      </div>

      <div className="mt-12 max-w-4xl mx-auto">
        <h2 className="text-2xl font-bold text-gray-900 text-center mb-8">Comparação de Recursos</h2>
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead>
              <tr className="bg-gray-50">
                <th className="px-4 py-3 text-left text-sm font-medium text-gray-500">Recurso</th>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <th key={plan.id} className="px-4 py-3 text-center text-sm font-medium text-gray-900">
                      {plan.name}
                    </th>
                  ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-200">
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Preço Mensal</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-900">
                      {plan.formatted_price_monthly || `R$ ${plan.price_monthly.toFixed(2).replace(".", ",")}`}
                    </td>
                  ))}
              </tr>
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Preço Anual</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-900">
                      {plan.formatted_price_yearly || `R$ ${plan.price_yearly.toFixed(2).replace(".", ",")}`}
                    </td>
                  ))}
              </tr>
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Alunos</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-600">
                      {plan.max_students ? plan.max_students.toLocaleString() : "Ilimitado"}
                    </td>
                  ))}
              </tr>
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Professores</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-600">
                      {plan.max_teachers ? plan.max_teachers : "Ilimitado"}
                    </td>
                  ))}
              </tr>
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Filiais</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-600">
                      {plan.max_branches ? plan.max_branches : "Ilimitado"}
                    </td>
                  ))}
              </tr>
              <tr>
                <td className="px-4 py-3 text-sm font-medium text-gray-900">Armazenamento</td>
                {data?.data
                  .filter((p) => p.is_active)
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((plan) => (
                    <td key={plan.id} className="px-4 py-3 text-center text-sm text-gray-600">
                      {plan.max_storage_gb ? `${plan.max_storage_gb} GB` : "Ilimitado"}
                    </td>
                  ))}
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

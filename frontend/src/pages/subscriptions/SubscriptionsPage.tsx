import { useState } from "react";
import { useSubscriptions, useMySubscription, useCancelSubscription, useReactivateSubscription, useChangePlan } from "@/hooks/useSubscriptions";
import { usePlans } from "@/hooks/useSubscriptions";
import type { Subscription, SubscriptionStatus, Plan, SubscriptionPaginatedResponse } from "@/types/subscriptions";
import { SUBSCRIPTION_STATUS_LABELS, SUBSCRIPTION_STATUS_COLORS, BillingCycle } from "@/types/subscriptions";
import { useAuth } from "@/contexts/AuthContext";

export function SubscriptionsPage() {
  const { user, hasRole } = useAuth();
  const isSuperAdmin = hasRole("super-admin");

  const [filters, setFilters] = useState({
    status: "" as SubscriptionStatus | "",
    plan_id: "",
    per_page: 20,
    page: 1,
  });
  const [showChangePlanModal, setShowChangePlanModal] = useState<Subscription | null>(null);
  const [changePlanForm, setChangePlanForm] = useState({
    plan_id: "",
    billing_cycle: "monthly" as BillingCycle,
  });

  const { data, isLoading, error, refetch } = isSuperAdmin
    ? useSubscriptions(filters)
    : useMySubscription();
  const { data: plansData } = usePlans();
  const cancelMutation = useCancelSubscription();
  const reactivateMutation = useReactivateSubscription();
  const changePlanMutation = useChangePlan();

  const handleCancel = (subscription: Subscription) => {
    if (confirm("Tem certeza que deseja cancelar esta assinatura?")) {
      const atPeriodEnd = confirm("Cancelar apenas no final do período atual? (OK = Sim, Cancelar = Imediato)");
      cancelMutation.mutate({ id: subscription.id, data: { at_period_end: atPeriodEnd } });
    }
  };

  const handleReactivate = (subscription: Subscription) => {
    if (confirm("Tem certeza que deseja reativar esta assinatura?")) {
      reactivateMutation.mutate(subscription.id);
    }
  };

  const handleChangePlan = (subscription: Subscription) => {
    setShowChangePlanModal(subscription);
    setChangePlanForm({
      plan_id: "",
      billing_cycle: subscription.billing_cycle,
    });
  };

  const handleChangePlanSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!showChangePlanModal) return;
    changePlanMutation.mutate(
      { id: showChangePlanModal.id, data: changePlanForm },
      {
        onSuccess: () => {
          setShowChangePlanModal(null);
          refetch?.();
        },
      }
    );
  };

  const getStatusConfig = (status: SubscriptionStatus) => ({
    label: SUBSCRIPTION_STATUS_LABELS[status],
    color: SUBSCRIPTION_STATUS_COLORS[status],
  });

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar assinaturas</div>;

  const superAdminData = isSuperAdmin ? data as SubscriptionPaginatedResponse | undefined : undefined;
  const tenantAdminData = !isSuperAdmin ? data as Subscription | null | undefined : undefined;
  const subscriptions: Subscription[] = isSuperAdmin ? (superAdminData?.data ?? []) : (tenantAdminData ? [tenantAdminData] : []);
  const pagination = isSuperAdmin ? superAdminData : null;
  const showSuperAdminPagination = pagination && pagination.last_page > 1;
  const showTenantAdminSubscriptions = subscriptions.length > 0;
  const showNoSubscriptions = subscriptions.length === 0;
  const paginationElement = showSuperAdminPagination ? (
    <div className="px-6 py-4 border-t border-gray-200 flex justify-center">
      <nav className="flex items-center space-x-2">
        <button
          onClick={() => setFilters({ ...filters, page: filters.page - 1 })}
          disabled={filters.page === 1}
          className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
        >
          Anterior
        </button>
        <span className="px-3 py-1 text-sm text-gray-700">
          Página {filters.page} de {pagination.last_page}
        </span>
        <button
          onClick={() => setFilters({ ...filters, page: filters.page + 1 })}
          disabled={filters.page === pagination.last_page}
          className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
        >
          Próxima
        </button>
      </nav>
    </div>
  ) : null;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Assinaturas</h1>
        {isSuperAdmin ? (
          <div className="flex items-center space-x-2">
            <select
              value={filters.status}
              onChange={(e) => setFilters({ ...filters, status: e.target.value as SubscriptionStatus | "" })}
              className="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos os status</option>
              <option value="active">Ativa</option>
              <option value="trialing">Em teste</option>
              <option value="past_due">Atrasada</option>
              <option value="cancelled">Cancelada</option>
              <option value="expired">Expirada</option>
            </select>
            <button
              onClick={() => refetch?.()}
              className="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
            >
              <i className="fas fa-filter mr-2" />
              Filtrar
            </button>
          </div>
        ) : null}
      </div>

      {isSuperAdmin ? (
        <>
          <div className="bg-white rounded-lg shadow overflow-hidden">
            {subscriptions.length === 0 ? (
              <div className="p-8 text-center text-gray-500">Nenhuma assinatura encontrada</div>
            ) : (
              <>
                <div className="overflow-x-auto">
                  <table className="w-full">
                    <thead className="bg-gray-50">
                      <tr>
                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                          Instituição
                        </th>
                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                          Plano
                        </th>
                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                          Ciclo
                        </th>
                      <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Status
                      </th>
                      <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Período Atual
                      </th>
                      <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Valor
                      </th>
                      <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Ações
                      </th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-gray-200">
                    {subscriptions.map((subscription: Subscription) => {
                      const statusConfig = getStatusConfig(subscription.status);
                      const isTrial = subscription.is_on_trial;
                      const daysLeft = subscription.days_until_renewal;

                      return (
                        <tr key={subscription.id} className="hover:bg-gray-50">
                          <td className="px-6 py-4 whitespace-nowrap">
                            <div className="text-sm font-medium text-gray-900">
                              {subscription.tenant?.name || subscription.tenant_id}
                            </div>
                            <div className="text-sm text-gray-500">{subscription.tenant?.slug}</div>
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {subscription.plan?.name || "N/A"}
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {subscription.billing_cycle === "yearly" ? "Anual" : "Mensal"}
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap">
                            <span
                              className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${statusConfig.color}`}
                            >
                              {statusConfig.label}
                              {isTrial ? (
                                <span className="ml-1">(Teste)</span>
                              ) : null}
                            </span>
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {subscription.current_period_start ? (
                              <>
                                {new Date(subscription.current_period_start).toLocaleDateString("pt-BR")}
                                {" - "}
                                {subscription.current_period_end ? (
                                  new Date(subscription.current_period_end).toLocaleDateString("pt-BR")
                                ) : null}
                              </>
                            ) : null}
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {subscription.plan
                              ? (subscription.billing_cycle === "yearly"
                                  ? subscription.plan.formatted_price_yearly
                                  : subscription.plan.formatted_price_monthly)
                              : "N/A"}
                          </td>
                          <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                            {subscription.status === "active" || subscription.status === "trialing" ? (
                              <>
                                <button
                                  onClick={() => handleChangePlan(subscription)}
                                  className="inline-flex items-center text-blue-600 hover:text-blue-900"
                                >
                                  <i className="fas fa-exchange-alt mr-1" />
                                  Trocar Plano
                                </button>
                                <button
                                  onClick={() => handleCancel(subscription)}
                                  disabled={cancelMutation.isPending}
                                  className="inline-flex items-center text-red-600 hover:text-red-900 disabled:text-gray-400"
                                >
                                  <i className="fas fa-times-circle mr-1" />
                                  Cancelar
                                </button>
                              </>
                            ) : subscription.status === "cancelled" ? (
                              <button
                                onClick={() => handleReactivate(subscription)}
                                disabled={reactivateMutation.isPending}
                                className="inline-flex items-center text-green-600 hover:text-green-900 disabled:text-gray-400"
                              >
                                <i className="fas fa-undo mr-1" />
                                Reativar
                              </button>
                            ) : (
                              <span className="text-gray-400">Sem ações</span>
                            )}
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>

              {paginationElement ? paginationElement : null}
            </>)}
            </div>
          </>
      ) : (
        <>
          {showTenantAdminSubscriptions ? (
            <div className="bg-white rounded-lg shadow overflow-hidden">
              {subscriptions.map((subscription: Subscription) => {
                const statusConfig = getStatusConfig(subscription.status);
                const isTrial = subscription.is_on_trial;
                const daysLeft = subscription.days_until_renewal;
                const plan = subscription.plan;

                return (
                  <div className="p-6">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                      <div className="md:col-span-2">
                        <div className="flex items-center justify-between mb-4">
                          <h2 className="text-2xl font-bold text-gray-900">{plan?.name}</h2>
                          <span
                            className={`inline-flex px-3 py-1 text-sm font-semibold rounded-full ${statusConfig.color}`}
                          >
                            {statusConfig.label}
                            {isTrial && <span className="ml-2">(Teste)</span>}
                          </span>
                        </div>
                        <div className="text-gray-600">{plan?.description}</div>

                        <div className="mt-6 grid grid-cols-2 gap-4">
                          <div>
                            <p className="text-sm text-gray-500">Ciclo de cobrança</p>
                            <p className="font-medium">{subscription.billing_cycle === "yearly" ? "Anual" : "Mensal"}</p>
                          </div>
                          <div>
                            <p className="text-sm text-gray-500">Valor atual</p>
                            <p className="font-medium text-xl text-primary-600">
                              {subscription.billing_cycle === "yearly"
                                ? plan?.formatted_price_yearly
                                : plan?.formatted_price_monthly}
                            </p>
                          </div>
                          <div>
                            <p className="text-sm text-gray-500">Próxima cobrança</p>
                            <p className="font-medium">
                              {subscription.current_period_end
                                ? new Date(subscription.current_period_end).toLocaleDateString("pt-BR")
                                : "N/A"}
                              {daysLeft !== null && daysLeft !== undefined ? (
                                <span className="ml-2 text-sm text-gray-500">({daysLeft} dias)</span>
                              ) : null}
                            </p>
                          </div>
                          {subscription.trial_ends_at ? (
                            <div>
                              <p className="text-sm text-gray-500">Fim do teste grátis</p>
                              <p className="font-medium text-blue-600">
                                {new Date(subscription.trial_ends_at).toLocaleDateString("pt-BR")}
                              </p>
                            </div>
                          ) : null}
                        </div>
                      </div>

                      <div className="bg-gray-50 rounded-lg p-4">
                        <h3 className="font-medium text-gray-900 mb-3">Limites do Plano</h3>
                        <div className="space-y-3 text-sm">
                          {plan?.max_students ? (
                            <div className="flex justify-between">
                              <span className="text-gray-600">Alunos</span>
                              <span className="font-medium">{plan.max_students.toLocaleString()}</span>
                            </div>
                          ) : null}
                          {plan?.max_teachers ? (
                            <div className="flex justify-between">
                              <span className="text-gray-600">Professores</span>
                              <span className="font-medium">{plan.max_teachers}</span>
                            </div>
                          ) : null}
                          {plan?.max_branches ? (
                            <div className="flex justify-between">
                              <span className="text-gray-600">Filiais</span>
                              <span className="font-medium">{plan.max_branches}</span>
                            </div>
                          ) : null}
                          {plan?.max_storage_gb ? (
                            <div className="flex justify-between">
                              <span className="text-gray-600">Armazenamento</span>
                              <span className="font-medium">{plan.max_storage_gb} GB</span>
                            </div>
                          ) : null}
                        </div>
                      </div>
                    </div>

                    <div className="border-t border-gray-200 pt-6 flex flex-wrap gap-3">
                      {subscription.status === "active" || subscription.status === "trialing" ? (
                        <>
                          <button
                            onClick={() => handleChangePlan(subscription)}
                            className="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
                          >
                            <i className="fas fa-exchange-alt mr-2" />
                            Trocar Plano
                          </button>
                          <button
                            onClick={() => handleCancel(subscription)}
                            disabled={cancelMutation.isPending}
                            className="inline-flex items-center px-4 py-2 border border-red-600 text-red-600 rounded-md hover:bg-red-50 transition-colors disabled:opacity-50"
                          >
                            <i className="fas fa-times-circle mr-2" />
                            Cancelar Assinatura
                          </button>
                        </>
                      ) : subscription.status === "cancelled" ? (
                        <button
                          onClick={() => handleReactivate(subscription)}
                          disabled={reactivateMutation.isPending}
                          className="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors disabled:opacity-50"
                        >
                          <i className="fas fa-undo mr-2" />
                          Reativar Assinatura
                        </button>
                      ) : (
                        <span className="text-gray-500 self-center">Assinatura inativa</span>
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          ) : null}
          {showNoSubscriptions ? (
            <div className="bg-white rounded-lg shadow p-8 text-center">
              <i className="fas fa-box-open text-4xl text-gray-400 mx-auto" />
              <h3 className="mt-4 text-lg font-medium text-gray-900">Nenhuma assinatura ativa</h3>
              <p className="mt-2 text-gray-500">
                Sua instituição não possui uma assinatura ativa no momento.
              </p>
              <p className="mt-4 text-sm text-gray-500">
                Entre em contato com o administrador da plataforma para ativar seu plano.
              </p>
            </div>
          ) : null}
        </>
      )}

      {showChangePlanModal ? (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex min-h-full items-center justify-center p-4">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowChangePlanModal(null)} />
            <div className="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">Trocar Plano</h2>
                <button onClick={() => setShowChangePlanModal(null)} className="text-gray-400 hover:text-gray-600">
                  <i className="fas fa-times w-6 h-6" />
                </button>
              </div>
              <form onSubmit={handleChangePlanSubmit}>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Novo Plano *</label>
                  <select
                    value={changePlanForm.plan_id}
                    onChange={(e) => setChangePlanForm({ ...changePlanForm, plan_id: e.target.value })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  >
                    <option value="">Selecione um plano</option>
                    {plansData?.data
                      .filter((p) => p.is_active && p.id !== showChangePlanModal.plan_id)
                      .map((plan) => (
                        <option key={plan.id} value={plan.id}>
                          {plan.name} - {plan.billing_cycle === "yearly" ? plan.formatted_price_yearly : plan.formatted_price_monthly}
                        </option>
                      ))}
                  </select>
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Ciclo de Cobrança</label>
                  <select
                    value={changePlanForm.billing_cycle}
                    onChange={(e) => setChangePlanForm({ ...changePlanForm, billing_cycle: e.target.value as BillingCycle })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="monthly">Mensal</option>
                    <option value="yearly">Anual</option>
                  </select>
                </div>
                <div className="flex justify-end space-x-3">
                  <button
                    type="button"
                    onClick={() => setShowChangePlanModal(null)}
                    className="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={changePlanMutation.isPending}
                    className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                  >
                    {changePlanMutation.isPending ? "Alterando..." : "Confirmar Troca"}
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}

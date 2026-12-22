import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { api } from "@/services/api";

export interface Discount {
  id: string;
  tenant_id: string;
  fee_id: string;
  name: string;
  code: string;
  description?: string;
  type: 'percentage' | 'fixed_amount';
  value: number;
  max_uses?: number;
  used_count: number;
  valid_from: string;
  valid_until: string;
  is_active: boolean;
  conditions?: Record<string, any>;
  created_at: string;
  updated_at: string;
}

export function DiscountsTab() {
  const { data, isLoading } = useQuery<Discount[]>({
    queryKey: ['discounts'],
    queryFn: async () => {
      const response = await api.get('/v1/discounts');
      return response.data;
    },
  });

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Descontos</h1>
          <p className="text-gray-600 mt-1">Gerencie descontos e bolsas</p>
        </div>
        <button
          className="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors"
          disabled
        >
          <i className="fas fa-plus w-5 h-5 mr-2" />
          Novo Desconto
        </button>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        {isLoading ? (
          <div className="p-12 text-center">
            <i className="fas fa-spinner fa-spin text-3xl text-primary-500" />
            <p className="mt-4 text-gray-500">Carregando descontos...</p>
          </div>
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-gray-200">
                <thead className="bg-gray-50">
                  <tr>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Desconto</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Código</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Validade</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usos</th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  </tr>
                </thead>
                <tbody className="bg-white divide-y divide-gray-200">
                  {data?.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="px-6 py-12 text-center text-gray-500">
                        Nenhum desconto encontrado
                      </td>
                    </tr>
                  ) : (
                    data?.map((discount) => (
                      <tr key={discount.id} className="hover:bg-gray-50">
                        <td className="px-6 py-4">
                          <p className="text-sm font-medium text-gray-900">{discount.name}</p>
                          {discount.description && <p className="text-sm text-gray-500">{discount.description}</p>}
                        </td>
                        <td className="px-6 py-4">
                          <p className="text-sm text-gray-900 font-mono">{discount.code}</p>
                        </td>
                        <td className="px-6 py-4">
                          <span className="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                            {discount.type === 'percentage' ? 'Porcentagem' : 'Valor Fixo'}
                          </span>
                        </td>
                        <td className="px-6 py-4">
                          <p className="text-sm font-medium text-gray-900">
                            {discount.type === 'percentage' 
                              ? `${discount.value}%` 
                              : `R$ ${discount.value.toLocaleString("pt-BR", { minimumFractionDigits: 2 })}`}
                          </p>
                        </td>
                        <td className="px-6 py-4">
                          <p className="text-sm text-gray-900">
                            {new Date(discount.valid_from).toLocaleDateString("pt-BR")} - 
                            {new Date(discount.valid_until).toLocaleDateString("pt-BR")}
                          </p>
                        </td>
                        <td className="px-6 py-4">
                          <p className="text-sm text-gray-900">
                            {discount.used_count} / {discount.max_uses || '∞'}
                          </p>
                        </td>
                        <td className="px-6 py-4">
                          <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                            discount.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                          }`}>
                            {discount.is_active ? 'Ativo' : 'Inativo'}
                          </span>
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </>
        )}
      </div>
    </div>
  );
}

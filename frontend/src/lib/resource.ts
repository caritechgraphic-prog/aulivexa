import axios from "axios";
import { api } from "@/services/api";

export type Params = Record<string, string | number | boolean | null | undefined>;

export interface Page<T> {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
}

/** Lê uma lista da API, quer venha paginada quer venha completa. */
export async function fetchList<T>(url: string, params: Params = {}): Promise<Page<T>> {
  const filled = Object.fromEntries(
    Object.entries(params).filter(([, value]) => value !== "" && value !== null && value !== undefined)
  );
  const { data } = await api.get<Page<T> | T[]>(`/v1/${url}`, { params: filled });
  return Array.isArray(data) ? { data, current_page: 1, last_page: 1, total: data.length } : data;
}

/** Mensagem legível de um erro da API, com os detalhes de validação. */
export function apiError(error: unknown): string {
  if (!axios.isAxiosError(error)) return "Ocorreu um erro inesperado.";
  if (!error.response) return "Sem ligação ao servidor. Verifique se a API está em execução.";
  const { message, errors } = (error.response.data ?? {}) as { message?: string; errors?: Record<string, string[]> };
  const details = errors ? Object.values(errors).flat() : [];
  return details.length > 0 ? details.join(" ") : message || `Erro ${error.response.status} ao contactar o servidor.`;
}

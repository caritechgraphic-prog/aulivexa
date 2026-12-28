import { useEffect, useState, type MouseEvent, type ReactNode } from "react";
import { useSearchParams } from "react-router-dom";
import { keepPreviousData, useQuery, useQueryClient } from "@tanstack/react-query";
import { useAuth } from "@/contexts/AuthContext";
import { apiError, fetchList, type Params } from "@/lib/resource";
import { api } from "@/services/api";
import { DetailPanel, type Detail } from "./DetailPanel";
import { FieldInput } from "./FieldInput";
import { FormModal } from "./FormModal";
import type { Field, FormValues } from "./fields";
import { useDebounced } from "./hooks";
import { RowMenu } from "./RowMenu";
import { Card, ErrorBox, inputClass, Loading, PageHeader, Pagination, primaryButton } from "./ui";

export interface Column<T> {
  header: string;
  render: (row: T) => ReactNode;
}

export interface RowAction<T> {
  label: string;
  danger?: boolean;
  permission?: string;
  visible?: (row: T) => boolean;
  /** Pedido enviado: caminho relativo a /v1. */
  url?: (row: T) => string;
  method?: "post" | "put" | "delete";
  body?: (row: T) => Record<string, unknown>;
  confirm?: string;
  /** Se existirem campos, são pedidos num formulário antes do envio. */
  fields?: (row: T) => Field[];
  /** Alternativa a url: tratamento próprio. */
  run?: (row: T) => void;
}

interface Props<T> {
  title: string;
  subtitle?: string;
  endpoint: string;
  columns: Column<T>[];
  fields?: Field[];
  filters?: Field[];
  searchable?: boolean;
  params?: Params;
  newLabel?: string;
  /** Permissões exigidas; null desativa a operação. */
  can?: { create?: string | null; edit?: string | null; delete?: string | null };
  editable?: (row: T) => boolean;
  transform?: (payload: Record<string, unknown>, editing: boolean) => Record<string, unknown>;
  formRow?: (row: T) => object;
  actions?: RowAction<T>[];
  /** Ficha apresentada ao lado da tabela quando se escolhe uma linha. */
  detail?: (row: T) => Detail;
}

export function ResourcePage<T extends { id: string }>({
  title, subtitle, endpoint, columns, fields = [], filters = [], searchable = false, params = {},
  newLabel = "Novo", can = {}, editable = () => true, transform = (payload) => payload, formRow = (row) => row, actions = [], detail,
}: Props<T>) {
  const { hasPermission } = useAuth();
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const linkedSearch = useSearchParams()[0].get("search") ?? "";
  const [search, setSearch] = useState(searchable ? linkedSearch : "");
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [filterValues, setFilterValues] = useState<FormValues>(() => Object.fromEntries(filters.map((f) => [f.name, ""])));
  const [form, setForm] = useState<{ row: T | null } | null>(null);
  const [pending, setPending] = useState<{ action: RowAction<T>; row: T } | null>(null);
  const [error, setError] = useState<string | null>(null);

  const query = { ...params, ...(filterValues as Params), search: useDebounced(search), page, per_page: 15 };
  const list = useQuery({
    queryKey: ["resource", endpoint, query],
    queryFn: () => fetchList<T>(endpoint, query),
    placeholderData: keepPreviousData,
  });

  // Pesquisa feita na barra de topo, mesmo já estando nesta página.
  useEffect(() => {
    if (!searchable) return;
    setSearch(linkedSearch);
    setPage(1);
  }, [searchable, linkedSearch]);

  const allowed = (permission?: string | null) => typeof permission === "string" && hasPermission(permission);
  const refresh = () => queryClient.invalidateQueries();

  const send = async (action: RowAction<T>, row: T, data: Record<string, unknown> = {}) => {
    await api.request({
      url: `/v1/${action.url!(row)}`,
      method: action.method ?? "post",
      data: { ...action.body?.(row), ...data },
    });
    await refresh();
  };

  const runAction = async (action: RowAction<T>, row: T) => {
    if (action.run) return action.run(row);
    if (action.fields) return setPending({ action, row });
    if (action.confirm && !window.confirm(action.confirm)) return;
    setError(null);
    try {
      await send(action, row);
    } catch (err) {
      setError(apiError(err));
    }
  };

  const rowActions: RowAction<T>[] = [
    ...(detail ? [{ label: "Ver ficha", run: (row: T) => setSelectedId(row.id) }] : []),
    ...actions.filter((action) => !action.permission || hasPermission(action.permission)),
    ...(allowed(can.edit) ? [{ label: "Editar", visible: editable, run: (row: T) => setForm({ row }) }] : []),
    ...(allowed(can.delete)
      ? [{ label: "Excluir", danger: true, method: "delete" as const, url: (row: T) => `${endpoint}/${row.id}`, confirm: "Tem certeza que deseja excluir este registro?" }]
      : []),
  ];
  const rows = list.data?.data ?? [];
  const selected = detail && rows.find((row) => row.id === selectedId);
  const selectRow = (event: MouseEvent, row: T) => {
    if (detail && !(event.target as HTMLElement).closest("button, a, input, [role=menu]")) setSelectedId(row.id === selectedId ? null : row.id);
  };
  const actionCell = (row: T) => {
    const available = rowActions.filter((action) => !action.visible || action.visible(row));
    if (available.length > 2) {
      return <RowMenu items={available.map((action) => ({ label: action.label, danger: action.danger, onSelect: () => runAction(action, row) }))} />;
    }
    return available.map((action) => (
      <button
        key={action.label}
        type="button"
        onClick={() => runAction(action, row)}
        className={`text-sm font-medium ${action.danger ? "text-red-600 hover:text-red-800" : "text-primary-600 hover:text-primary-800"}`}
      >
        {action.label}
      </button>
    ));
  };

  return (
    <div className="space-y-6">
      <PageHeader title={title} subtitle={subtitle}>
        {allowed(can.create) && (
          <button type="button" onClick={() => setForm({ row: null })} className={primaryButton}>
            <i className="fas fa-plus mr-2" />{newLabel}
          </button>
        )}
      </PageHeader>
      <ErrorBox message={error ?? (list.error ? apiError(list.error) : null)} />

      {(searchable || filters.length > 0) && (
        <Card className="p-4 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
          {searchable && (
            <div>
              <label htmlFor="search" className="block text-sm font-medium text-gray-700 mb-1">Pesquisar</label>
              <input id="search" type="search" value={search} onChange={(e) => { setSearch(e.target.value); setPage(1); }} className={inputClass} />
            </div>
          )}
          {filters.map((filter) => (
            <div key={filter.name}>
              <label htmlFor={`filter-${filter.name}`} className="block text-sm font-medium text-gray-700 mb-1">{filter.label}</label>
              <FieldInput
                id={`filter-${filter.name}`}
                emptyLabel="Todos"
                field={filter}
                values={filterValues}
                onChange={(value) => { setFilterValues((prev) => ({ ...prev, [filter.name]: value })); setPage(1); }}
              />
            </div>
          ))}
        </Card>
      )}

      <div className={selected ? "grid gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]" : ""}>
      <Card className="overflow-hidden self-start">
        {list.isLoading ? <Loading /> : (
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200">
              <thead className="bg-gray-50">
                <tr>
                  {columns.map((column) => (
                    <th key={column.header} className="px-5 py-3 text-left text-xs font-semibold text-slate-600">{column.header}</th>
                  ))}
                  {rowActions.length > 0 && <th className="px-5 py-3 text-right text-xs font-semibold text-slate-600">Ações</th>}
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-200">
                {rows.map((row) => (
                  <tr key={row.id} onClick={(event) => selectRow(event, row)} className={`${detail ? "cursor-pointer" : ""} ${row.id === selected?.id ? "bg-primary-50" : "hover:bg-slate-50"}`}>
                    {columns.map((column) => (
                      <td key={column.header} className="px-5 py-3 text-sm text-slate-700">{column.render(row) ?? "-"}</td>
                    ))}
                    {rowActions.length > 0 && (
                      <td className="px-5 py-3 text-right whitespace-nowrap space-x-3">
                        {actionCell(row)}
                      </td>
                    )}
                  </tr>
                ))}
                {rows.length === 0 && !list.error && (
                  <tr><td colSpan={columns.length + 1} className="px-6 py-12 text-center text-gray-500">Nenhum registro encontrado</td></tr>
                )}
              </tbody>
            </table>
          </div>
        )}
        {list.data && <Pagination page={page} lastPage={list.data.last_page} total={list.data.total} onChange={setPage} />}
      </Card>
      {detail && selected && <DetailPanel detail={detail(selected)} onClose={() => setSelectedId(null)} />}
      </div>

      {form && (
        <FormModal
          title={form.row ? "Editar" : newLabel}
          fields={fields}
          row={form.row && formRow(form.row)}
          editing={!!form.row}
          onClose={() => setForm(null)}
          onSubmit={async (payload) => {
            const data = transform(payload, !!form.row);
            await (form.row ? api.put(`/v1/${endpoint}/${form.row.id}`, data) : api.post(`/v1/${endpoint}`, data));
            await refresh();
          }}
        />
      )}
      {pending && (
        <FormModal
          title={pending.action.label}
          submitLabel="Confirmar"
          fields={pending.action.fields!(pending.row)}
          onClose={() => setPending(null)}
          onSubmit={(payload) => send(pending.action, pending.row, payload)}
        />
      )}
    </div>
  );
}

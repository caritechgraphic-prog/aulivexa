/**
 * Datas "Y-m-d" são mostradas tal como estão: passá-las por new Date() daria
 * o dia anterior em fusos a oeste de UTC.
 */
export function formatDate(value?: string | null): string {
  if (!value) return "-";
  const dateOnly = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (dateOnly) return `${dateOnly[3]}/${dateOnly[2]}/${dateOnly[1]}`;
  return new Date(value).toLocaleDateString("pt-BR");
}

export function formatDateTime(value?: string | null): string {
  if (!value) return "-";
  return new Date(value).toLocaleString("pt-BR", { dateStyle: "short", timeStyle: "short" });
}

export function formatCurrency(value?: number | null): string {
  return `${new Intl.NumberFormat("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value ?? 0)} MT`;
}

/** Data local de hoje em "Y-m-d" (toISOString usaria a data em UTC). */
export function today(): string {
  return toLocalInput(new Date()).slice(0, 10);
}

/** Valor para um <input type="datetime-local"> na hora local. */
export function toLocalInput(date: Date): string {
  return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
}

import type { ReactNode } from "react";
import { Link } from "react-router-dom";

export const inputClass =
  "w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30 focus:border-primary-500 disabled:bg-slate-100";
export const primaryButton =
  "inline-flex items-center justify-center px-4 py-2 text-sm font-medium bg-primary-600 text-white rounded-lg shadow-sm hover:bg-primary-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed";
export const secondaryButton =
  "inline-flex items-center justify-center px-4 py-2 text-sm font-medium border border-slate-300 bg-white text-slate-700 rounded-lg hover:bg-gray-50 transition-colors disabled:opacity-50 disabled:cursor-not-allowed";

export function PageHeader({ title, subtitle, children }: { title: string; subtitle?: string; children?: ReactNode }) {
  return (
    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 className="text-2xl font-bold text-gray-900">{title}</h1>
        {subtitle && <p className="text-gray-600 mt-1">{subtitle}</p>}
      </div>
      {children}
    </div>
  );
}

export function Card({ children, className = "" }: { children: ReactNode; className?: string }) {
  return <div className={`bg-white rounded-xl shadow-sm border border-slate-200 ${className}`}>{children}</div>;
}

export function StatCard({ label, value, icon, note, tone = "blue", to }: { label: string; value: ReactNode; icon: string; note?: string; tone?: "blue" | "red"; to?: string }) {
  const content = (
    <>
      <span className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg ${tone === "red" ? "bg-red-50 text-red-600" : "bg-primary-50 text-primary-600"}`}>
        <i className={`fas ${icon}`} />
      </span>
      <span className="min-w-0">
        <span className="block text-sm text-slate-500">{label}</span>
        <span className="block text-2xl font-semibold text-slate-900">{value}</span>
        {note && <span className={`block text-xs ${tone === "red" ? "font-medium text-red-700" : "text-slate-500"}`}>{note}</span>}
      </span>
    </>
  );
  const style = "flex items-start gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm";
  return to ? <Link to={to} className={`${style} transition hover:border-primary-300 hover:shadow-md`}>{content}</Link> : <div className={style}>{content}</div>;
}

export function Avatar({ name, large = false }: { name: string; large?: boolean }) {
  const words = name.trim().split(/\s+/);
  const initials = (words[0]?.charAt(0) ?? "") + (words.length > 1 ? words[words.length - 1].charAt(0) : "");
  return (
    <span aria-hidden="true" className={`flex shrink-0 items-center justify-center rounded-full bg-primary-100 font-semibold uppercase text-primary-800 ${large ? "h-12 w-12 text-base" : "h-9 w-9 text-xs"}`}>
      {initials}
    </span>
  );
}

/** Pessoa numa tabela: iniciais, nome e uma linha secundária. */
export function Person({ name, detail }: { name?: string; detail?: ReactNode }) {
  return (
    <div className="flex items-center gap-3">
      <Avatar name={name ?? ""} />
      <div><p className="font-medium text-slate-900">{name}</p>{detail && <p className="text-slate-500">{detail}</p>}</div>
    </div>
  );
}

export function ErrorBox({ message }: { message: string | null }) {
  return message ? (
    <div role="alert" className="bg-red-50 text-red-700 p-3 rounded-lg text-sm">
      {message}
    </div>
  ) : null;
}

export function Loading() {
  return (
    <div className="p-12 text-center text-gray-500" role="status">
      <i className="fas fa-spinner fa-spin text-3xl text-primary-500" />
      <p className="mt-4">Carregando...</p>
    </div>
  );
}

const TONES: Record<string, string> = {
  green: "bg-green-100 text-green-800",
  red: "bg-red-100 text-red-800",
  yellow: "bg-yellow-100 text-yellow-800",
  blue: "bg-blue-100 text-blue-800",
  gray: "bg-gray-100 text-gray-800",
};
const STATUS_TONES: Record<string, string> = {
  active: "green", paid: "green", present: "green", completed: "green", graduated: "blue", low: "gray", normal: "gray",
  pending: "yellow", partial: "yellow", late: "yellow", trial: "yellow", trialing: "yellow", medium: "yellow", open: "yellow", on_leave: "yellow",
  overdue: "red", absent: "red", suspended: "red", past_due: "red", dropped: "red", high: "red", urgent: "red", critical: "red", terminated: "red",
  transferred: "blue", excused: "blue", justified_absent: "blue",
};

export function Badge({ value, labels, tone }: { value: string; labels?: Record<string, string>; tone?: string }) {
  return (
    <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${TONES[tone ?? STATUS_TONES[value] ?? "gray"]}`}>
      {labels?.[value] ?? value}
    </span>
  );
}

export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
  return (
    <div className="fixed inset-0 z-[60] overflow-y-auto" role="dialog" aria-modal="true" aria-label={title}>
      <div className="flex min-h-full items-center justify-center p-4">
        <div className="fixed inset-0 bg-navy-900/60" onClick={onClose} />
        <div className="relative w-full max-w-2xl bg-white rounded-2xl shadow-xl">
          <div className="p-6 border-b border-gray-200 flex items-center justify-between">
            <h2 className="text-xl font-semibold text-gray-900">{title}</h2>
            <button type="button" onClick={onClose} aria-label="Fechar" className="text-gray-400 hover:text-gray-500">
              <i className="fas fa-times w-6 h-6" />
            </button>
          </div>
          <div className="p-6">{children}</div>
        </div>
      </div>
    </div>
  );
}

export function Pagination({ page, lastPage, total, onChange }: { page: number; lastPage: number; total: number; onChange: (page: number) => void }) {
  if (lastPage <= 1) return null;
  const button = "px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50";
  return (
    <div className="px-6 py-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-700">
      <span>Página {page} de {lastPage} ({total} registros)</span>
      <div className="flex space-x-2">
        <button type="button" className={button} disabled={page <= 1} onClick={() => onChange(page - 1)}>Anterior</button>
        <button type="button" className={button} disabled={page >= lastPage} onClick={() => onChange(page + 1)}>Próxima</button>
      </div>
    </div>
  );
}

export interface TabItem {
  id: string;
  label: string;
  content: ReactNode;
}

export function TabBar({ tabs, active, onChange }: { tabs: TabItem[]; active: string; onChange: (id: string) => void }) {
  return (
    <div className="border-b border-slate-200">
      <nav className="-mb-px flex flex-wrap" aria-label="Separadores">
        {tabs.map((tab) => (
          <button
            key={tab.id}
            type="button"
            onClick={() => onChange(tab.id)}
            className={`py-3 px-5 text-sm font-medium border-b-2 transition-colors ${
              tab.id === active ? "border-primary-600 text-primary-600" : "border-transparent text-gray-500 hover:text-gray-700"
            }`}
          >
            {tab.label}
          </button>
        ))}
      </nav>
    </div>
  );
}

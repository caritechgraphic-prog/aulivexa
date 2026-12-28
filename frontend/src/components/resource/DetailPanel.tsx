import type { ReactNode } from "react";
import { Avatar, Card } from "./ui";

export interface Detail {
  title: string;
  subtitle?: ReactNode;
  status?: ReactNode;
  items: [label: string, value: ReactNode][];
  /** Valor em destaque no fim, por exemplo o montante em dívida. */
  total?: [label: string, value: string];
}

export function DetailPanel({ detail, onClose }: { detail: Detail; onClose: () => void }) {
  return (
    <Card className="self-start p-5 xl:sticky xl:top-20">
      <div className="flex items-start gap-3">
        <Avatar name={detail.title} large />
        <div className="min-w-0 flex-1">
          <h2 className="font-semibold text-slate-900">{detail.title}</h2>
          <p className="text-sm text-slate-500">{detail.subtitle}</p>
          {detail.status && <div className="mt-2">{detail.status}</div>}
        </div>
        <button type="button" onClick={onClose} aria-label="Fechar detalhes" className="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"><i className="fas fa-times" /></button>
      </div>
      <dl className="mt-5 divide-y divide-slate-100 text-sm">
        {detail.items.map(([label, value]) => (
          <div key={label} className="flex justify-between gap-4 py-2.5">
            <dt className="shrink-0 text-slate-500">{label}</dt>
            <dd className="min-w-0 break-words text-right font-medium text-slate-900">{value || "-"}</dd>
          </div>
        ))}
      </dl>
      {detail.total && (
        <p className="mt-3 flex items-center justify-between rounded-lg bg-primary-50 px-4 py-3 text-sm text-slate-600">
          {detail.total[0]}<span className="text-lg font-semibold text-slate-900">{detail.total[1]}</span>
        </p>
      )}
    </Card>
  );
}

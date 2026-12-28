import { useState, type ReactNode } from "react";
import { Card } from "@/components/resource/ui";

/** Cartão de gráfico, com a alternativa em tabela para quem não o pode ver. */
export function ChartCard({ title, subtitle, rows, empty, className, children }: {
  title: string;
  subtitle?: string;
  rows?: [string, string][];
  empty?: string | false;
  className?: string;
  children: ReactNode;
}) {
  const [table, setTable] = useState(false);
  return (
    <Card className={`p-5 ${className ?? ""}`}>
      <div className="mb-4 flex items-start justify-between gap-4">
        <div>
          <h2 className="font-semibold text-slate-900">{title}</h2>
          {subtitle && <p className="text-sm text-slate-500">{subtitle}</p>}
        </div>
        {rows && !empty && (
          <button type="button" aria-pressed={table} onClick={() => setTable(!table)} className="shrink-0 text-xs font-medium text-primary-600 hover:text-primary-800">
            {table ? "Ver gráfico" : "Ver tabela"}
          </button>
        )}
      </div>
      {empty ? <p className="py-12 text-center text-sm text-slate-500">{empty}</p> : table && rows ? (
        <table className="w-full text-sm">
          <tbody className="divide-y divide-slate-100">
            {rows.map(([label, value]) => (
              <tr key={label}>
                <th scope="row" className="py-2 text-left font-normal text-slate-600">{label}</th>
                <td className="py-2 text-right font-medium tabular-nums text-slate-900">{value}</td>
              </tr>
            ))}
          </tbody>
        </table>
      ) : children}
    </Card>
  );
}

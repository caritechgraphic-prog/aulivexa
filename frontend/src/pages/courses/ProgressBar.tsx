import { percent } from "./types";

export function ProgressBar({ done, total, label }: { done: number; total: number; label: string }) {
  const value = percent(done, total);
  return (
    <div className="flex items-center gap-3">
      <div role="progressbar" aria-label={label} aria-valuenow={value} aria-valuemin={0} aria-valuemax={100} className="h-2 min-w-[4rem] flex-1 overflow-hidden rounded-full bg-slate-200">
        <div className={`h-full rounded-full ${value === 100 ? "bg-green-600" : "bg-primary-600"}`} style={{ width: `${value}%` }} />
      </div>
      <span className="w-10 text-right text-sm font-medium tabular-nums text-slate-700">{value}%</span>
    </div>
  );
}

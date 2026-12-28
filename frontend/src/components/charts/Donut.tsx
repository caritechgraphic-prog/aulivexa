import { useState } from "react";
import { foldSlices, type Slice } from "./scale";

const R = 60;
const LENGTH = 2 * Math.PI * R;

export function Donut({ slices, caption }: { slices: Slice[]; caption: string }) {
  const [active, setActive] = useState<string | null>(null);
  const parts = foldSlices(slices);
  const total = parts.reduce((sum, part) => sum + part.value, 0);
  const gap = parts.length > 1 ? 2 : 0;
  const percent = (value: number) => `${Math.round((value / total) * 100)}%`;
  const current = parts.find((part) => part.label === active);
  let offset = 0;

  return (
    <div className="flex flex-wrap items-center justify-center gap-6">
      <svg viewBox="0 0 160 160" className="h-40 w-40 shrink-0" role="img" aria-label={`${caption}: ${parts.map((p) => `${p.label} ${p.value} (${percent(p.value)})`).join(", ")}`}>
        <g transform="rotate(-90 80 80)">
          {parts.map((part) => {
            const size = (part.value / total) * LENGTH;
            const start = offset;
            offset += size;
            return (
              <circle
                key={part.label} cx={80} cy={80} r={R} fill="none" stroke={part.color}
                strokeWidth={active === part.label ? 26 : 22}
                strokeDasharray={`${Math.max(1, size - gap)} ${LENGTH}`} strokeDashoffset={-start}
                onPointerEnter={() => setActive(part.label)} onPointerLeave={() => setActive(null)}
              />
            );
          })}
        </g>
        <text x={80} y={80} textAnchor="middle" className="fill-slate-900 text-[26px] font-semibold">{current?.value ?? total}</text>
        <text x={80} y={98} textAnchor="middle" className="fill-slate-500 text-[11px]">{current ? percent(current.value) : caption}</text>
      </svg>
      <ul className="min-w-[9rem] flex-1 space-y-1 text-sm">
        {parts.map((part) => (
          <li
            key={part.label}
            className={`flex items-center gap-2 rounded-md px-2 py-1 ${active === part.label ? "bg-slate-100" : ""}`}
            onPointerEnter={() => setActive(part.label)} onPointerLeave={() => setActive(null)}
          >
            <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: part.color }} />
            <span className="flex-1 text-slate-600">{part.label}</span>
            <span className="font-semibold tabular-nums text-slate-900">{part.value}</span>
            <span className="w-9 text-right tabular-nums text-slate-500">{percent(part.value)}</span>
          </li>
        ))}
      </ul>
    </div>
  );
}

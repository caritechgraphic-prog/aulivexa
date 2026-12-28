import { useEffect, useRef, useState } from "react";
import { SERIES, ticks } from "./scale";

export interface MonthPoint {
  month: string;
  value: number;
}

const HEIGHT = 220;
const TOP = 16;
const BOTTOM = 28;

export const monthLabel = (month: string, style: "short" | "long" = "short") => {
  const [year, number] = month.split("-").map(Number);
  const text = new Date(year, number - 1, 1).toLocaleDateString("pt-BR", { month: style, ...(style === "long" && { year: "numeric" }) });
  return text.replace(".", "");
};

/** Uma série mensal, em área (evolução) ou colunas (valor de cada mês). */
export function MonthChart({ points, kind, name, format = String, axis = String }: {
  points: MonthPoint[];
  kind: "area" | "bar";
  name: string;
  format?: (value: number) => string;
  axis?: (value: number) => string;
}) {
  const box = useRef<HTMLDivElement>(null);
  const [width, setWidth] = useState(0);
  const [active, setActive] = useState<number | null>(null);

  useEffect(() => {
    const observer = new ResizeObserver(([entry]) => setWidth(entry.contentRect.width));
    observer.observe(box.current!);
    return () => observer.disconnect();
  }, []);

  const marks = ticks(Math.max(...points.map((p) => p.value)));
  const top = marks[marks.length - 1];
  const left = Math.max(...marks.map((mark) => axis(mark).length)) * 7 + 12;
  const slot = Math.max(0, width - left - 8) / points.length;
  const x = (i: number) => left + slot * (i + 0.5);
  const y = (value: number) => TOP + (HEIGHT - TOP - BOTTOM) * (1 - value / top);
  const base = y(0);
  const line = points.map((p, i) => `${i ? "L" : "M"}${x(i)},${y(p.value)}`).join("");
  const last = points.length - 1;
  const bar = Math.min(24, slot * 0.5);
  const shown = active === null ? null : points[active];

  return (
    <div ref={box} className="relative" style={{ height: HEIGHT }}>
      {width > 0 && (
        <svg width={width} height={HEIGHT} role="group" aria-label={name} className="block" onPointerLeave={() => setActive(null)}>
          {marks.map((mark) => (
            <g key={mark}>
              <line x1={left} x2={width} y1={y(mark)} y2={y(mark)} stroke="#e2e8f0" />
              <text x={left - 8} y={y(mark) + 4} textAnchor="end" className="fill-slate-500 text-[11px] tabular-nums">{axis(mark)}</text>
            </g>
          ))}
          {kind === "area" && (
            <>
              <path d={`${line}L${x(last)},${base}L${x(0)},${base}Z`} fill={SERIES[0]} opacity={0.1} />
              {active !== null && <line x1={x(active)} x2={x(active)} y1={TOP} y2={base} stroke="#94a3b8" />}
              <path d={line} fill="none" stroke={SERIES[0]} strokeWidth={2} strokeLinejoin="round" strokeLinecap="round" />
              <circle cx={x(active ?? last)} cy={y(points[active ?? last].value)} r={5} fill={SERIES[0]} stroke="#fff" strokeWidth={2} />
            </>
          )}
          {kind === "bar" && points.map((p, i) => {
            const height = base - y(p.value);
            const r = Math.min(4, height);
            return height > 0 && (
              <path
                key={p.month}
                d={`M${x(i) - bar / 2},${base}v${r - height}q0,${-r} ${r},${-r}h${bar - 2 * r}q${r},0 ${r},${r}v${height - r}Z`}
                fill={SERIES[0]}
                opacity={active === null || active === i ? 1 : 0.55}
              />
            );
          })}
          {points.map((p, i) => (
            <g key={p.month}>
              <text x={x(i)} y={HEIGHT - 8} textAnchor="middle" className="fill-slate-500 text-[11px]">{monthLabel(p.month)}</text>
              <rect
                x={left + slot * i} y={0} width={slot} height={HEIGHT} fill="transparent" tabIndex={0} role="img"
                aria-label={`${monthLabel(p.month, "long")}: ${format(p.value)}`}
                className="outline-none focus-visible:stroke-primary-500"
                onPointerEnter={() => setActive(i)} onFocus={() => setActive(i)} onBlur={() => setActive(null)}
              />
            </g>
          ))}
        </svg>
      )}
      {shown && active !== null && (
        <div
          className="pointer-events-none absolute z-10 whitespace-nowrap rounded-lg bg-navy-900 px-3 py-2 text-xs text-slate-300 shadow-lg"
          style={{ left: Math.min(Math.max(x(active), 70), width - 70), top: Math.max(0, y(shown.value) - 62), transform: "translateX(-50%)" }}
        >
          <p className="text-sm font-semibold text-white">{format(shown.value)}</p>
          <p>{monthLabel(shown.month, "long")}</p>
        </div>
      )}
    </div>
  );
}

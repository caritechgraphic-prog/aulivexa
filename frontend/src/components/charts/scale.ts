/** Paleta categórica validada (contraste e daltonismo) sobre fundo branco; a ordem é fixa. */
export const SERIES = ["#2563eb", "#0d9488", "#d97706", "#7c3aed"];
export const OTHER = "#94a3b8";

export interface Slice {
  label: string;
  value: number;
}

/** Marcas "redondas" do eixo Y, de zero até cobrir o máximo. */
export function ticks(max: number, count = 4): number[] {
  if (max <= 0) return [0, 1];
  const raw = max / count;
  const power = 10 ** Math.floor(Math.log10(raw));
  const step = Math.max(1, ([1, 2, 5, 10].find((n) => n * power >= raw) ?? 10) * power);
  return Array.from({ length: Math.ceil(max / step) + 1 }, (_, i) => i * step);
}

/** Mantém as maiores fatias e junta as restantes em "Outros". */
export function foldSlices(slices: Slice[], limit = SERIES.length): (Slice & { color: string })[] {
  const colored = slices.slice(0, limit).map((slice, i) => ({ ...slice, color: SERIES[i] }));
  const rest = slices.slice(limit).reduce((sum, slice) => sum + slice.value, 0);
  return rest > 0 ? [...colored, { label: "Outros", value: rest, color: OTHER }] : colored;
}

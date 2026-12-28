import { describe, expect, it } from "vitest";
import { foldSlices, ticks } from "./scale";

describe("ticks", () => {
  it("usa passos redondos e cobre o máximo", () => {
    expect(ticks(0)).toEqual([0, 1]);
    expect(ticks(5)).toEqual([0, 2, 4, 6]);
    expect(ticks(1248)).toEqual([0, 500, 1000, 1500]);
  });
});

describe("foldSlices", () => {
  it("junta o excedente em Outros sem perder valores", () => {
    const folded = foldSlices([5, 4, 3, 2, 1, 1].map((value, i) => ({ label: `N${i}`, value })));
    expect(folded).toHaveLength(5);
    expect(folded[4]).toMatchObject({ label: "Outros", value: 2 });
  });
});

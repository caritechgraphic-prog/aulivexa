import { describe, expect, it } from "vitest";
import { isModuleOn } from "./modules";

describe("isModuleOn", () => {
  const modules = [
    { name: "academic", enabled: false, dependencies: [] },
    { name: "students", enabled: true, dependencies: ["academic"] },
    { name: "finance", enabled: true, dependencies: ["students"] },
    { name: "communication", enabled: true, dependencies: [] },
  ];

  it("desliga em cadeia os módulos dependentes", () => {
    expect(["academic", "students", "finance", "communication"].map((name) => isModuleOn(name, modules))).toEqual([false, false, false, true]);
  });
});

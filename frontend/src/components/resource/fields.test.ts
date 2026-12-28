import { describe, expect, it } from "vitest";
import { formatDate } from "@/lib/format";
import { initialValues, toPayload, type Field } from "./fields";

const fields: Field[] = [
  { name: "name", label: "Nome" },
  { name: "amount", label: "Valor", type: "number" },
  { name: "password", label: "Senha", type: "password" },
  { name: "features", label: "Recursos", type: "lines" },
  { name: "roles", label: "Papéis", type: "multiselect", when: (values) => values.name === "x" },
];

describe("formulários", () => {
  it("omite campos vazios na criação e limpa-os na edição, exceto a senha", () => {
    const values = { ...initialValues(fields), name: "Ana", features: "A\n\n B " };
    expect(toPayload(fields, values, false)).toEqual({ name: "Ana", features: ["A", "B"] });
    expect(toPayload(fields, values, true)).toEqual({ name: "Ana", amount: null, features: ["A", "B"] });
  });

  it("preenche o formulário com o registo a editar e converte números", () => {
    const values = initialValues(fields, { name: "x", amount: 10.5, features: ["A"], roles: ["admin"] });
    expect(toPayload(fields, values, true)).toEqual({ name: "x", amount: 10.5, features: ["A"], roles: ["admin"] });
  });
});

it("mostra datas sem deslocar o dia", () => {
  expect(formatDate("2026-03-01")).toBe("01/03/2026");
  expect(formatDate(null)).toBe("-");
});

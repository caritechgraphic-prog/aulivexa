import type { Option } from "@/lib/labels";
import type { Params } from "@/lib/resource";
import { toLocalInput } from "@/lib/format";

export type FieldValue = string | boolean | string[];
export type FormValues = Record<string, FieldValue>;

/** Opções de um select carregadas da API. */
export interface OptionSource {
  url: string;
  label: (row: Record<string, never>) => string;
  value?: string;
  params?: (values: FormValues) => Params;
  /** Pesquisa no servidor, para listas que podem ultrapassar uma página. */
  search?: boolean;
}

export interface Field {
  name: string;
  label: string;
  type?: "text" | "email" | "password" | "tel" | "number" | "date" | "time" | "datetime" | "textarea" | "lines" | "select" | "multiselect" | "checkbox" | "color";
  options?: Option[];
  source?: OptionSource;
  required?: boolean;
  default?: FieldValue;
  hint?: string;
  wide?: boolean;
  createOnly?: boolean;
  editOnly?: boolean;
  when?: (values: FormValues) => boolean;
}

export function initialValues(fields: Field[], row?: object | null): FormValues {
  return Object.fromEntries(
    fields.map((field) => {
      const value = row ? (row as Record<string, unknown>)[field.name] : undefined;
      const empty: FieldValue = field.type === "checkbox" ? false : field.type === "multiselect" ? [] : "";
      if (value === undefined || value === null) return [field.name, row ? empty : field.default ?? empty];
      if (field.type === "checkbox") return [field.name, Boolean(value)];
      if (field.type === "multiselect") return [field.name, value as string[]];
      if (field.type === "lines") return [field.name, (value as string[]).join("\n")];
      if (field.type === "datetime") return [field.name, toLocalInput(new Date(String(value)))];
      return [field.name, String(value)];
    })
  );
}

/** Converte o formulário no corpo do pedido; na criação omite campos vazios. */
export function toPayload(fields: Field[], values: FormValues, editing: boolean): Record<string, unknown> {
  const payload: Record<string, unknown> = {};
  for (const field of fields) {
    if (field.when && !field.when(values)) continue;
    const value = values[field.name];
    if (value === "") {
      if (editing && field.type !== "password") payload[field.name] = null;
    } else if (field.type === "number") {
      payload[field.name] = Number(value);
    } else if (field.type === "lines") {
      payload[field.name] = String(value).split("\n").map((line) => line.trim()).filter(Boolean);
    } else if (field.type === "datetime") {
      payload[field.name] = new Date(String(value)).toISOString();
    } else {
      payload[field.name] = value;
    }
  }
  return payload;
}

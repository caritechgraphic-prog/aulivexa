import { useState } from "react";
import type { Field, FieldValue, FormValues } from "./fields";
import { useDebounced, useOptions } from "./hooks";
import { inputClass } from "./ui";

interface Props {
  field: Field;
  values: FormValues;
  onChange: (value: FieldValue) => void;
  emptyLabel?: string;
  id: string;
}

export function FieldInput({ field, values, onChange, id, emptyLabel = "Selecione..." }: Props) {
  const [search, setSearch] = useState("");
  const loaded = useOptions(field.source, values, useDebounced(search));
  const value = values[field.name];
  const choices = field.options ?? loaded.options;
  const common = { id, name: field.name, required: field.required, className: inputClass };

  if (field.type === "checkbox") {
    return (
      <input id={id} type="checkbox" checked={Boolean(value)} onChange={(e) => onChange(e.target.checked)} className="h-4 w-4 text-primary-600 border-gray-300 rounded" />
    );
  }
  if (field.type === "multiselect") {
    const selected = value as string[];
    return (
      <div className="max-h-40 overflow-y-auto border border-gray-300 rounded-md p-2 space-y-1">
        {choices.map((option) => (
          <label key={option.value} className="flex items-center text-sm">
            <input
              type="checkbox"
              className="mr-2"
              checked={selected.includes(option.value)}
              onChange={(e) => onChange(e.target.checked ? [...selected, option.value] : selected.filter((v) => v !== option.value))}
            />
            {option.label}
          </label>
        ))}
        {choices.length === 0 && <p className="text-sm text-gray-500">{loaded.isLoading ? "Carregando..." : "Sem opções"}</p>}
      </div>
    );
  }
  if (field.type === "select") {
    // O valor atual pode não estar na página de resultados da pesquisa.
    const missing = value !== "" && !choices.some((option) => option.value === value);
    return (
      <>
        {field.source?.search && (
          <input type="search" aria-label={`Pesquisar ${field.label}`} placeholder="Pesquisar..." value={search} onChange={(e) => setSearch(e.target.value)} className={`${inputClass} mb-1`} />
        )}
        <select {...common} value={String(value)} onChange={(e) => onChange(e.target.value)}>
          <option value="">{loaded.isLoading ? "Carregando..." : loaded.isError ? "Erro ao carregar as opções" : emptyLabel}</option>
          {missing && <option value={String(value)}>(valor atual)</option>}
          {choices.map((option) => (
            <option key={option.value} value={option.value}>{option.label}</option>
          ))}
        </select>
      </>
    );
  }
  if (field.type === "textarea" || field.type === "lines") {
    return <textarea {...common} rows={4} value={String(value)} onChange={(e) => onChange(e.target.value)} />;
  }
  return (
    <input
      {...common}
      type={field.type === "datetime" ? "datetime-local" : field.type ?? "text"}
      step={field.type === "number" ? "any" : undefined}
      autoComplete={field.type === "password" ? "new-password" : undefined}
      value={String(value)}
      onChange={(e) => onChange(e.target.value)}
    />
  );
}

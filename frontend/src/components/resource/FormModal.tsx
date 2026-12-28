import { useState, type FormEvent } from "react";
import { apiError } from "@/lib/resource";
import { FieldInput } from "./FieldInput";
import { initialValues, toPayload, type Field, type FormValues } from "./fields";
import { ErrorBox, Modal, primaryButton, secondaryButton } from "./ui";

interface Props {
  title: string;
  fields: Field[];
  row?: object | null;
  editing?: boolean;
  submitLabel?: string;
  onSubmit: (payload: Record<string, unknown>) => Promise<unknown>;
  onClose: () => void;
}

export function FormModal({ title, fields, row, editing = false, submitLabel = "Salvar", onSubmit, onClose }: Props) {
  const usable = fields.filter((field) => (editing ? !field.createOnly : !field.editOnly));
  const [values, setValues] = useState<FormValues>(() => initialValues(usable, row));
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    setError(null);
    setSaving(true);
    try {
      await onSubmit(toPayload(usable, values, editing));
      onClose();
    } catch (err) {
      setError(apiError(err));
      setSaving(false);
    }
  };

  return (
    <Modal title={title} onClose={onClose}>
      <form onSubmit={handleSubmit} className="space-y-4">
        <ErrorBox message={error} />
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {usable
            .filter((field) => !field.when || field.when(values))
            .map((field) => {
              const id = `field-${field.name}`;
              const wide = field.wide || ["textarea", "lines", "multiselect"].includes(field.type ?? "");
              return (
                <div key={field.name} className={wide ? "md:col-span-2" : ""}>
                  <label htmlFor={id} className="block text-sm font-medium text-gray-700 mb-1">
                    {field.label}{field.required && " *"}
                  </label>
                  <FieldInput id={id} field={field} values={values} onChange={(value) => setValues((prev) => ({ ...prev, [field.name]: value }))} />
                  {field.hint && <p className="mt-1 text-xs text-gray-500">{field.hint}</p>}
                </div>
              );
            })}
        </div>
        <div className="flex justify-end space-x-4 pt-4 border-t border-gray-200">
          <button type="button" onClick={onClose} className={secondaryButton}>Cancelar</button>
          <button type="submit" disabled={saving} className={primaryButton}>{saving ? "Salvando..." : submitLabel}</button>
        </div>
      </form>
    </Modal>
  );
}

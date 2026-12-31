import type { FormEvent } from "react";
import { PageLoader } from "@/components/PageLoader";
import { Card, ErrorBox, inputClass, PageHeader, primaryButton, secondaryButton } from "@/components/resource/ui";
import { useContact, useSaveContact, type Contact } from "@/hooks/useContact";
import { apiError } from "@/lib/resource";

const FIELDS: { name: keyof Contact; label: string; type: string; hint: string }[] = [
  { name: "whatsapp", label: "WhatsApp", type: "tel", hint: "Usado nos botões de pedir demonstração. Exemplo: +258 84 123 4567" },
  { name: "phone", label: "Telefone", type: "tel", hint: "Com o indicativo do país" },
  { name: "email", label: "Email", type: "email", hint: "Usado nos botões se não houver WhatsApp" },
  { name: "address", label: "Endereço", type: "text", hint: "Opcional" },
];

export function ContactPage() {
  const { data, error } = useContact();
  const save = useSaveContact();
  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    save.mutate(Object.fromEntries(new FormData(event.currentTarget)));
  };

  if (error) return <ErrorBox message={apiError(error)} />;
  if (!data) return <PageLoader />;

  return (
    <div className="space-y-6">
      <PageHeader title="Contactos do site" subtitle="Aparecem na página pública. Um campo vazio não é mostrado.">
        <a href="/?ver=site" target="_blank" rel="noreferrer" className={secondaryButton}>Ver página pública</a>
      </PageHeader>
      <Card className="max-w-2xl p-6">
        <form onSubmit={submit} className="space-y-5">
          <ErrorBox message={save.error ? apiError(save.error) : null} />
          {save.isSuccess && <div role="status" className="rounded-lg bg-green-50 p-3 text-sm text-green-700">Contactos guardados.</div>}
          {FIELDS.map((field) => (
            <div key={field.name}>
              <label htmlFor={field.name} className="mb-1 block text-sm font-medium text-slate-700">{field.label}</label>
              <input id={field.name} name={field.name} type={field.type} defaultValue={data[field.name] ?? ""} aria-describedby={`${field.name}-hint`} className={inputClass} />
              <p id={`${field.name}-hint`} className="mt-1 text-sm text-slate-500">{field.hint}</p>
            </div>
          ))}
          <button type="submit" disabled={save.isPending} className={primaryButton}>Guardar</button>
        </form>
      </Card>
    </div>
  );
}

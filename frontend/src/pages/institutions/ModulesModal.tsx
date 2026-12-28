import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { ErrorBox, Loading, Modal, primaryButton, secondaryButton } from "@/components/resource/ui";
import { MODULES } from "@/lib/labels";
import { isModuleOn, type ModuleOption } from "@/lib/modules";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";

export function ModulesModal({ institution, onClose }: { institution: { id: string; name: string }; onClose: () => void }) {
  const url = `/v1/institutions/${institution.id}/modules`;
  const [changes, setChanges] = useState<Record<string, boolean>>({});
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const loaded = useQuery({
    queryKey: ["institution-modules", institution.id],
    queryFn: async () => (await api.get<{ modules: ModuleOption[] }>(url)).data.modules,
    gcTime: 0,
    refetchOnWindowFocus: false,
  });
  const modules = (loaded.data ?? []).map((module) => ({ ...module, enabled: changes[module.name] ?? module.enabled }));
  const label = (name: string) => MODULES[name] ?? name;

  const save = async () => {
    setSaving(true);
    setError(null);
    try {
      await api.put(url, { modules: modules.filter((module) => module.enabled).map((module) => module.name) });
      onClose();
    } catch (err) {
      setError(apiError(err));
      setSaving(false);
    }
  };

  return (
    <Modal title={`Módulos de ${institution.name}`} onClose={onClose}>
      <ErrorBox message={error ?? (loaded.error ? apiError(loaded.error) : null)} />
      {loaded.isLoading && <Loading />}
      <p className="text-sm text-gray-600 mb-4">Os módulos desligados deixam de estar acessíveis nesta instituição. Os dados não são apagados.</p>
      <ul className="space-y-3">
        {modules.map((module) => {
          const missing = module.dependencies.filter((name) => !isModuleOn(name, modules));
          return (
            <li key={module.name}>
              <label className="flex items-center gap-3 text-gray-900">
                <input
                  type="checkbox"
                  checked={module.enabled && missing.length === 0}
                  disabled={missing.length > 0}
                  onChange={(e) => setChanges((prev) => ({ ...prev, [module.name]: e.target.checked }))}
                />
                <span className={missing.length > 0 ? "text-gray-400" : ""}>{label(module.name)}</span>
                {missing.length > 0 && <span className="text-xs text-gray-500">Requer: {missing.map(label).join(", ")}</span>}
              </label>
            </li>
          );
        })}
      </ul>
      <div className="mt-6 flex justify-end gap-3">
        <button type="button" onClick={onClose} className={secondaryButton}>Cancelar</button>
        <button type="button" onClick={save} disabled={saving || !loaded.data} className={primaryButton}>{saving ? "A guardar..." : "Guardar"}</button>
      </div>
    </Modal>
  );
}

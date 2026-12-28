import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, primaryButton } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDate } from "@/lib/format";
import { INSTITUTION_STATUS as STATUS, options } from "@/lib/labels";
import { ModulesModal } from "./ModulesModal";

interface Institution {
  id: string;
  name: string;
  slug: string;
  email: string;
  phone?: string;
  status: string;
  created_at: string;
  users_count: number;
  branches_count: number;
}

export function InstitutionsPage() {
  const navigate = useNavigate();
  const { selectTenant } = useAuth();
  const [configuring, setConfiguring] = useState<Institution | null>(null);
  return (
    <div className="space-y-4">
      <div className="flex justify-end">
        <button type="button" onClick={() => navigate("/institutions/new")} className={primaryButton}><i className="fas fa-plus mr-2" />Nova Instituição</button>
      </div>
      <ResourcePage<Institution>
        title="Instituições"
        subtitle="Gerencie as instituições da plataforma"
        endpoint="institutions"
        searchable
        can={{ delete: "institutions.delete" }}
        filters={[{ name: "status", label: "Status", type: "select", options: options(STATUS) }]}
        columns={[
          { header: "Instituição", render: (i) => <><p className="font-medium">{i.name}</p><p className="text-gray-500">{i.slug}</p></> },
          { header: "Contato", render: (i) => <><p>{i.email}</p><p className="text-gray-500">{i.phone}</p></> },
          { header: "Utilizadores", render: (i) => i.users_count },
          { header: "Filiais", render: (i) => i.branches_count },
          { header: "Status", render: (i) => <Badge value={i.status} labels={STATUS} /> },
          { header: "Criada em", render: (i) => formatDate(i.created_at) },
        ]}
        actions={[
          { label: "Entrar", run: (i) => { selectTenant(i.id); navigate("/dashboard"); } },
          { label: "Editar", run: (i) => navigate(`/institutions/${i.id}/edit`) },
          { label: "Módulos", run: setConfiguring },
          { label: "Suspender", danger: true, visible: (i) => ["active", "trial"].includes(i.status), url: (i) => `institutions/${i.id}/suspend`, confirm: "Os utilizadores desta instituição deixarão de ter acesso. Continuar?" },
          { label: "Ativar", visible: (i) => i.status !== "active", url: (i) => `institutions/${i.id}/activate` },
        ]}
      />
      {configuring && <ModulesModal institution={configuring} onClose={() => setConfiguring(null)} />}
    </div>
  );
}

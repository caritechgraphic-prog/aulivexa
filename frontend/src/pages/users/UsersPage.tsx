import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { formatDateTime } from "@/lib/format";
import { options, ROLES, STAFF_ROLES } from "@/lib/labels";

interface UserRow {
  id: string;
  name: string;
  email: string;
  role: string;
  is_active: boolean;
  last_login_at?: string;
}

export function UsersPage() {
  return (
    <ResourcePage<UserRow>
      title="Utilizadores"
      subtitle="Contas de funcionários e encarregados. Alunos e professores são criados nos seus módulos."
      endpoint="users"
      newLabel="Novo Utilizador"
      searchable
      can={{ create: "users.create", edit: "users.edit", delete: "users.delete" }}
      filters={[{ name: "role", label: "Papel", type: "select", options: options(ROLES) }]}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "email", label: "Email", type: "email", required: true },
        { name: "phone", label: "Telefone", type: "tel" },
        { name: "role", label: "Papel", type: "select", options: options(STAFF_ROLES), required: true, when: (v) => v.role !== "student" && v.role !== "teacher" },
        { name: "password", label: "Senha", type: "password", hint: "Mínimo 8 caracteres. Vazio na edição: mantém a atual" },
        { name: "is_active", label: "Conta ativa", type: "checkbox", default: true },
      ]}
      columns={[
        { header: "Nome", render: (u) => <><p className="font-medium">{u.name}</p><p className="text-gray-500">{u.email}</p></> },
        { header: "Papel", render: (u) => ROLES[u.role] ?? u.role },
        { header: "Último acesso", render: (u) => formatDateTime(u.last_login_at) },
        { header: "Conta", render: (u) => <Badge value={u.is_active ? "Ativa" : "Inativa"} tone={u.is_active ? "green" : "gray"} /> },
      ]}
    />
  );
}

import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { formatCurrency, formatDate, today } from "@/lib/format";
import { EXPENSE_STATUS, options, PAYMENT_METHOD } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Expense {
  id: string;
  name: string;
  amount: number;
  expense_date: string;
  supplier?: string;
  status: string;
  category?: { name: string };
}
interface Category {
  id: string;
  name: string;
  description?: string;
  color?: string;
}

export function ExpensesTab() {
  return (
    <ResourcePage<Expense>
      title="Despesas"
      endpoint="expenses"
      newLabel="Nova Despesa"
      searchable
      can={{ create: "finance.create", edit: "finance.edit", delete: "finance.delete" }}
      filters={[
        { name: "category_id", label: "Categoria", type: "select", source: sources.expenseCategories },
        { name: "status", label: "Status", type: "select", options: options(EXPENSE_STATUS) },
      ]}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "category_id", label: "Categoria", type: "select", source: sources.expenseCategories, required: true },
        { name: "amount", label: "Valor", type: "number", required: true },
        { name: "expense_date", label: "Data", type: "date", required: true, default: today() },
        { name: "payment_method", label: "Método", type: "select", options: options(PAYMENT_METHOD), required: true, default: "cash" },
        { name: "status", label: "Status", type: "select", options: options(EXPENSE_STATUS), required: true, default: "pending" },
        { name: "supplier", label: "Fornecedor" },
        { name: "document_number", label: "Nº do documento" },
        { name: "description", label: "Descrição", type: "textarea" },
      ]}
      columns={[
        { header: "Data", render: (e) => formatDate(e.expense_date) },
        { header: "Despesa", render: (e) => <span className="font-medium">{e.name}</span> },
        { header: "Categoria", render: (e) => e.category?.name },
        { header: "Fornecedor", render: (e) => e.supplier },
        { header: "Valor", render: (e) => formatCurrency(e.amount) },
        { header: "Status", render: (e) => <Badge value={e.status} labels={EXPENSE_STATUS} /> },
      ]}
    />
  );
}

export function ExpenseCategoriesTab() {
  return (
    <ResourcePage<Category>
      title="Categorias de despesa"
      endpoint="expense-categories"
      newLabel="Nova Categoria"
      can={{ create: "finance.create", edit: "finance.edit", delete: "finance.delete" }}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "color", label: "Cor", type: "color", required: true, default: "#3b82f6" },
        { name: "description", label: "Descrição", type: "textarea" },
      ]}
      columns={[
        { header: "Nome", render: (c) => <span className="flex items-center"><span className="w-3 h-3 rounded-full mr-2" style={{ backgroundColor: c.color }} />{c.name}</span> },
        { header: "Descrição", render: (c) => c.description },
      ]}
    />
  );
}

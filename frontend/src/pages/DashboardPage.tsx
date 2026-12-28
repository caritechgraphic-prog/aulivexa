import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { ChartCard } from "@/components/charts/ChartCard";
import { Donut } from "@/components/charts/Donut";
import { MonthChart, monthLabel, type MonthPoint } from "@/components/charts/MonthChart";
import type { Slice } from "@/components/charts/scale";
import { Badge, Card, ErrorBox, Loading, PageHeader, StatCard } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatCurrency, formatDate } from "@/lib/format";
import { INSTITUTION_STATUS, PRIORITY } from "@/lib/labels";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";

interface ClassToday {
  id: string;
  start_time: string;
  end_time: string;
  subject?: string;
  class_group?: string;
  classroom?: string;
  teacher?: string;
}

interface Dashboard {
  platform?: Record<"institutions" | "active_institutions" | "active_subscriptions" | "open_invoices", number>;
  tenant?: Partial<Record<"students" | "new_students" | "teachers" | "class_groups" | "pending_fees" | "overdue_fees", number>> & {
    attendance_rate_today?: number | null;
  };
  charts?: {
    student_growth?: MonthPoint[];
    students_by_level?: Slice[];
    revenue?: MonthPoint[];
    institution_growth?: MonthPoint[];
    institutions_by_status?: Slice[];
  };
  today?: { classes?: number; assessments?: number; absences?: number; schedule?: ClassToday[] };
  announcements?: { id: string; title: string; summary?: string; priority: string; published_at: string }[] | null;
}

interface Stat {
  label: string;
  value: string | number | undefined;
  icon: string;
  to: string;
  note?: string;
  tone?: "blue" | "red";
}

const money = (value: number) => new Intl.NumberFormat("pt-BR", { notation: "compact" }).format(value);
const monthRows = (points: MonthPoint[], format: (value: number) => string = String): [string, string][] =>
  points.map((point) => [monthLabel(point.month, "long"), format(point.value)]);
const sliceRows = (slices: Slice[]): [string, string][] => slices.map((slice) => [slice.label, String(slice.value)]);

function ListCard({ title, to, children }: { title: string; to: string; children: ReactNode }) {
  return (
    <Card>
      <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <h2 className="font-semibold text-slate-900">{title}</h2>
        <Link to={to} className="text-xs font-medium text-primary-600 hover:text-primary-800">Ver todos</Link>
      </div>
      {children}
    </Card>
  );
}

function Glance({ today }: { today: NonNullable<Dashboard["today"]> }) {
  const items = [
    { label: "Aulas hoje", value: today.classes, icon: "fa-calendar-day", to: "/timetables" },
    { label: "Avaliações em 7 dias", value: today.assessments, icon: "fa-clipboard-check", to: "/assessments" },
    { label: "Ausências hoje", value: today.absences, icon: "fa-user-times", to: "/attendances" },
  ].filter((item) => item.value !== undefined);
  if (items.length === 0) return null;
  return (
    <Card className="p-5">
      <h2 className="mb-3 font-semibold text-slate-900">Hoje em resumo</h2>
      <ul className="divide-y divide-slate-100">
        {items.map((item) => (
          <li key={item.label}>
            <Link to={item.to} className="flex items-center gap-3 py-3 text-sm text-slate-600 hover:text-primary-700">
              <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><i className={`fas ${item.icon}`} /></span>
              <span className="flex-1">{item.label}</span>
              <span className="text-lg font-semibold text-slate-900">{item.value}</span>
            </Link>
          </li>
        ))}
      </ul>
    </Card>
  );
}

export function DashboardPage() {
  const { user, hasPermission } = useAuth();
  const { data, isLoading, error } = useQuery({
    queryKey: ["dashboard"],
    queryFn: async () => (await api.get<Dashboard>("/v1/dashboard")).data,
  });
  const { platform, tenant, charts = {}, today = {} } = data ?? {};

  const stats: Stat[] = platform
    ? [
        { label: "Instituições", value: platform.institutions, icon: "fa-university", to: "/institutions" },
        { label: "Instituições ativas", value: platform.active_institutions, icon: "fa-check-circle", to: "/institutions" },
        { label: "Assinaturas ativas", value: platform.active_subscriptions, icon: "fa-credit-card", to: "/subscriptions" },
        { label: "Faturas em aberto", value: formatCurrency(platform.open_invoices), icon: "fa-file-invoice", to: "/invoices" },
      ]
    : [
        { label: "Alunos ativos", value: tenant?.students, icon: "fa-user-graduate", to: "/students", note: tenant?.new_students ? `+${tenant.new_students} este mês` : "Sem entradas este mês" },
        { label: "Professores", value: tenant?.teachers, icon: "fa-chalkboard-teacher", to: "/teachers" },
        { label: "Turmas", value: hasPermission("academic.view") ? tenant?.class_groups : undefined, icon: "fa-school", to: "/academic" },
        {
          label: "Presença hoje",
          value: tenant?.attendance_rate_today === undefined ? undefined : tenant.attendance_rate_today === null ? "-" : `${tenant.attendance_rate_today}%`,
          note: tenant?.attendance_rate_today === null ? "Sem registros" : undefined,
          icon: "fa-user-check", to: "/attendances",
        },
        {
          label: "Taxas em aberto", value: tenant?.pending_fees === undefined ? undefined : formatCurrency(tenant.pending_fees), icon: "fa-coins", to: "/finance",
          note: tenant?.overdue_fees ? `${tenant.overdue_fees} vencida${tenant.overdue_fees > 1 ? "s" : ""}` : "Nenhuma vencida", tone: tenant?.overdue_fees ? "red" : "blue",
        },
      ];
  const visible = stats.filter((stat) => stat.value !== undefined);
  const growth = charts.student_growth ?? charts.institution_growth;
  const byStatus = charts.institutions_by_status?.map((slice) => ({ ...slice, label: INSTITUTION_STATUS[slice.label] ?? slice.label }));
  const slices = charts.students_by_level ?? byStatus;

  return (
    <div className="space-y-6">
      <PageHeader title={platform ? "Visão geral da plataforma" : `Olá, ${user?.name}`} subtitle={platform ? "Instituições, assinaturas e faturação" : "Resumo académico e operacional"}>
        <p className="text-sm text-slate-500 first-letter:uppercase"><i className="far fa-calendar mr-2" />{new Date().toLocaleDateString("pt-BR", { weekday: "long", day: "numeric", month: "long" })}</p>
      </PageHeader>
      <ErrorBox message={error ? apiError(error) : null} />
      {isLoading && <Loading />}
      {data && (
        <>
          {visible.length > 0 && (
            <div className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
              {visible.map((stat) => <StatCard key={stat.label} {...stat} value={stat.value!} />)}
            </div>
          )}

          {(growth || slices) && (
            <div className="grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
              {growth && (
                <ChartCard
                  title={platform ? "Crescimento de instituições" : "Evolução de alunos"}
                  subtitle={platform ? "Total registado no fim de cada mês" : "Alunos ativos, por data de entrada"}
                  rows={monthRows(growth)}
                >
                  <MonthChart kind="area" name={platform ? "Instituições por mês" : "Alunos por mês"} points={growth} />
                </ChartCard>
              )}
              {slices && (
                <ChartCard title={platform ? "Instituições por estado" : "Alunos por nível"} rows={sliceRows(slices)} empty={slices.length === 0 && "Ainda não há dados"}>
                  <Donut slices={slices} caption={platform ? "instituições" : "alunos"} />
                </ChartCard>
              )}
              <Glance today={today} />
            </div>
          )}

          <div className="grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
            {!growth && <Glance today={today} />}
            {charts.revenue && (
              <ChartCard title="Receita recebida" subtitle="Pagamentos dos últimos 6 meses" rows={monthRows(charts.revenue, formatCurrency)} empty={charts.revenue.every((p) => p.value === 0) && "Nenhum pagamento nos últimos 6 meses"}>
                <MonthChart kind="bar" name="Receita por mês" points={charts.revenue} format={formatCurrency} axis={money} />
              </ChartCard>
            )}
            {today.schedule && (
              <ListCard title="Aulas de hoje" to="/timetables">
                <ul className="divide-y divide-slate-100">
                  {today.schedule.map((item) => (
                    <li key={item.id} className="flex items-center gap-4 px-5 py-3 text-sm">
                      <span className="w-12 shrink-0 font-medium tabular-nums text-primary-700">{item.start_time}</span>
                      <span className="min-w-0">
                        <span className="block font-medium text-slate-900">{item.subject} · {item.class_group}</span>
                        <span className="block text-slate-500">{[item.teacher, item.classroom].filter(Boolean).join(" · ")}</span>
                      </span>
                    </li>
                  ))}
                  {today.schedule.length === 0 && <li className="px-5 py-12 text-center text-sm text-slate-500">Não há aulas hoje</li>}
                </ul>
              </ListCard>
            )}
            {data.announcements && (
              <ListCard title="Comunicados recentes" to="/announcements">
                <ul className="divide-y divide-slate-100">
                  {data.announcements.map((item) => (
                    <li key={item.id} className="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                      <span>
                        <span className="block font-medium text-slate-900">{item.title}</span>
                        <span className="block text-slate-500">{formatDate(item.published_at)}</span>
                      </span>
                      <Badge value={item.priority} labels={PRIORITY} />
                    </li>
                  ))}
                  {data.announcements.length === 0 && <li className="px-5 py-12 text-center text-sm text-slate-500">Nenhum comunicado</li>}
                </ul>
              </ListCard>
            )}
          </div>
        </>
      )}
    </div>
  );
}

import { useState } from "react";
import { usePlans } from "@/hooks/useSubscriptions";
import { DemoLink } from "./DemoLink";
import { focus, heading, wrap } from "./styles";

const number = (value: number) => new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 2 }).format(value);
const limit = (value: number | null | undefined, one: string, many: string) =>
  value ? `Até ${number(value)} ${value === 1 ? one : many}` : `${many[0].toUpperCase()}${many.slice(1)} sem limite`;

/** Planos ativos, com os preços definidos pelo super administrador. */
export function Pricing() {
  const { data, isLoading } = usePlans();
  const [yearly, setYearly] = useState(false);
  const plans = (data ?? []).filter((plan) => plan.is_active).sort((a, b) => a.sort_order - b.sort_order);

  if (!isLoading && !plans.length) return null;

  return (
    <section id="precos" className="scroll-mt-16 border-b border-slate-200 py-20 sm:py-28">
      <div className={wrap}>
        <div className="flex flex-col gap-7 sm:flex-row sm:items-end sm:justify-between">
          <h2 className={`${heading} text-navy-900`}>Preços em meticais</h2>
          <div role="group" aria-label="Período de pagamento" className="flex self-start rounded-full bg-slate-100 p-1">
            {[["Mensal", false], ["Anual", true]].map(([label, value]) => (
              <button
                key={String(label)}
                type="button"
                aria-pressed={yearly === value}
                onClick={() => setYearly(Boolean(value))}
                className={`min-h-[44px] rounded-full px-6 text-[15px] font-semibold ${focus} ${yearly === value ? "bg-navy-900 text-white" : "text-navy-900"}`}
              >
                {label}
              </button>
            ))}
          </div>
        </div>

        {isLoading ? (
          <p role="status" className="mt-12 min-h-[22rem] text-lg text-slate-600">A carregar os planos</p>
        ) : (
          <div className="mt-12 grid gap-5 lg:grid-cols-[repeat(auto-fit,minmax(17rem,1fr))]">
            {plans.map((plan) => {
              const strong = plan.is_popular;
              return (
                <article key={plan.id} className={`flex flex-col rounded-2xl p-7 sm:p-8 ${strong ? "bg-primary-600 text-white" : "bg-primary-50 text-navy-900"}`}>
                  <div className="flex min-h-[32px] items-center justify-between gap-3">
                    <h3 className="text-xl font-semibold">{plan.name}</h3>
                    {strong && <span className="rounded-full bg-white px-3 py-1 text-sm font-semibold text-primary-800">Mais popular</span>}
                  </div>
                  <p className="mt-6 flex flex-wrap items-baseline gap-x-2">
                    <span className="text-4xl font-bold tracking-tight tabular-nums">{number(yearly ? plan.price_yearly : plan.price_monthly)} MT</span>
                    <span className={strong ? "text-primary-100" : "text-slate-600"}>{yearly ? "por ano" : "por mês"}</span>
                  </p>
                  {plan.description && <p className="mt-4 leading-relaxed">{plan.description}</p>}
                  <ul className={`mt-7 flex-1 divide-y border-t text-[17px] ${strong ? "divide-white/25 border-white/25" : "divide-primary-200 border-primary-200"}`}>
                    {[
                      limit(plan.max_students, "aluno", "alunos"),
                      limit(plan.max_teachers, "professor", "professores"),
                      limit(plan.max_branches, "filial", "filiais"),
                      ...(plan.features ?? []),
                    ].map((line) => <li key={line} className="py-3">{line}</li>)}
                  </ul>
                  <DemoLink plan={plan.name} className={`mt-7 flex min-h-[52px] items-center justify-center rounded-full px-6 text-center font-semibold ${focus} ${strong ? "bg-white text-primary-800 hover:bg-primary-50" : "bg-navy-900 text-white hover:bg-primary-700"}`}>
                    Falar sobre este plano
                  </DemoLink>
                </article>
              );
            })}
          </div>
        )}
      </div>
    </section>
  );
}

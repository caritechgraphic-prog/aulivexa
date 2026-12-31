import { useState } from "react";
import { Link } from "react-router-dom";
import { useContact } from "@/hooks/useContact";
import { DemoLink } from "./DemoLink";
import { Pricing } from "./Pricing";
import { focus, heading, wrap } from "./styles";
import { AREAS, DAYS, HOURS, QUESTIONS, ROLES, ROLL, STATUSES, STEPS, SUBJECT_STYLE, WEEK } from "./content";


function Logo({ light = false }: { light?: boolean }) {
  return (
    <span className={`flex items-center gap-2.5 text-lg font-bold ${light ? "text-white" : "text-navy-900"}`}>
      <img src="/favicon.svg" alt="" width="32" height="32" />
      AULIVEXA
    </span>
  );
}

function Header() {
  return (
    <header className="sticky top-0 z-20 bg-white/95">
      <div className={`${wrap} flex h-16 items-center justify-between gap-6`}>
        <Link to="/" aria-label="AULIVEXA, início" className={`rounded ${focus}`}><Logo /></Link>
        <nav aria-label="Principal" className="flex items-center gap-7 text-[15px] font-medium text-slate-700">
          <a href="#percurso" className={`hidden hover:text-primary-700 md:block ${focus}`}>O que faz</a>
          <a href="#perfis" className={`hidden hover:text-primary-700 md:block ${focus}`}>Para quem</a>
          <a href="#precos" className={`hidden hover:text-primary-700 md:block ${focus}`}>Preços</a>
          <a href="#perguntas" className={`hidden hover:text-primary-700 md:block ${focus}`}>Perguntas</a>
          <Link to="/login" className={`flex min-h-[44px] items-center rounded-full bg-navy-900 px-6 text-white hover:bg-primary-700 ${focus}`}>Entrar</Link>
        </nav>
      </div>
    </header>
  );
}

function Week() {
  return (
    <div className="p-5 sm:p-7">
      <div className="flex items-baseline justify-between gap-4">
        <h2 className="text-lg font-semibold text-navy-900">7ª Classe A</h2>
        <p className="text-sm text-slate-500">Exemplo</p>
      </div>
      <div className="mt-5 grid grid-cols-[3rem_repeat(3,minmax(0,1fr))] gap-1.5 text-sm sm:grid-cols-[3.25rem_repeat(5,minmax(0,1fr))] sm:gap-2">
        <span />
        {DAYS.map((day, i) => (
          <span key={day} className={`pb-1 font-medium text-slate-600 ${i > 2 ? "hidden sm:block" : ""}`}>{day}</span>
        ))}
        {WEEK.map((row, hour) => [
          <span key={HOURS[hour]} className="pt-2.5 tabular-nums text-slate-500">{HOURS[hour]}</span>,
          ...row.map((subject, i) => (
            <span
              key={`${hour}-${i}`}
              className={`h-20 overflow-hidden rounded-lg px-1.5 py-2.5 text-xs font-semibold tracking-tight sm:h-24 sm:px-3 sm:text-[13px] sm:tracking-normal ${SUBJECT_STYLE[subject]} ${i > 2 ? "hidden sm:block" : ""}`}
            >
              {subject}
            </span>
          )),
        ])}
      </div>
    </div>
  );
}

function RollCall() {
  const [roll, setRoll] = useState(ROLL);
  const present = roll.filter((student) => student.status !== 2).length;
  const next = (index: number) =>
    setRoll((all) => all.map((s, i) => (i === index ? { ...s, status: (s.status + 1) % STATUSES.length } : s)));

  return (
    <div className="border-t border-slate-200 p-5 sm:p-7 lg:border-l lg:border-t-0">
      <h2 className="text-lg font-semibold text-navy-900">Chamada de Matemática</h2>
      <p className="mt-1 text-sm text-slate-600" aria-live="polite">{present} de {roll.length} na sala. Toque num nome para mudar.</p>
      <ul className="mt-4 divide-y divide-slate-100">
        {roll.map((student, i) => (
          <li key={student.name}>
            <button type="button" onClick={() => next(i)} className={`flex min-h-[48px] w-full items-center justify-between gap-3 rounded text-left text-[15px] text-navy-900 hover:text-primary-700 ${focus}`}>
              {student.name}
              <span className={`rounded-full px-3 py-1 text-[13px] font-semibold ${["bg-primary-50 text-primary-800", "bg-slate-200 text-navy-900", "bg-[#ff6b4a] text-navy-900"][student.status]}`}>
                {STATUSES[student.status]}
              </span>
            </button>
          </li>
        ))}
      </ul>
    </div>
  );
}

function Hero() {
  return (
    <section>
      <div className={`${wrap} pb-12 pt-12 sm:pt-20`}>
        <h1 className="max-w-4xl text-[2.6rem] font-bold leading-[1.04] tracking-tight text-navy-900 sm:text-6xl lg:text-7xl">
          A gestão da sua escola num só lugar
        </h1>
        <div className="mt-7 flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
          <p className="max-w-xl text-lg leading-relaxed text-slate-600">
            Matrículas, horários, presenças, notas e pagamentos no mesmo sistema, com um acesso próprio para cada pessoa.
          </p>
          <div className="flex flex-wrap gap-3 font-semibold">
            <DemoLink className={`flex min-h-[52px] items-center rounded-full bg-primary-600 px-8 text-white hover:bg-primary-700 ${focus}`}>Pedir demonstração</DemoLink>
            <a href="#percurso" className={`flex min-h-[52px] items-center rounded-full px-6 text-navy-900 ring-1 ring-inset ring-slate-300 hover:ring-navy-900 ${focus}`}>Ver o que faz</a>
          </div>
        </div>
      </div>
      <div className="bg-[linear-gradient(to_bottom,white_5rem,#2563eb_5rem)] pb-14 sm:pb-20">
        <div className={wrap}>
          <div className="grid overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_-20px_rgba(11,26,61,0.45)] ring-1 ring-navy-900/10 lg:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)]">
            <Week />
            <RollCall />
          </div>
        </div>
      </div>
    </section>
  );
}

function Journey() {
  return (
    <section id="percurso" className="scroll-mt-16 py-20 sm:py-28">
      <div className={`${wrap} grid gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]`}>
        <div className="lg:sticky lg:top-28 lg:self-start">
          <h2 className={`${heading} text-navy-900`}>Do primeiro dia de aulas à última nota</h2>
          <p className="mt-5 max-w-md text-lg text-slate-600">Cada passo usa os dados do anterior. O aluno é registado uma vez e aparece onde é preciso.</p>
        </div>
        <ol className="border-l-2 border-primary-600">
          {STEPS.map((step) => (
            <li key={step.title} className="relative pb-11 pl-8 last:pb-0 sm:pl-12">
              <span aria-hidden="true" className="absolute -left-[11px] top-1.5 h-5 w-5 rounded-full border-4 border-primary-600 bg-white" />
              <h3 className="text-2xl font-semibold text-navy-900">{step.title}</h3>
              <p className="mt-2 max-w-xl text-[17px] leading-relaxed text-slate-600">{step.text}</p>
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}

const ACCESS: Record<string, { label: string; style: string }> = {
  r: { label: "Regista", style: "bg-primary-600 text-white" },
  c: { label: "Consulta", style: "bg-white text-primary-800 ring-1 ring-inset ring-primary-300" },
  "-": { label: "Sem acesso", style: "text-slate-500" },
};

function Roles() {
  const [active, setActive] = useState(2);
  const role = ROLES[active];

  return (
    <section id="perfis" className="scroll-mt-16 bg-primary-50 py-20 sm:py-28">
      <div className={wrap}>
        <h2 className={`${heading} max-w-3xl text-navy-900`}>Cada pessoa vê só o que lhe diz respeito</h2>
        <div role="group" aria-label="Escolha um perfil" className="mt-9 flex flex-wrap gap-2">
          {ROLES.map((item, i) => (
            <button
              key={item.name}
              type="button"
              aria-pressed={i === active}
              onClick={() => setActive(i)}
              className={`min-h-[44px] rounded-full px-5 text-[15px] font-semibold transition-colors motion-reduce:transition-none ${focus} ${i === active ? "bg-navy-900 text-white" : "bg-white text-navy-900 hover:bg-primary-100"}`}
            >
              {item.name}
            </button>
          ))}
        </div>
        <div className="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]" aria-live="polite">
          <p className="max-w-md text-2xl font-medium leading-snug text-navy-900">{role.text}</p>
          <ul className="divide-y divide-primary-200 border-y border-primary-200">
            {AREAS.map((area, i) => {
              const access = ACCESS[role.access[i]];
              return (
                <li key={area} className="flex min-h-[60px] items-center justify-between gap-4">
                  <span className={`text-lg font-medium ${role.access[i] === "-" ? "text-slate-500" : "text-navy-900"}`}>{area}</span>
                  <span className={`rounded-full px-4 py-1.5 text-sm font-semibold ${access.style}`}>{access.label}</span>
                </li>
              );
            })}
          </ul>
        </div>
      </div>
    </section>
  );
}

function Schools() {
  const facts = [
    ["Dados separados", "Cada instituição trabalha isolada. Uma escola nunca vê os dados de outra."],
    ["Várias sedes", "Organize a mesma instituição por filiais, cada uma com as suas turmas e salas."],
    ["Módulos à medida", "Ligue apenas as áreas que a escola usa e acrescente as outras quando precisar."],
  ];
  return (
    <section className="bg-navy-900 py-20 text-white sm:py-28">
      <div className={wrap}>
        <h2 className={`${heading} max-w-3xl`}>Serve uma escola ou um grupo inteiro</h2>
        <dl className="mt-12 grid gap-10 md:grid-cols-3">
          {facts.map(([title, text]) => (
            <div key={title}>
              <dt className="text-xl font-semibold">{title}</dt>
              <dd className="mt-3 text-[17px] leading-relaxed text-primary-100">{text}</dd>
            </div>
          ))}
        </dl>
      </div>
    </section>
  );
}

function Questions() {
  return (
    <section id="perguntas" className="scroll-mt-16 py-20 sm:py-28">
      <div className={`${wrap} grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]`}>
        <h2 className={`${heading} text-navy-900`}>Perguntas frequentes</h2>
        <div className="divide-y divide-slate-200 border-y border-slate-200">
          {QUESTIONS.map(({ q, a }) => (
            <details key={q} className="group">
              <summary className={`flex min-h-[64px] cursor-pointer py-3 list-none items-center justify-between gap-4 rounded text-lg font-semibold text-navy-900 [&::-webkit-details-marker]:hidden ${focus}`}>
                {q}
                <span aria-hidden="true" className="text-2xl font-normal text-primary-600 group-open:rotate-45">+</span>
              </summary>
              <p className="max-w-2xl pb-6 text-[17px] leading-relaxed text-slate-600">{a}</p>
            </details>
          ))}
        </div>
      </div>
    </section>
  );
}

function Closing() {
  const { data: contact } = useContact();
  const lines = [
    ["WhatsApp", contact?.whatsapp, `https://wa.me/${contact?.whatsapp?.replace(/\D/g, "")}`],
    ["Telefone", contact?.phone, `tel:${contact?.phone?.replace(/[^\d+]/g, "")}`],
    ["Email", contact?.email, `mailto:${contact?.email}`],
    ["Endereço", contact?.address, null],
  ].filter(([, value]) => value);

  return (
    <footer id="contactos" className="scroll-mt-16 bg-primary-600 text-white">
      <div className={`${wrap} grid gap-12 py-16 sm:py-24 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]`}>
        <div>
          <h2 className={`${heading} max-w-xl`}>Veja o AULIVEXA com os dados da sua escola</h2>
          <DemoLink className={`mt-8 inline-flex min-h-[52px] items-center rounded-full bg-white px-8 font-semibold text-primary-800 hover:bg-primary-50 ${focus}`}>Pedir demonstração</DemoLink>
        </div>
        <dl className="space-y-5 text-lg">
          {lines.map(([label, value, href]) => (
            <div key={label}>
              <dt className="text-base text-primary-100">{label}</dt>
              <dd className="font-semibold [overflow-wrap:anywhere]">{href ? <a href={href} className="hover:underline">{value}</a> : value}</dd>
            </div>
          ))}
        </dl>
      </div>
      <div className={wrap}>
        <div className="flex flex-wrap items-center justify-between gap-4 border-t border-white/25 py-7">
          <Logo light />
          <p className="text-sm">© {new Date().getFullYear()} AULIVEXA. Educação conectada. Gestão inteligente.</p>
        </div>
      </div>
    </footer>
  );
}

export function LandingPage() {
  return (
    <div className="bg-white font-sans antialiased">
      <Header />
      <main>
        <Hero />
        <Journey />
        <Roles />
        <Schools />
        <Pricing />
        <Questions />
      </main>
      <Closing />
    </div>
  );
}

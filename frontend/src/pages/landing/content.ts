export const DAYS = ["Segunda", "Terça", "Quarta", "Quinta", "Sexta"];
export const HOURS = ["07:30", "09:15", "11:00"];

export const SUBJECT_STYLE: Record<string, string> = {
  Matemática: "bg-primary-600 text-white",
  Português: "bg-[#ff6b4a] text-navy-900",
  Ciências: "bg-navy-900 text-white",
  História: "bg-primary-200 text-navy-900",
  Inglês: "bg-primary-50 text-navy-900",
};

/** Uma linha por hora, uma coluna por dia. */
export const WEEK = [
  ["Matemática", "Português", "Ciências", "Matemática", "História"],
  ["Português", "Inglês", "Matemática", "Ciências", "Português"],
  ["Ciências", "História", "Inglês", "Português", "Matemática"],
];

export const STATUSES = ["Presente", "Atraso", "Falta"] as const;
export const ROLL = [
  { name: "Ana Silva", status: 0 },
  { name: "Bruno Costa", status: 0 },
  { name: "Carla Dias", status: 2 },
  { name: "Daniel Reis", status: 0 },
  { name: "Eva Moura", status: 1 },
];

export const AREAS = ["Alunos", "Professores", "Horários", "Presenças", "Notas", "Pagamentos"];

/** Acesso por área (r = regista, c = consulta, - = sem acesso), igual ao CoreSeeder do backend. */
export const ROLES = [
  { name: "Direção", text: "Acompanha a escola toda e gere alunos, turmas e professores.", access: "rrcccc" },
  { name: "Secretaria", text: "Matricula alunos, justifica faltas e recebe pagamentos.", access: "rccr-r" },
  { name: "Professor", text: "Faz a chamada, lança notas e consulta o seu horário.", access: "c-crr-" },
  { name: "Financeiro", text: "Define taxas, regista pagamentos e controla despesas.", access: "c----r" },
  { name: "Encarregado", text: "Acompanha apenas os seus educandos: notas, faltas e pagamentos.", access: "c-cccc" },
  { name: "Aluno", text: "Vê o horário, as presenças e as notas.", access: "--ccc-" },
];

export const STEPS = [
  { title: "Matrícula", text: "O aluno entra na turma. O sistema respeita a capacidade da turma e guarda transferências e desistências." },
  { title: "Horário", text: "Monte a semana por turma e por professor. Os conflitos de horário são detetados ao gravar." },
  { title: "Presenças", text: "O professor faz a chamada. As faltas podem ser justificadas e entram no relatório." },
  { title: "Notas", text: "Crie avaliações e lance as notas da turma. Alunos e encarregados consultam-nas na sua conta." },
  { title: "Pagamentos", text: "Taxas, descontos, pagamentos e despesas ficam registados no mesmo lugar." },
];

export const QUESTIONS = [
  { q: "Como recebo o meu acesso?", a: "É a sua escola que cria as contas de professores, alunos, encarregados e funcionários. Não há registo público." },
  { q: "Preciso de instalar alguma coisa?", a: "Não. O AULIVEXA abre no navegador do computador ou do telemóvel." },
  { q: "Um encarregado consegue ver outros alunos?", a: "Não. Cada encarregado vê apenas os seus educandos." },
  { q: "Podemos usar só algumas partes?", a: "Sim. Os módulos podem ser ligados ou desligados em cada escola." },
];

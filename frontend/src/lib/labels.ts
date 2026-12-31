export interface Option {
  value: string;
  label: string;
}

export const options = (labels: Record<string, string>): Option[] =>
  Object.entries(labels).map(([value, label]) => ({ value, label }));

export const STUDENT_STATUS = {
  active: "Ativo", inactive: "Inativo", transferred: "Transferido",
  graduated: "Formado", dropped: "Desistiu", suspended: "Suspenso",
};
export const TEACHER_STATUS = { active: "Ativo", inactive: "Inativo", on_leave: "De licença", terminated: "Desligado" };
export const ENROLLMENT_STATUS = {
  active: "Ativa", completed: "Concluída", transferred: "Transferida", dropped: "Desistência", cancelled: "Cancelada",
};
export const FEE_STATUS = {
  pending: "Pendente", partial: "Parcial", paid: "Paga", overdue: "Vencida", cancelled: "Cancelada", waived: "Isenta",
};
export const FEE_TYPE = {
  tuition: "Mensalidade", registration: "Matrícula", material: "Material", uniform: "Uniforme", transport: "Transporte", other: "Outro",
};
export const PAYMENT_METHOD = {
  cash: "Dinheiro", card: "Cartão", transfer: "Transferência", pix: "PIX", check: "Cheque", other: "Outro",
};
export const EXPENSE_STATUS = { pending: "Pendente", paid: "Paga", cancelled: "Cancelada" };
export const GENDER = { M: "Masculino", F: "Feminino", O: "Outro" };
export const SHIFT = { morning: "Manhã", afternoon: "Tarde", evening: "Noite", full_time: "Integral" };
export const PERIOD_TYPE = {
  trimester: "Trimestre", semester: "Semestre", bimester: "Bimestre", quarter: "Quadrimestre", monthly: "Mensal", custom: "Outro",
};
export const ROOM_TYPE = {
  classroom: "Sala de aula", lab: "Laboratório", auditorium: "Auditório", gym: "Ginásio", library: "Biblioteca", other: "Outra",
};
export const ASSESSMENT_TYPE = {
  test: "Teste", exam: "Exame", assignment: "Trabalho", project: "Projeto", presentation: "Apresentação",
  oral: "Oral", practical: "Prática", participation: "Participação", other: "Outro",
};
export const ATTENDANCE_STATUS = {
  present: "Presente", absent: "Ausente", late: "Atrasado", justified_absent: "Falta justificada", excused: "Dispensado",
};
export const DISCIPLINE_TYPE = {
  warning: "Advertência", detention: "Detenção", suspension: "Suspensão", expulsion: "Expulsão", other: "Outro",
};
export const SEVERITY = { low: "Baixa", medium: "Média", high: "Alta", critical: "Crítica" };
export const PRIORITY = { low: "Baixa", normal: "Normal", high: "Alta", urgent: "Urgente" };
export const BILLING_CYCLE = { monthly: "Mensal", yearly: "Anual" };
export const SUBSCRIPTION_STATUS = {
  active: "Ativa", trialing: "Em teste", past_due: "Em atraso", cancelled: "Cancelada", expired: "Expirada",
};
export const INVOICE_STATUS = { draft: "Rascunho", open: "Aberta", paid: "Paga", void: "Anulada", uncollectible: "Não cobrável" };
export const ACTIVE = { "1": "Ativo", "0": "Inativo" };

export const INSTITUTION_STATUS: Record<string, string> = { active: "Ativa", trial: "Teste", suspended: "Suspensa", cancelled: "Cancelada" };

export const MODULES: Record<string, string> = {
  academic: "Estrutura académica", students: "Alunos", teachers: "Professores", enrollments: "Matrículas",
  finance: "Financeiro", assessments: "Avaliações e notas", attendance: "Presenças e disciplina",
  timetables: "Horários", communication: "Mensagens e comunicados",
  courses: "Cursos online",
};

export const STAFF_ROLES = {
  admin: "Administrador", director: "Diretor", secretary: "Secretaria", financial: "Financeiro",
  coordinator: "Coordenador", hr: "Recursos Humanos", parent: "Encarregado de educação",
};
export const ROLES: Record<string, string> = {
  "super-admin": "Super administrador", ...STAFF_ROLES, teacher: "Professor", student: "Aluno",
};

# Módulo de Presenças e Disciplina

## Visão Geral

O módulo de Presenças e Disciplina gerencia o registro de presença dos alunos nas aulas, bem como ocorrências disciplinares.

## Funcionalidades

### Presenças
- Registro de presença (presente, ausente, atrasado, ausência justificada, dispensado)
- Justificativa de ausências
- Relatório de presença por turma e disciplina
- Verificação de duplicidade (um registro por aluno/disciplina/data)

### Disciplina
- Registro de ocorrências disciplinares (advertência, detenção, suspensão, expulsão, outro)
- Classificação por gravidade (baixa, média, alta, crítica)
- Resolução de ocorrências com ação tomada
- Testemunhas e localização

## Modelos

### Attendance
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| academic_enrollment_id | UUID | Matrícula do aluno |
| course_offering_id | UUID | Oferta de disciplina |
| teacher_id | UUID | Professor que registrou |
| date | Date | Data da aula |
| status | Enum | present, absent, late, justified_absent, excused |
| justification | Text | Justificativa (opcional) |
| justified_by | UUID | Quem justificou |
| justified_at | Timestamp | Quando justificou |
| check_in_time | Time | Hora de entrada |
| check_out_time | Time | Hora de saída |
| notes | Text | Observações |

### AttendanceDiscipline
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| student_id | UUID | Aluno |
| reported_by | UUID | Quem reportou |
| date | Date | Data da ocorrência |
| type | Enum | warning, detention, suspension, expulsion, other |
| severity | Enum | low, medium, high, critical |
| description | Text | Descrição da ocorrência |
| location | String | Local |
| witnesses | JSON | Testemunhas |
| action_taken | Text | Ação tomada |
| action_date | Date | Data da ação |
| resolved_by | UUID | Quem resolveu |
| resolved_at | Timestamp | Quando resolveu |
| notes | Text | Observações |

## Endpoints da API

### Presenças
- `GET /api/v1/attendances` - Listar presenças (com filtros)
- `POST /api/v1/attendances` - Criar presença
- `GET /api/v1/attendances/{id}` - Obter presença
- `PUT /api/v1/attendances/{id}` - Atualizar presença
- `POST /api/v1/attendances/{id}/justify` - Justificar ausência
- `DELETE /api/v1/attendances/{id}` - Excluir presença
- `GET /api/v1/attendances/report/class-group` - Relatório por turma

### Disciplina
- `GET /api/v1/attendance-disciplines` - Listar ocorrências
- `POST /api/v1/attendance-disciplines` - Criar ocorrência
- `GET /api/v1/attendance-disciplines/{id}` - Obter ocorrência
- `PUT /api/v1/attendance-disciplines/{id}` - Atualizar ocorrência
- `POST /api/v1/attendance-disciplines/{id}/resolve` - Resolver ocorrência
- `DELETE /api/v1/attendance-disciplines/{id}` - Excluir ocorrência

## Filtros Disponíveis

### Presenças
- `academic_enrollment_id` - Filtrar por matrícula
- `course_offering_id` - Filtrar por disciplina
- `date_from` / `date_to` - Intervalo de datas
- `status` - Filtrar por status
- `per_page` - Itens por página

### Disciplina
- `student_id` - Filtrar por aluno
- `type` - Filtrar por tipo
- `severity` - Filtrar por gravidade
- `date_from` / `date_to` - Intervalo de datas
- `resolved` - true/false para resolvidas/pendentes
- `per_page` - Itens por página

## Frontend

### Páginas
- `/attendances` - Lista de presenças com filtros e ações
- `/attendance-disciplines` - Lista de ocorrências disciplinares

### Hooks
- `useAttendances(filters)` - Query para listar presenças
- `useAttendance(id)` - Query para obter presença
- `useCreateAttendance()` - Mutation para criar
- `useUpdateAttendance()` - Mutation para atualizar
- `useJustifyAttendance()` - Mutation para justificar
- `useDeleteAttendance()` - Mutation para excluir
- `useAttendanceReportByClassGroup(...)` - Query para relatório
- `useAttendanceDisciplines(filters)` - Query para listar disciplina
- `useAttendanceDiscipline(id)` - Query para obter disciplina
- `useCreateAttendanceDiscipline()` - Mutation para criar
- `useUpdateAttendanceDiscipline()` - Mutation para atualizar
- `useResolveAttendanceDiscipline()` - Mutation para resolver
- `useDeleteAttendanceDiscipline()` - Mutation para excluir

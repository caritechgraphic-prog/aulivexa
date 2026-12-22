# Módulo de Horários (Timetables)

## Visão Geral

O módulo de Horários gerencia a grade horária das turmas, professores e salas, com verificação de conflitos.

## Funcionalidades

- Criação de horários semanais recorrentes
- Associação de turma, disciplina, professor e sala
- Verificação automática de conflitos:
  - Professor com duas aulas no mesmo horário
  - Sala com duas aulas no mesmo horário
  - Turma com duas aulas no mesmo horário
- Visualização em lista e grade semanal
- Filtros por turma, professor, sala e dia da semana
- Período de vigência (data início e fim)

## Modelo

### Timetable
| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | UUID | Identificador único |
| tenant_id | UUID | Instituição (multi-tenancy) |
| class_group_id | UUID | Turma |
| course_offering_id | UUID | Oferta de disciplina |
| teacher_id | UUID | Professor |
| classroom_id | UUID | Sala |
| day_of_week | Integer | 1=Segunda ... 7=Domingo |
| start_time | Time | Hora de início |
| end_time | Time | Hora de fim |
| effective_from | Date | Data de início da vigência |
| effective_until | Date | Data de fim da vigência (opcional) |
| is_recurring | Boolean | Se é recorrente (padrão: true) |
| notes | Text | Observações |

## Endpoints da API

- `GET /api/v1/timetables` - Listar horários (com filtros)
- `POST /api/v1/timetables` - Criar horário
- `GET /api/v1/timetables/{id}` - Obter horário
- `PUT /api/v1/timetables/{id}` - Atualizar horário
- `DELETE /api/v1/timetables/{id}` - Excluir horário
- `GET /api/v1/timetables/class-group/{classGroupId}` - Grade horária da turma
- `GET /api/v1/timetables/teacher/{teacherId}` - Grade horária do professor

## Filtros Disponíveis

- `class_group_id` - Filtrar por turma
- `teacher_id` - Filtrar por professor
- `classroom_id` - Filtrar por sala
- `day_of_week` - Filtrar por dia da semana (1-7)
- `per_page` - Itens por página

## Verificação de Conflitos

Ao criar ou atualizar um horário, o sistema verifica automaticamente:

1. **Conflito de Professor**: O professor já tem aula no mesmo dia e horário sobreposto
2. **Conflito de Sala**: A sala já tem aula no mesmo dia e horário sobreposto
3. **Conflito de Turma**: A turma já tem aula no mesmo dia e horário sobreposto

A verificação considera o período de vigência (effective_from / effective_until).

## Frontend

### Página
- `/timetables` - Lista de horários com dois modos de visualização:
  - **Lista**: Tabela com todos os horários
  - **Grade**: Visualização semanal por turma selecionada

### Hooks
- `useTimetables(filters)` - Query para listar horários
- `useTimetable(id)` - Query para obter horário
- `useCreateTimetable()` - Mutation para criar
- `useUpdateTimetable()` - Mutation para atualizar
- `useDeleteTimetable()` - Mutation para excluir
- `useClassGroupSchedule(classGroupId)` - Query para grade da turma
- `useTeacherSchedule(teacherId)` - Query para grade do professor

### Tipos TypeScript
- `Timetable` - Interface principal
- `TimetablePaginatedResponse` - Resposta paginada
- `TimetableFilters` - Filtros de busca
- `StoreTimetableRequest` / `UpdateTimetableRequest` - Requests
- `ClassGroupSchedule` / `TeacherSchedule` - Grades horárias
- `DaySchedule` / `TimetableSlot` - Componentes da grade
- `DAYS_OF_WEEK` - Constante com dias da semana

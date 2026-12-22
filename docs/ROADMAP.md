# Roadmap do AULIVEXA

## Progresso Atual

### Fases Concluidas (11/12)

| Fase | Modulo | Status |
|------|--------|--------|
| 1 | Preparacao do Ambiente | Concluido |
| 2 | Core e Autenticacao | Concluido |
| 3 | Multi-tenancy | Concluido |
| 4 | Gestao Institucional | Concluido |
| 5 | Gestao Academica | Concluido |
| 6 | Alunos e Matriculas | Concluido |
| 7 | Professores e Funcionarios | Concluido |
| 8 | Avaliacoes e Notas | Concluido |
| 9 | Financeiro | Concluido |
| 10 | **Presencas e Horarios** | **Concluido** |
| 11 | **Comunicacao** | **Concluido** |

### Fases Pendentes (1/12)

| Fase | Modulo | Descricao |
|------|--------|-----------|
| 12 | Subscricoes e SaaS | Planos, billing, Stripe/Paddle, provisionamento de tenants |

---

## Detalhamento das Fases Concluidas

### Fase 10: Presencas e Horarios (Concluida em 13/12/2026)

#### Backend - Attendance Module
- Model: `Attendance` (presencas)
- Model: `AttendanceDiscipline` (ocorrencias disciplinares)
- Migration: `create_attendances_table`
- Migration: `create_attendance_disciplines_table`
- Controller: `AttendanceController` (CRUD + justify + report)
- Controller: `AttendanceDisciplineController` (CRUD + resolve)
- Requests: Store/Update para ambos os modelos
- Routes: API Resources + custom endpoints
- Service Provider

#### Backend - Timetables Module
- Model: `Timetable`
- Migration: `create_timetables_table`
- Controller: `TimetableController` (CRUD + conflict detection + schedule views)
- Requests: Store/Update
- Routes: API Resources + custom endpoints (by class group, by teacher)
- Service Provider

#### Frontend - Attendance
- Types: `attendance.ts` (completo com todos os enums e interfaces)
- Services: `attendance.ts` (API client)
- Hooks: `useAttendance.ts` (TanStack Query)
- Pages: `AttendancesPage.tsx`, `AttendanceDisciplinesPage.tsx`

#### Frontend - Timetables
- Types: `timetable.ts` (completo com grade horaria)
- Services: `timetable.ts` (API client)
- Hooks: `useTimetable.ts` (TanStack Query)
- Pages: `TimetablesPage.tsx` (dual view: list + weekly grid)

#### Integracao
- Routes: Adicionados em `App.tsx`
- Navigation: Adicionados no `Layout.tsx` (sidebar)
- Documentation: `docs/ATTENDANCE.md`, `docs/TIMETABLES.md`

---

### Fase 11: Comunicacao (Concluida em 13/12/2026)

#### Backend - Communication Module
- Model: `Notification` (notificacoes do sistema)
- Model: `Message` (mensagens entre usuarios)
- Model: `Announcement` (comunicados institucionais)
- Migrations: `create_notifications_table`, `create_messages_table`, `create_announcements_table`
- Controllers: `NotificationController`, `MessageController`, `AnnouncementController`
- Requests: Store para cada modelo
- Routes: API Resources + custom endpoints (mark as read, unread count, publish/unpublish)
- Service Provider

#### Frontend - Communication
- Types: `communication.ts` (completo com todos os enums e interfaces)
- Services: `communication.ts` (API client)
- Hooks: `useCommunication.ts` (TanStack Query)
- Pages: `NotificationsPage.tsx`, `MessagesPage.tsx`, `AnnouncementsPage.tsx`

#### Integracao
- Routes: Adicionados em `App.tsx` (/notifications, /messages, /announcements)
- Navigation: Adicionados no `Layout.tsx` (sidebar com icones)
- Documentation: `docs/COMMUNICATION.md`

---

## Proximos Passos (Fase 12)

### Subscricoes e SaaS

#### Backend - Subscriptions Module
- [ ] Model: `Plan` (planos de subscricao)
- [ ] Model: `Subscription` (assinaturas dos tenants)
- [ ] Model: `Invoice` (faturas de subscricao - diferente do financeiro escolar)
- [ ] Integracao Stripe/Paddle
- [ ] Webhooks para eventos de pagamento
- [ ] Provisionamento automatico de tenant
- [ ] Trial e upgrade/downgrade
- [ ] Cancelamento e reativacao

#### Frontend - Subscriptions
- [ ] Pagina de planos (publico)
- [ ] Checkout de subscricao
- [ ] Portal do cliente (gerenciar assinatura)
- [ ] Painel Super Admin: gestao de planos e assinaturas

---

## Portais (Parte da Fase 11 - Futuro)

#### Backend - Portals Module
- [ ] Portal do Aluno (notas, horarios, faltas, pagamentos, comunicados)
- [ ] Portal do Encarregado (desempenho, mensalidades, faltas, notificacoes)
- [ ] Portal do Professor (turmas, horarios, lancar notas/presencas, comunicados)
- [ ] API endpoints especificos para cada portal

#### Frontend - Portals
- [ ] Layout especifico para cada portal
- [ ] Dashboard do Aluno
- [ ] Dashboard do Encarregado
- [ ] Dashboard do Professor
- [ ] Navegacao adaptada por role
- [ ] Componente de notificacoes (bell icon + dropdown) no header

---

## Notas Tecnicas

### Arquitetura
- Monolito Modular Laravel 11
- Multi-tenancy com Stancl Tenancy
- UUIDs para chaves primarias
- Soft deletes em todas as tabelas de tenant
- `tenant_id` em todas as tabelas escopadas

### Padroes de Codigo
- Controllers com validacao via FormRequest
- Policies para autorizacao (pendente implementar)
- Resources para transformacao de API (pendente)
- Testes Pest para backend
- Testes Vitest para frontend

### Frontend
- React 18 + TypeScript + Vite
- Tailwind CSS
- TanStack Query para server state
- React Hook Form + Zod para forms
- React Router v6

---

## Comandos Uteis

```bash
# Backend
cd backend
composer install
php artisan migrate
php artisan test
php artisan serve

# Frontend
cd frontend
npm install
npm run dev
```

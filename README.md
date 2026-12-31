# AULIVEXA

Educação conectada. Gestão inteligente.

## Sobre

AULIVEXA é uma plataforma SaaS de gestão escolar e académica, concebida para digitalizar e automatizar os processos administrativos, financeiros, académicos e pedagógicos de instituições de ensino.

## Tecnologias

### Backend
- **PHP 8.4+**
- **Laravel 13**
- **Laravel Sanctum** - Autenticação API
- **Spatie Laravel Permission** - RBAC
- **Multi-tenancy** - Base de dados única, isolada por `tenant_id`
- **Spatie Laravel Activitylog** - Auditoria
- **PostgreSQL (Supabase) ou SQLite** - Base de dados
- **Pest** - Testes
- **PHPStan** - Análise estática
- **Laravel Pint** - Code style

### Frontend
- **React 18**
- **TypeScript**
- **Vite**
- **Tailwind CSS**
- **React Router**
- **TanStack Query**
- **React Hook Form + Zod**
- **Axios**

## Estrutura do Projeto

```text
AULIVEXA/
+-- backend/
¦   +-- app/
¦   ¦   +-- Modules/
¦   ¦   ¦   +-- Core/
¦   ¦   ¦   +-- Authentication/
¦   ¦   ¦   +-- Institutions/
¦   ¦   ¦   +-- Users/
¦   ¦   ¦   +-- Academic/
¦   ¦   ¦   +-- Students/
¦   ¦   ¦   +-- Teachers/
¦   ¦   ¦   +-- Enrollments/
¦   ¦   ¦   +-- Finance/
¦   ¦   ¦   +-- Assessments/
¦   ¦   ¦   +-- Attendance/
¦   ¦   ¦   +-- Timetables/
¦   ¦   ¦   +-- Communication/
¦   ¦   ¦   +-- Courses/
¦   ¦   ¦   +-- Reports/
¦   ¦   ¦   +-- Subscriptions/
¦   ¦   +-- Models/
¦   ¦   +-- Policies/
¦   ¦   +-- Middleware/
¦   +-- config/
¦   +-- database/
¦   ¦   +-- migrations/
¦   ¦   +-- seeders/
¦   ¦   +-- factories/
¦   +-- routes/
¦   +-- tests/
¦
+-- frontend/
¦   +-- src/
¦   ¦   +-- components/
¦   ¦   +-- layouts/
¦   ¦   +-- pages/
¦   ¦   +-- modules/
¦   ¦   +-- services/
¦   ¦   +-- hooks/
¦   ¦   +-- contexts/
¦   ¦   +-- routes/
¦   ¦   +-- types/
¦   ¦   +-- utils/
¦   +-- public/
¦
+-- docs/
```

## Configuração

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure o .env com suas credenciais do Supabase/PostgreSQL
# (ou DB_CONNECTION=sqlite e DB_DATABASE=database/database.sqlite)
php artisan migrate --seed
php artisan aulivexa:admin email@exemplo.com --name="Nome"   # cria o super administrador
php artisan serve
```

O super administrador cria os planos, as instituições (com o respetivo administrador) e as assinaturas. Não existe registo público. Em Instituições > Módulos, liga ou desliga os módulos de cada escola (todos ativos por omissão).

Dados de demonstração, só para desenvolvimento:

```bash
php artisan db:seed --class=DemoSeeder
```

Contas criadas, com a senha definida em `DEMO_PASSWORD` (em ambiente local, por omissão, `demo12345`; noutros ambientes é obrigatório definir outra): `super@demo.test`, `admin@demo.test`, `secretaria@demo.test`, `financeiro@demo.test`, `professor1@demo.test`, `aluno1@demo.test`, `encarregado@demo.test`.

Em produção:

- Agende `php artisan schedule:run` a cada minuto: renova assinaturas, emite faturas e marca vencimentos (`aulivexa:billing`).
- Configure `MAIL_*` e `FRONTEND_URL`: sem eles, os links de recuperação de senha ficam apenas em `storage/logs`.
- Use `APP_DEBUG=false` e ative a extensão `opcache` do PHP (também recomendada em desenvolvimento no Windows, onde o primeiro pedido pode ser lento).

### Frontend

```bash
cd frontend
npm install
npm run dev
```

## Variáveis de Ambiente

### Backend (.env)

```env
APP_NAME="AULIVEXA"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=aulivexa
DB_USERNAME=postgres
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
SESSION_DOMAIN=null
```

### Frontend (.env)

```env
VITE_API_URL=http://localhost:8000/api
```

## Multi-tenancy

Todas as instituições partilham a mesma base de dados. Cada registo tem `tenant_id` e os modelos filtram-no automaticamente (`BelongsToTenant`).

- Os utilizadores trabalham sempre na sua própria instituição.
- O super administrador escolhe a instituição no topo da página (header `X-Tenant-ID` na API).
- Uma instituição suspensa só acede à assinatura e às faturas.

## Roles e Permissões

| Role | Descrição |
|------|-----------|
| super-admin | Administração global da plataforma |
| admin | Administração da instituição |
| director | Direção pedagógica |
| secretary | Secretaria acadêmica |
| financial | Gestão financeira |
| coordinator | Coordenação de cursos |
| teacher | Professor |
| student | Aluno |
| parent | Encarregado de educação |
| hr | Recursos humanos |

## Comandos Úteis

### Backend

```bash
# Testes
./vendor/bin/pest

# Code style
./vendor/bin/pint

# Análise estática
./vendor/bin/phpstan analyse

# Migrations
php artisan make:migration nome_da_migration
php artisan migrate
php artisan migrate:fresh --seed

# Faturação das assinaturas (corre diariamente pelo agendador)
php artisan aulivexa:billing
```

### Frontend

```bash
# Desenvolvimento
npm run dev

# Build para produção
npm run build

# Preview do build
npm run preview

# Lint
npm run lint

# Testes
npm run test
```

## Documentação

- [PRD](docs/PRD.md) - Product Requirements Document
- [Arquitetura](docs/ARCHITECTURE.md)
- [Base de Dados](docs/DATABASE.md)
- [API](docs/API.md)
- [Segurança](docs/SECURITY.md)
- [Testes](docs/TESTING.md)
- [Cursos online](docs/COURSES.md)
- [Roadmap](docs/ROADMAP.md)

## Licença

Proprietário - AULIVEXA


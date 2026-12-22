# AULIVEXA

Educação conectada. Gestão inteligente.

## Sobre

AULIVEXA é uma plataforma SaaS de gestão escolar e académica, concebida para digitalizar e automatizar os processos administrativos, financeiros, académicos e pedagógicos de instituições de ensino.

## Tecnologias

### Backend
- **PHP 8.3+**
- **Laravel 11**
- **Laravel Sanctum** - Autenticação API
- **Spatie Laravel Permission** - RBAC
- **Stancl Tenancy** - Multi-tenancy
- **Spatie Laravel Activitylog** - Auditoria
- **PostgreSQL (Supabase)** - Base de dados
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
php artisan migrate
php artisan db:seed
php artisan serve
```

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

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=aulivexa
DB_USERNAME=postgres
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
SESSION_DOMAIN=localhost

TENANT_IDENTIFIER=domain
TENANT_DATABASE=tenant_databases
```

### Frontend (.env)

```env
VITE_API_URL=http://localhost:8000/api
```

## Multi-tenancy

O AULIVEXA suporta dois modelos:

1. **SaaS Multi-escola**: Uma instância atende múltiplas instituições com isolamento de dados via Stancl Tenancy
2. **Instalação Individual**: Cada instituição tem sua própria instalação

### Identificação do Tenant

- Via domínio/subdomínio (ex: `escola1.aulivexa.com`)
- Via header `X-Tenant-ID` nas requisições API
- Super Admin acessa sem tenant

## Roles e Permissões

| Role | Descrição |
|------|-----------|
| super-admin | Administração global da plataforma |
| admin | Administração da instituição |
| director | Direção pedagógica |
| secretary | Secretaria acadêmica |
| finance | Gestão financeira |
| coordinator | Coordenação de cursos |
| teacher | Professor |
| student | Aluno |
| parent | Encarregado de educação |
| staff | Funcionário administrativo |

## Comandos Úteis

### Backend

```bash
# Testes
php artisan test
php artisan test --coverage

# Code style
./vendor/bin/pint

# Análise estática
./vendor/bin/phpstan analyse

# Migrations
php artisan make:migration nome_da_migration
php artisan migrate
php artisan migrate:fresh --seed

# Tenancy
php artisan tenancy:create escola1 "Escola Exemplo" --domain=escola1.localhost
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
- [Roadmap](docs/ROADMAP.md)

## Licença

Proprietário - AULIVEXA


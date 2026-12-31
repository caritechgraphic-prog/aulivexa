<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Academic\Models\EducationLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Courses\Models\Course;
use App\Modules\Enrollments\Services\EnrollmentService;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\Fee;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Services\BillingService;
use App\Modules\Teachers\Models\Teacher;
use App\Modules\Timetables\Models\Timetable;
use App\Modules\Users\Services\UserAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dados fictícios para experimentar o sistema localmente:
 *   php artisan db:seed --class=DemoSeeder
 *
 * Todas as contas usam a mesma senha: DEMO_PASSWORD ou, só em ambiente local,
 * LOCAL_PASSWORD. Nunca corre em produção.
 */
class DemoSeeder extends Seeder
{
    private const LOCAL_PASSWORD = "demo12345";

    private string $password;

    public function run(UserAccountService $accounts, EnrollmentService $enrollments, BillingService $billing): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException("O DemoSeeder não pode ser usado em produção.");
        }

        $configured = config("app.demo_password");
        $isLocal = app()->environment("local", "testing");
        if (! $isLocal && (blank($configured) || $configured === self::LOCAL_PASSWORD)) {
            throw new RuntimeException("Defina DEMO_PASSWORD com uma senha própria antes de criar os dados de demonstração.");
        }
        $this->password = $configured ?: self::LOCAL_PASSWORD;

        if (Tenant::where("slug", "escola-demo")->exists()) {
            $this->command?->info("Os dados de demonstração já existem.");

            return;
        }

        DB::transaction(function () use ($accounts, $enrollments, $billing) {
            $root = User::create([
                "name" => "Super Admin", "email" => "super@demo.test", "password" => $this->password, "is_active" => true,
            ]);
            $root->assignRole("super-admin");

            $plan = null;
            foreach ([
                ["Básico", 2500, 25000, 100, 10, 1, false],
                ["Profissional", 5000, 50000, 500, 50, 3, true],
                ["Empresarial", 12500, 125000, null, null, null, false],
            ] as $order => [$name, $monthly, $yearly, $students, $teachers, $branches, $popular]) {
                $created = Plan::create([
                    "name" => $name, "slug" => str()->slug($name), "price_monthly" => $monthly, "price_yearly" => $yearly,
                    "max_students" => $students, "max_teachers" => $teachers, "max_branches" => $branches,
                    "is_popular" => $popular, "is_active" => true, "sort_order" => $order,
                    "features" => ["Alunos e matrículas", "Presenças e notas", "Finanças"],
                ]);
                $plan = $popular ? $created : $plan;
            }

            $tenant = Tenant::create([
                "name" => "Escola Demo", "slug" => "escola-demo", "email" => "contacto@demo.test", "status" => "active",
            ]);
            $billing->subscribe($tenant, $plan, "monthly");
            TenantContext::run($tenant->id, fn () => $this->school($accounts, $enrollments));
        });

        $this->command?->info("Contas: super, admin, secretaria, financeiro, professor1, aluno1 e encarregado @demo.test (senha: DEMO_PASSWORD ou, em ambiente local, a do README)");
    }

    private function school(UserAccountService $accounts, EnrollmentService $enrollments): void
    {
        $year = now()->year;
        $branch = Branch::create(["name" => "Sede", "slug" => "sede", "is_main" => true, "status" => "active"]);
        $academicYear = AcademicYear::create([
            "name" => (string) $year, "slug" => (string) $year, "branch_id" => $branch->id,
            "start_date" => "{$year}-01-01", "end_date" => "{$year}-12-31", "is_current" => true, "status" => "active",
        ]);

        foreach ([["1º Semestre", "01-01", "06-30"], ["2º Semestre", "07-01", "12-31"]] as [$name, $from, $to]) {
            AcademicPeriod::create([
                "academic_year_id" => $academicYear->id, "name" => $name, "slug" => str()->slug($name), "type" => "semester",
                "start_date" => "{$year}-{$from}", "end_date" => "{$year}-{$to}",
                "is_current" => now()->betweenIncluded("{$year}-{$from}", "{$year}-{$to} 23:59:59"),
            ]);
        }

        $account = fn (string $name, string $login, string $role) => $accounts->create([
            "name" => $name, "email" => "{$login}@demo.test", "password" => $this->password, "branch_id" => $branch->id,
        ], $role);

        $admin = $account("Amélia Administradora", "admin", "admin");
        $account("Sofia Secretária", "secretaria", "secretary");
        $account("Filipe Financeiro", "financeiro", "financial");
        $parent = $account("Eduardo Encarregado", "encarregado", "parent");

        $teachers = collect(["Paulo Matos", "Rita Lopes"])->map(function ($name, $i) use ($account, $branch) {
            $user = $account($name, "professor" . ($i + 1), "teacher");
            Teacher::create([
                "user_id" => $user->id, "branch_id" => $branch->id, "employee_number" => "P00" . ($i + 1),
                "hire_date" => "2020-02-01", "status" => "active", "qualification" => "Licenciatura", "department" => "Ensino Geral",
            ]);

            return $user;
        });

        $level = EducationLevel::create(["name" => "Ensino Básico", "slug" => "ensino-basico", "order" => 1]);
        $room = Classroom::create(["branch_id" => $branch->id, "name" => "Sala 1", "code" => "S1", "capacity" => 30]);
        $group = ClassGroup::create([
            "branch_id" => $branch->id, "academic_year_id" => $academicYear->id, "education_level_id" => $level->id,
            "name" => "7ª Classe A", "slug" => "7a-classe-a", "code" => "7A", "capacity" => 30,
            "room_id" => $room->id, "teacher_id" => $teachers[0]->id, "shift" => "morning",
        ]);

        foreach (["Matemática", "Português", "Ciências"] as $i => $name) {
            $subject = Subject::create([
                "education_level_id" => $level->id, "name" => $name, "code" => str($name)->ascii()->upper()->substr(0, 3)->value(),
                "slug" => str()->slug($name), "hours_per_week" => 4,
            ]);
            $offering = CourseOffering::create([
                "academic_year_id" => $academicYear->id, "class_group_id" => $group->id, "subject_id" => $subject->id,
                "teacher_id" => $teachers[$i % 2]->id, "name" => "{$name} - 7ª A", "code" => $subject->code,
            ]);
            Timetable::create([
                "class_group_id" => $group->id, "course_offering_id" => $offering->id, "teacher_id" => $offering->teacher_id,
                "classroom_id" => $room->id, "day_of_week" => $i + 1, "start_time" => "08:00", "end_time" => "09:30",
                "effective_from" => "{$year}-01-01", "is_recurring" => true,
            ]);
        }

        $this->course($teachers[0], $group);

        foreach (["Ana Silva", "Bruno Costa", "Carla Dias", "Daniel Reis", "Eva Moura"] as $i => $name) {
            $number = $i + 1;
            $user = $account($name, "aluno{$number}", "student");
            $student = Student::create([
                "user_id" => $user->id, "branch_id" => $branch->id, "student_number" => "{$year}000{$number}",
                "entry_date" => "{$year}-01-15", "status" => "active",
            ]);
            $enrollments->enroll($student, $group);

            if ($i === 0) {
                Guardian::create([
                    "student_id" => $student->id, "user_id" => $parent->id, "name" => $parent->name,
                    "email" => $parent->email, "relationship" => "pai", "is_primary" => true,
                ]);
            }

            Fee::create([
                "student_id" => $student->id, "academic_year_id" => $academicYear->id, "name" => "Mensalidade",
                "amount" => 350, "type" => "tuition", "due_date" => today()->addDays($i * 10 - 10), "status" => "pending",
            ]);
        }

        foreach (["Salários", "Material escolar", "Manutenção"] as $name) {
            ExpenseCategory::create(["name" => $name, "slug" => str()->slug($name)]);
        }

        Announcement::create([
            "author_id" => $admin->id, "title" => "Bem-vindos à Escola Demo", "content" => "Este é um comunicado de exemplo.",
            "type" => "general", "priority" => "normal", "target_audience" => "all", "published_at" => now(),
        ]);
    }

    private function course(User $teacher, ClassGroup $group): void
    {
        $course = Course::create([
            "instructor_id" => $teacher->id, "subject_id" => Subject::where("slug", "matematica")->value("id"),
            "title" => "Frações sem medo", "description" => "O que são frações, como compará-las e como somá-las.",
            "is_published" => true, "published_at" => now(),
        ]);
        $course->classGroups()->attach($group->id);

        foreach ([
            ["title" => "O que é uma fração", "topic" => "Conceitos", "duration_minutes" => 10,
                "content" => "Uma fração representa partes iguais de um todo.\n\nEm 3/4, o denominador (4) diz em quantas partes o todo foi dividido e o numerador (3) diz quantas partes temos."],
            ["title" => "Somar com o mesmo denominador", "topic" => "Operações", "duration_minutes" => 10,
                "content" => "Quando o denominador é igual, soma-se só o numerador.\n\nExemplo: 1/5 + 2/5 = 3/5."],
            ["title" => "Verifique o que aprendeu", "topic" => "Operações", "type" => "quiz", "pass_score" => 50, "max_attempts" => 3,
                "questions" => [
                    ["text" => "Em 3/4, qual é o denominador?", "options" => ["3", "4", "7"], "correct" => 1],
                    ["text" => "Quanto é 1/5 + 2/5?", "options" => ["3/10", "3/5", "2/25"], "correct" => 1],
                ]],
        ] as $index => $lesson) {
            $course->lessons()->create([...$lesson, "position" => $index + 1]);
        }
    }
}

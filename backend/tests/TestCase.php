<?php

namespace Tests;

use App\Models\User;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Students\Models\Student;
use App\Modules\Users\Services\UserAccountService;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected string $seeder = CoreSeeder::class;

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    /** Cria uma instituição com filial, ano letivo e uma turma. */
    public function school(string $name = "Escola A", int $capacity = 30): object
    {
        $slug = str()->slug($name);
        $tenant = Tenant::create(["name" => $name, "slug" => $slug, "email" => "{$slug}@escola.test", "status" => "active"]);

        return TenantContext::run($tenant->id, function () use ($tenant, $capacity) {
            $branch = Branch::create(["name" => "Sede", "slug" => "sede", "is_main" => true, "status" => "active"]);
            $year = AcademicYear::create([
                "name" => "2026", "slug" => "2026", "start_date" => "2026-01-01",
                "end_date" => "2026-12-31", "is_current" => true, "status" => "active",
            ]);
            $group = ClassGroup::create([
                "branch_id" => $branch->id, "academic_year_id" => $year->id,
                "name" => "Turma 1", "slug" => "turma-1", "capacity" => $capacity,
            ]);

            return (object) compact("tenant", "branch", "year", "group");
        });
    }

    public function user(?object $school, string $role, ?string $email = null): User
    {
        return app(UserAccountService::class)->create([
            "name" => ucfirst($role),
            "email" => $email ?? $role . "." . str()->random(6) . "@teste.test",
            "password" => "segredo123",
        ], $role, $school?->tenant->id);
    }

    /** Aluno já matriculado na turma da escola. */
    public function student(object $school): Student
    {
        $user = $this->user($school, "student");

        return TenantContext::run($school->tenant->id, function () use ($school, $user) {
            $student = Student::create([
                "user_id" => $user->id, "branch_id" => $school->branch->id,
                "student_number" => str()->random(8), "entry_date" => "2026-01-10", "status" => "active",
            ]);
            app(\App\Modules\Enrollments\Services\EnrollmentService::class)->enroll($student, $school->group);

            return $student->refresh();
        });
    }

    public function enrollmentOf(Student $student): AcademicEnrollment
    {
        return AcademicEnrollment::where("student_id", $student->id)->firstOrFail();
    }

    public function loginAs(User $user): static
    {
        app("auth")->forgetGuards();
        Sanctum::actingAs($user->fresh());

        return $this;
    }
}

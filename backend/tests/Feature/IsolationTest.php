<?php

use App\Models\User;

it("isola os dados entre instituições", function () {
    $a = $this->school("Escola A");
    $b = $this->school("Escola B");
    $studentB = $this->student($b);
    $admin = $this->user($a, "admin");

    $this->loginAs($admin)->getJson("/api/v1/students")->assertOk()->assertJsonPath("total", 0);
    $this->getJson("/api/v1/students/{$studentB->id}")->assertNotFound();
    $this->deleteJson("/api/v1/students/{$studentB->id}")->assertNotFound();
    $this->getJson("/api/v1/class-groups/{$b->group->id}")->assertNotFound();
    $this->postJson("/api/v1/students/{$studentB->id}/enroll", ["class_group_id" => $b->group->id])->assertUnprocessable();
    $this->postJson("/api/v1/fees", [
        "student_id" => $studentB->id, "academic_year_id" => $a->year->id, "name" => "X",
        "amount" => 10, "due_date" => "2026-12-01", "type" => "tuition",
    ])->assertUnprocessable()->assertJsonValidationErrors("student_id");
    $this->getJson("/api/v1/students", ["X-Tenant-ID" => $b->tenant->id])->assertForbidden();
    $this->getJson("/api/v1/users/{$studentB->user_id}")->assertNotFound();
    $this->getJson("/api/v1/timetables/teacher/{$studentB->user_id}")->assertNotFound();
});

it("aplica permissões por papel", function () {
    $school = $this->school();
    $teacher = $this->user($school, "teacher");
    $this->loginAs($teacher)->getJson("/api/v1/students")->assertOk();
    $this->postJson("/api/v1/students", [])->assertForbidden();
    $this->getJson("/api/v1/fees")->assertForbidden();
    $this->getJson("/api/v1/users")->assertForbidden();
    $this->getJson("/api/v1/institutions")->assertForbidden();
    $this->postJson("/api/v1/branches", ["name" => "X"])->assertForbidden();
});

it("mostra a encarregados apenas os seus educandos", function () {
    $school = $this->school();
    [$mine, $other] = [$this->student($school), $this->student($school)];
    $parent = $this->user($school, "parent");
    App\Modules\Students\Models\Guardian::create([
        "tenant_id" => $school->tenant->id, "student_id" => $mine->id, "user_id" => $parent->id,
        "name" => "Mãe", "relationship" => "mãe", "is_primary" => true,
    ]);

    $this->loginAs($parent)->getJson("/api/v1/students")->assertOk()
        ->assertJsonPath("total", 1)->assertJsonPath("data.0.id", $mine->id);
    $this->getJson("/api/v1/students/{$other->id}")->assertNotFound();
    $this->getJson("/api/v1/expenses")->assertForbidden();
    $this->getJson("/api/v1/finance/dashboard")->assertForbidden();
});

it("impede escalada de privilégios na gestão de utilizadores", function () {
    $school = $this->school();
    $admin = $this->user($school, "admin");
    $secretary = $this->user($school, "secretary");
    $hr = $this->user($school, "hr");
    $new = fn ($role) => ["name" => "Novo", "email" => uniqid() . "@a.test", "password" => "segredo123", "role" => $role];

    $this->loginAs($secretary)->postJson("/api/v1/users", $new("director"))->assertForbidden();
    $this->postJson("/api/v1/users", $new("parent"))->assertCreated();
    $this->putJson("/api/v1/users/{$admin->id}", ["password" => "roubada123"])->assertForbidden();
    $this->putJson("/api/v1/users/{$hr->id}", ["password" => "roubada123"])->assertForbidden();
    $this->loginAs($hr)->postJson("/api/v1/users", $new("admin"))->assertForbidden();
    $this->loginAs($admin)->postJson("/api/v1/users", $new("super-admin"))->assertUnprocessable();
    $this->postJson("/api/v1/users", $new("financial"))->assertCreated()->assertJsonPath("role", "financial");
    $this->deleteJson("/api/v1/users/{$admin->id}")->assertUnprocessable();
    $this->getJson("/api/v1/users/directory")->assertOk()->assertJsonMissing(["email" => $hr->email]);
});

it("obriga o super administrador a escolher instituição para escrever", function () {
    $school = $this->school();
    $root = User::create(["name" => "Root", "email" => "root@a.test", "password" => "segredo123", "is_active" => true]);
    $root->assignRole("super-admin");

    $this->loginAs($root)->getJson("/api/v1/dashboard")->assertOk()->assertJsonPath("platform.institutions", 1);
    $this->postJson("/api/v1/subjects", ["name" => "Física", "code" => "F"])->assertUnprocessable();
    $this->postJson("/api/v1/subjects", ["name" => "Física", "code" => "F"], ["X-Tenant-ID" => $school->tenant->id])
        ->assertCreated()->assertJsonPath("tenant_id", $school->tenant->id);
});

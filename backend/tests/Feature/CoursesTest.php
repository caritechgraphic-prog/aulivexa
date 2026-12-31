<?php

use App\Modules\Communication\Models\Notification;
use App\Modules\Courses\Models\QuizAttempt;
use App\Modules\Students\Models\Student;
use Database\Seeders\ModuleSeeder;
use Illuminate\Support\Facades\DB;

function quizData(array $extra = []): array
{
    return [
        "type" => "quiz", "title" => "Questionário", "pass_score" => 50, "max_attempts" => 2,
        "questions" => [
            ["text" => "2 + 2?", "options" => ["3", "4"], "correct" => 1],
            ["text" => "3 + 3?", "options" => ["6", "7"], "correct" => 0],
        ],
        ...$extra,
    ];
}

it("leva o aluno da primeira aula ao fim do curso", function () {
    $school = $this->school();
    [$teacher, $student] = [$this->user($school, "teacher"), $this->student($school)];

    $course = $this->loginAs($teacher)->postJson("/api/v1/courses", [
        "title" => "Álgebra", "class_group_ids" => [$school->group->id],
    ])->assertCreated()->assertJsonPath("instructor_id", $teacher->id)
        ->assertJsonPath("class_group_ids", [$school->group->id])->json("id");
    $url = "/api/v1/courses/$course";

    // Um curso vazio não pode ser publicado.
    $this->putJson($url, ["is_published" => true])->assertUnprocessable();
    $lesson = $this->postJson("$url/lessons", ["type" => "lesson", "title" => "Introdução", "content" => "Olá"])->assertCreated()->json("id");
    $quiz = $this->postJson("$url/lessons", quizData())->assertCreated()->json("id");

    $this->loginAs($student->user)->getJson("/api/v1/courses")->assertOk()->assertJsonPath("total", 0);
    $this->getJson($url)->assertNotFound();

    $this->loginAs($teacher)->putJson($url, ["is_published" => true])->assertOk();
    $this->putJson($url, ["is_published" => false])->assertOk();
    $this->putJson($url, ["is_published" => true])->assertOk();
    expect(Notification::where("user_id", $student->user_id)->where("type", "course")->count())->toBe(1);

    $shown = $this->loginAs($student->user)->getJson($url)->assertOk()
        ->assertJsonPath("can_edit", false)->assertJsonPath("lessons.0.id", $lesson)
        ->assertJsonPath("lessons.1.questions.0.options", ["3", "4"]);
    expect($shown->json("lessons.1.questions.0"))->not->toHaveKey("correct");

    $this->postJson("$url/lessons/$quiz/complete")->assertUnprocessable();
    $this->postJson("$url/lessons/$lesson/complete")->assertOk();
    $this->postJson("$url/lessons/$lesson/complete")->assertOk();
    $this->getJson("/api/v1/courses")->assertJsonPath("data.0.completed_count", 1)->assertJsonPath("data.0.lessons_count", 2);

    $this->postJson("$url/lessons/$quiz/attempts", ["answers" => [1]])->assertUnprocessable();
    $this->postJson("$url/lessons/$quiz/attempts", ["answers" => [0, 1]])->assertCreated()
        ->assertJson(["score" => 0, "passed" => false, "results" => [false, false]]);
    $this->postJson("$url/lessons/$quiz/attempts", ["answers" => [1, 1]])->assertCreated()
        ->assertJson(["score" => 50, "passed" => true, "results" => [true, false]]);
    $this->postJson("$url/lessons/$quiz/attempts", ["answers" => [1, 0]])->assertUnprocessable();
    expect(QuizAttempt::count())->toBe(2);
    $this->getJson($url)->assertJsonPath("completed_count", 2)->assertJsonPath("lessons.1.best_score", 50)
        ->assertJsonPath("lessons.1.attempts_used", 2);

    $this->getJson("$url/progress")->assertForbidden();
    $this->loginAs($teacher)->getJson("$url/progress")->assertOk()->assertJsonCount(1, "students")
        ->assertJsonPath("students.0.completed_count", 2)->assertJsonPath("students.0.average_score", 50);
    $this->postJson("$url/lessons/$lesson/complete")->assertForbidden();

    // Aulas removidas deixam de contar para o progresso.
    $this->deleteJson("$url/lessons/$lesson")->assertOk();
    $this->deleteJson("$url/lessons/$quiz")->assertUnprocessable();
    $this->loginAs($student->user)->getJson("/api/v1/courses")
        ->assertJsonPath("data.0.completed_count", 1)->assertJsonPath("data.0.lessons_count", 1);
});

it("mostra os cursos só a quem se destinam", function () {
    [$a, $b] = [$this->school("Escola A"), $this->school("Escola B")];
    [$teacher, $colleague, $admin] = [$this->user($a, "teacher"), $this->user($a, "teacher"), $this->user($a, "admin")];
    [$student, $outsider] = [$this->student($a), $this->student($b)];

    $create = function (array $data) {
        $id = $this->postJson("/api/v1/courses", $data)->assertCreated()->json("id");
        $this->postJson("/api/v1/courses/$id/lessons", ["type" => "lesson", "title" => "Aula"])->assertCreated();
        $this->putJson("/api/v1/courses/$id", ["is_published" => true])->assertOk();

        return $id;
    };
    $this->loginAs($teacher);
    $open = $create(["title" => "Para todos"]);
    $class = $create(["title" => "Da turma", "class_group_ids" => [$a->group->id]]);
    $this->postJson("/api/v1/courses", ["title" => "X", "class_group_ids" => [$b->group->id]])->assertUnprocessable();
    // Um professor não entrega o curso a outra pessoa.
    $this->putJson("/api/v1/courses/$open", ["instructor_id" => $colleague->id])->assertOk()->assertJsonPath("instructor_id", $teacher->id);

    $this->loginAs($colleague)->getJson("/api/v1/courses")->assertJsonPath("total", 0);
    $this->putJson("/api/v1/courses/$open", ["title" => "Meu"])->assertNotFound();
    $this->postJson("/api/v1/courses/$open/lessons", ["type" => "lesson", "title" => "Y"])->assertNotFound();
    $this->loginAs($admin)->getJson("/api/v1/courses")->assertJsonPath("total", 2);

    $this->loginAs($student->user)->getJson("/api/v1/courses")->assertJsonPath("total", 2);
    foreach ([["post", "/api/v1/courses"], ["put", "/api/v1/courses/$open"], ["delete", "/api/v1/courses/$open"]] as [$method, $path]) {
        $this->json($method, $path, ["title" => "Z"])->assertForbidden();
    }
    $this->loginAs($outsider->user)->getJson("/api/v1/courses")->assertJsonPath("total", 0);
    $this->getJson("/api/v1/courses/$open")->assertNotFound();
    $this->loginAs($this->user($a, "parent"))->getJson("/api/v1/courses")->assertForbidden();

    // Quem sai da turma perde o curso da turma; um aluno inativo perde tudo.
    DB::table("academic_enrollments")->where("student_id", $student->id)->update(["status" => "transferred"]);
    $this->loginAs($student->user)->getJson("/api/v1/courses")->assertJsonPath("total", 1)->assertJsonPath("data.0.id", $open);
    $this->getJson("/api/v1/courses/$class")->assertNotFound();
    Student::whereKey($student->id)->update(["status" => "inactive"]);
    $this->getJson("/api/v1/courses")->assertJsonPath("total", 0);
});

it("valida questionários, ligações e ordem das aulas", function () {
    $school = $this->school();
    $this->loginAs($this->user($school, "teacher"));
    $course = $this->postJson("/api/v1/courses", ["title" => "Física"])->json("id");
    $url = "/api/v1/courses/$course/lessons";

    $this->postJson($url, quizData(["questions" => []]))->assertUnprocessable();
    $this->postJson($url, quizData(["questions" => [["text" => "?", "options" => ["a", "b"], "correct" => 2]]]))->assertUnprocessable();
    $this->postJson($url, ["type" => "lesson", "title" => "X", "video_url" => "javascript:alert(1)"])->assertUnprocessable();

    $first = $this->postJson($url, ["type" => "lesson", "title" => "A"])->assertCreated()->json("id");
    $second = $this->postJson($url, quizData())->assertCreated()->json("id");
    $this->putJson("$url/order", ["ids" => [$second]])->assertUnprocessable();
    $this->putJson("$url/order", ["ids" => [$second, $first]])->assertOk();
    $this->getJson("/api/v1/courses/$course")->assertJsonPath("lessons.0.id", $second)
        ->assertJsonPath("lessons.0.questions.0.correct", 1);
    $this->putJson("$url/$second", quizData(["type" => "lesson"]))->assertUnprocessable();
    $this->putJson("$url/$first", ["title" => "B"])->assertOk()->assertJsonPath("title", "B");
});

it("regista o módulo numa instalação existente sem repor permissões alteradas", function () {
    $this->seed(ModuleSeeder::class);
    $snapshot = fn () => DB::table("role_permissions")->join("permissions", "permissions.id", "=", "permission_id")
        ->join("roles", "roles.id", "=", "role_id")->where("permissions.module", "courses")
        ->get(["roles.name as role", "permissions.name"])->map(fn ($r) => "$r->role:$r->name")->sort()->values()->all();
    $seeded = $snapshot();
    $migration = require app_path("Modules/Courses/Database/Migrations/2026_12_31_000004_register_courses_module.php");

    // Uma alteração feita pela escola noutro módulo tem de se manter.
    $changed = DB::table("role_permissions")->where("permission_id", DB::table("permissions")->where("name", "finance.view")->value("id"));
    $changed->delete();
    $migration->down();
    expect($snapshot())->toBe([]);
    $migration->up();
    $migration->up();

    expect($snapshot())->toBe($seeded)->and($changed->count())->toBe(0)
        ->and(DB::table("modules")->where("name", "courses")->count())->toBe(1);

    // O módulo pode ser desligado na escola.
    $school = $this->school();
    $url = "/api/v1/institutions/{$school->tenant->id}/modules";
    $names = array_column($this->loginAs($this->user(null, "super-admin"))->getJson($url)->json("modules"), "name");
    expect($names)->toContain("courses");
    $this->putJson($url, ["modules" => array_values(array_diff($names, ["courses"]))])->assertOk();
    $this->loginAs($this->user($school, "admin"))->getJson("/api/v1/courses")->assertForbidden();
});

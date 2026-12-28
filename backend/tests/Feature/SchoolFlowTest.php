<?php

beforeEach(function () {
    $this->schoolA = $this->school();
    $this->admin = $this->user($this->schoolA, "admin");
    $this->loginAs($this->admin);
});

function offering($test): array
{
    $subject = $test->postJson("/api/v1/subjects", ["name" => "Matemática", "code" => "MAT"])->assertCreated()->json();

    return $test->postJson("/api/v1/course-offerings", [
        "class_group_id" => $test->schoolA->group->id, "subject_id" => $subject["id"],
    ])->assertCreated()->json();
}

it("cria, edita, matricula e remove um aluno só com os dados do formulário", function () {
    $created = $this->postJson("/api/v1/students", [
        "name" => "Ana", "email" => "ana@a.test", "phone" => "", "birth_date" => "2015-03-02", "gender" => "F",
        "class_group_id" => $this->schoolA->group->id,
        "guardians" => [["name" => "Rui", "relationship" => "pai"]],
    ])->assertCreated()->json("student");
    expect($created)->toMatchArray(["name" => "Ana", "birth_date" => "2015-03-02", "class_group_id" => $this->schoolA->group->id])
        ->and($created["guardians"][0]["is_primary"])->toBeTrue()
        ->and($created["student_number"])->toBe(now()->format("Y") . "0001");

    $url = "/api/v1/students/{$created["id"]}";
    $this->putJson($url, ["name" => "Ana Maria"])->assertOk()->assertJsonPath("student.name", "Ana Maria");
    $this->getJson("/api/v1/students?search=maria&status=")->assertOk()->assertJsonPath("total", 1);
    $this->getJson($url)->assertOk()->assertJsonCount(1, "enrollments");
    $this->postJson("$url/enroll", ["class_group_id" => $this->schoolA->group->id])->assertUnprocessable();
    $this->deleteJson($url)->assertOk();
    expect($this->schoolA->group->fresh()->current_students)->toBe(0);
    $this->postJson("/api/v1/students", ["name" => "Ana", "email" => "ana@a.test"])->assertCreated();
});

it("respeita a capacidade, transfere, desiste e rematricula", function () {
    $student = $this->student($this->schoolA);
    $id = $this->enrollmentOf($student)->id;
    $small = $this->postJson("/api/v1/class-groups", [
        "name" => "Turma 2", "academic_year_id" => $this->schoolA->year->id, "capacity" => 1,
    ])->assertCreated()->json("id");

    $this->postJson("/api/v1/enrollments/$id/transfer", ["new_class_group_id" => $small, "reason" => "Horário"])
        ->assertOk()->assertJsonPath("class_group_id", $small);
    expect($student->fresh()->class_group_id)->toBe($small);
    $other = $this->enrollmentOf($this->student($this->schoolA))->id;
    $this->postJson("/api/v1/enrollments/$other/transfer", ["new_class_group_id" => $small])->assertUnprocessable();
    $this->postJson("/api/v1/enrollments/$id/drop")->assertOk()->assertJsonPath("status", "dropped");
    expect($student->fresh()->status)->toBe("dropped");
    $this->postJson("/api/v1/enrollments/$id/reenroll", ["class_group_id" => $this->schoolA->group->id])
        ->assertCreated()->assertJsonPath("status", "active");
    $this->getJson("/api/v1/enrollments")->assertOk()->assertJsonPath("total", 2);
});

it("gere professores", function () {
    $teacher = $this->postJson("/api/v1/teachers", [
        "name" => "Paulo", "email" => "p@a.test", "employee_number" => "P1", "hire_date" => "2020-01-01", "department" => "Ciências",
    ])->assertCreated()->json("teacher");
    $this->getJson("/api/v1/teachers?search=paulo&department=Ciências")->assertOk()->assertJsonPath("total", 1);
    $this->putJson("/api/v1/teachers/{$teacher["id"]}", ["qualification" => "Mestrado"])->assertOk()->assertJsonPath("teacher.qualification", "Mestrado");
    $this->deleteJson("/api/v1/teachers/{$teacher["id"]}")->assertOk();
});

it("gere todos os recursos académicos", function () {
    $year = $this->schoolA->year->id;
    $level = $this->postJson("/api/v1/education-levels", ["name" => "Primário"])->assertCreated()->json("id");
    foreach ([
        "academic-programs" => ["name" => "Geral", "education_level_id" => $level],
        "classrooms" => ["name" => "Sala 1", "code" => "S1", "capacity" => 30],
        "academic-years" => ["name" => "2027", "start_date" => "2027-01-01", "end_date" => "2027-12-31", "is_current" => true],
        "academic-periods" => ["name" => "1º Trimestre", "type" => "trimester", "academic_year_id" => $year, "start_date" => "2026-01-01", "end_date" => "2026-04-30", "is_current" => true],
        "branches" => ["name" => "Norte"],
        "grade-scales" => ["name" => "Excelente", "letter_grade" => "A", "min_score" => 17, "max_score" => 20, "grade_point" => 4],
        "discounts" => ["name" => "Irmãos", "code" => "IRM", "type" => "percentage", "value" => 10, "valid_from" => "2026-01-01", "valid_until" => "2099-12-31"],
        "expense-categories" => ["name" => "Limpeza"],
    ] as $resource => $data) {
        $id = $this->postJson("/api/v1/$resource", $data)->assertCreated()->json("id");
        $this->putJson("/api/v1/$resource/$id", ["name" => "Outro"])->assertOk()->assertJsonPath("name", "Outro");
        $this->getJson("/api/v1/$resource/$id")->assertOk();
        expect($this->getJson("/api/v1/$resource")->assertOk()->json())->not->toBeEmpty();
        if ($resource !== "academic-years") {
            $this->deleteJson("/api/v1/$resource/$id")->assertOk();
        }
    }
    expect($this->schoolA->year->fresh()->is_current)->toBeFalse();
    $this->putJson("/api/v1/settings/moeda", ["value" => "MZN", "is_public" => true])->assertOk()->assertJsonPath("value", "MZN");
    $this->getJson("/api/v1/settings")->assertOk()->assertJsonCount(1);
});

it("regista avaliações e notas", function () {
    $offering = offering($this);
    $period = $this->postJson("/api/v1/academic-periods", [
        "name" => "T1", "type" => "trimester", "academic_year_id" => $this->schoolA->year->id,
        "start_date" => "2026-01-01", "end_date" => "2026-04-30",
    ])->json("id");
    $assessment = $this->postJson("/api/v1/assessments", [
        "course_offering_id" => $offering["id"], "academic_period_id" => $period, "name" => "Teste 1",
        "type" => "test", "max_score" => 20, "weight" => 50, "date" => "2026-02-01",
    ])->assertCreated()->json("id");
    $student = $this->student($this->schoolA);
    $grade = fn ($score) => ["assessment_id" => $assessment, "grades" => [["student_id" => $student->id, "score" => $score]]];

    $this->postJson("/api/v1/grades/bulk", $grade(25))->assertUnprocessable();
    $this->postJson("/api/v1/grades/bulk", $grade(15))->assertOk();
    $this->postJson("/api/v1/grades/bulk", $grade(16))->assertOk();
    $this->getJson("/api/v1/grades?assessment_id=$assessment")->assertOk()->assertJsonCount(1)->assertJsonPath("0.score", 16);
    $this->deleteJson("/api/v1/assessments/$assessment")->assertUnprocessable()->assertJsonValidationErrors("id");

    $this->loginAs($student->user)->getJson("/api/v1/grades")->assertOk()->assertJsonCount(0);
    $this->getJson("/api/v1/assessments")->assertOk()->assertJsonPath("total", 0);
    $this->loginAs($this->admin)->putJson("/api/v1/assessments/$assessment", ["is_published" => true])->assertOk();
    $this->loginAs($student->user)->getJson("/api/v1/grades")->assertOk()->assertJsonCount(1);
    $this->getJson("/api/v1/assessments")->assertOk()->assertJsonPath("total", 1);
});

it("regista presenças, relatório e ocorrências", function () {
    $offering = offering($this);
    $student = $this->student($this->schoolA);
    $enrollment = $this->enrollmentOf($student)->id;
    $body = ["course_offering_id" => $offering["id"], "date" => "2026-02-02", "records" => [["academic_enrollment_id" => $enrollment, "status" => "absent"]]];

    $this->postJson("/api/v1/attendances/bulk", $body)->assertOk();
    $this->postJson("/api/v1/attendances/bulk", $body)->assertOk();
    $this->postJson("/api/v1/attendances", ["academic_enrollment_id" => $enrollment, "course_offering_id" => $offering["id"], "date" => "2026-02-02", "status" => "present"])->assertUnprocessable();
    $list = $this->getJson("/api/v1/attendances?status=absent")->assertOk()->assertJsonPath("total", 1)->assertJsonPath("data.0.date", "2026-02-02");
    $this->postJson("/api/v1/attendances/{$list->json("data.0.id")}/justify", ["justification" => "Doente"])->assertOk()->assertJsonPath("status", "justified_absent");
    $this->getJson("/api/v1/attendances/report/class-group?class_group_id={$this->schoolA->group->id}&course_offering_id={$offering["id"]}&date_from=2026-01-01&date_to=2026-12-31")
        ->assertOk()->assertJsonPath("students.0.justified_absent", 1);

    $case = $this->postJson("/api/v1/attendance-disciplines", [
        "student_id" => $student->id, "date" => "2026-02-02", "type" => "warning", "severity" => "low", "description" => "Atraso",
    ])->assertCreated()->json("id");
    $this->getJson("/api/v1/attendance-disciplines?resolved=false")->assertOk()->assertJsonPath("total", 1);
    $this->postJson("/api/v1/attendance-disciplines/$case/resolve", ["action_taken" => "Conversa"])->assertOk();
    $this->getJson("/api/v1/attendance-disciplines?resolved=false")->assertOk()->assertJsonPath("total", 0);
    $this->loginAs($student->user)->getJson("/api/v1/attendances")->assertOk()->assertJsonPath("total", 1);
});

it("deteta conflitos de horário", function () {
    $offering = offering($this);
    $slot = [
        "class_group_id" => $this->schoolA->group->id, "course_offering_id" => $offering["id"],
        "teacher_id" => $this->user($this->schoolA, "teacher")->id,
        "classroom_id" => $this->postJson("/api/v1/classrooms", ["name" => "S", "code" => "S"])->json("id"),
        "day_of_week" => 1, "start_time" => "08:00", "end_time" => "09:00", "effective_from" => "2026-02-01",
    ];
    $id = $this->postJson("/api/v1/timetables", $slot)->assertCreated()->assertJsonPath("start_time", "08:00")->json("id");
    // Um horário sem data final também colide com um que começa antes dele.
    $this->postJson("/api/v1/timetables", [...$slot, "start_time" => "08:30", "end_time" => "09:30", "effective_from" => "2026-01-01"])
        ->assertUnprocessable()->assertJsonCount(3, "conflicts");
    $second = $this->postJson("/api/v1/timetables", [...$slot, "start_time" => "09:00", "end_time" => "10:00"])->assertCreated()->json("id");
    $this->putJson("/api/v1/timetables/$second", ["start_time" => "08:45"])->assertUnprocessable();
    $this->putJson("/api/v1/timetables/$id", ["notes" => "ok"])->assertOk();
    $this->getJson("/api/v1/timetables/class-group/{$this->schoolA->group->id}")->assertOk()->assertJsonCount(2, "schedule.1.slots");
});

it("não exclui registos académicos em uso", function () {
    $offering = offering($this);

    $this->deleteJson("/api/v1/subjects/{$offering["subject_id"]}")->assertUnprocessable()->assertJsonValidationErrors("id");
    $this->deleteJson("/api/v1/academic-years/{$this->schoolA->year->id}")->assertUnprocessable();
    $this->deleteJson("/api/v1/course-offerings/{$offering["id"]}")->assertOk();
    $this->deleteJson("/api/v1/subjects/{$offering["subject_id"]}")->assertOk();
});

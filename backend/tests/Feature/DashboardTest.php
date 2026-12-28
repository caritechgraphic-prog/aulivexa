<?php

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Academic\Models\EducationLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Fee;
use App\Modules\Finance\Models\Payment;
use App\Modules\Timetables\Models\Timetable;

it("fornece os gráficos do dashboard só com dados da própria escola", function () {
    $this->travelTo("2026-06-16 10:00:00");
    [$school, $other] = [$this->school("Escola A"), $this->school("Escola B")];
    [$admin, $teacher] = [$this->user($school, "admin"), $this->user($school, "teacher")];
    $first = $this->student($school);
    $second = $this->student($school);
    $this->student($other);

    TenantContext::run($school->tenant->id, function () use ($school, $teacher, $first, $second, $admin) {
        $second->update(["entry_date" => "2026-05-20"]);
        $level = EducationLevel::create(["name" => "Básico", "slug" => "basico", "order" => 1]);
        $school->group->update(["education_level_id" => $level->id]);
        $subject = Subject::create(["name" => "Física", "code" => "FIS", "slug" => "fisica", "education_level_id" => $level->id]);
        $room = Classroom::create(["branch_id" => $school->branch->id, "name" => "Sala 1", "code" => "S1", "capacity" => 30]);
        $offering = CourseOffering::create([
            "academic_year_id" => $school->year->id, "class_group_id" => $school->group->id, "subject_id" => $subject->id,
            "teacher_id" => $teacher->id, "name" => "Física", "code" => "FIS",
        ]);
        foreach ([[2, null], [3, null], [2, "2026-06-01"]] as [$day, $until]) {
            Timetable::create([
                "class_group_id" => $school->group->id, "course_offering_id" => $offering->id, "teacher_id" => $teacher->id,
                "classroom_id" => $room->id, "day_of_week" => $day, "start_time" => "08:00", "end_time" => "09:00",
                "effective_from" => "2026-01-01", "effective_until" => $until, "is_recurring" => true,
            ]);
        }
        $fee = Fee::create([
            "student_id" => $first->id, "academic_year_id" => $school->year->id, "name" => "Mensalidade",
            "amount" => 100, "type" => "tuition", "due_date" => "2026-07-01", "status" => "partial",
        ]);
        foreach ([["2026-06-02", 30], ["2026-04-10", 20], ["2025-06-10", 5]] as [$date, $amount]) {
            Payment::create([
                "fee_id" => $fee->id, "student_id" => $first->id, "user_id" => $admin->id, "amount" => $amount,
                "method" => "cash", "payment_date" => $date, "status" => "completed",
            ]);
        }
    });

    $data = $this->loginAs($admin)->getJson("/api/v1/dashboard")->assertOk()->json();
    expect(array_column($data["charts"]["student_growth"], "month"))->toBe(["2026-01", "2026-02", "2026-03", "2026-04", "2026-05", "2026-06"])
        ->and(array_column($data["charts"]["student_growth"], "value"))->toEqual([1, 1, 1, 1, 2, 2])
        ->and($data["charts"]["students_by_level"])->toBe([["label" => "Básico", "value" => 2]])
        ->and(array_column($data["charts"]["revenue"], "value"))->toEqual([0, 0, 0, 20, 0, 30])
        ->and($data["today"]["classes"])->toBe(1)
        ->and($data["today"]["schedule"][0])->toMatchArray(["start_time" => "08:00", "subject" => "Física", "classroom" => "Sala 1"]);

    expect($this->loginAs($teacher)->getJson("/api/v1/dashboard")->assertOk()->json("charts"))->not->toHaveKey("revenue");
    $student = $this->loginAs($first->user)->getJson("/api/v1/dashboard")->assertOk()->json();
    expect($student["charts"])->toBe([])->and($student["today"])->not->toHaveKey("absences");

    $this->loginAs($this->user(null, "super-admin"))->getJson("/api/v1/dashboard")->assertOk()
        ->assertJsonPath("charts.institution_growth.5.value", 2)
        ->assertJsonPath("charts.institutions_by_status.0", ["label" => "active", "value" => 2]);
});

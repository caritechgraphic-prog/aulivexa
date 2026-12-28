<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Teacher extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "user_id",
        "employee_number",
        "branch_id",
        "hire_date",
        "contract_type", // full_time, part_time, contractor, substitute
        "status", // active, inactive, on_leave, terminated
        "qualification",
        "specialization",
        "department",
        "qualifications", // JSON array of degrees/certifications
        "subjects", // JSON array of subject IDs they can teach
        "education_levels", // JSON array of education level IDs they can teach
        "max_hours_per_week",
        "hourly_rate",
        "monthly_salary",
        "bank_account",
        "emergency_contact",
        "emergency_phone",
        "notes",
        "settings",
    ];

    // Dados salariais e bancários não são expostos nas listagens.
    protected $hidden = ["bank_account", "hourly_rate", "monthly_salary"];

    protected $casts = [
        "hire_date" => DateOnly::class,
        "qualifications" => "array",
        "subjects" => "array",
        "education_levels" => "array",
        "max_hours_per_week" => "integer",
        "hourly_rate" => "float",
        "monthly_salary" => "float",
        "bank_account" => "array",
        "settings" => "array",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Branch::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(\App\Modules\Academic\Models\TeachingAssignment::class, "teacher_id", "user_id");
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(\App\Modules\Academic\Models\ClassGroup::class, "teacher_id", "user_id");
    }

    public function courseOfferings(): HasMany
    {
        return $this->hasMany(\App\Modules\Academic\Models\CourseOffering::class, "teacher_id", "user_id");
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(\App\Modules\Timetables\Models\Timetable::class, "teacher_id", "user_id");
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(\App\Modules\Attendance\Models\Attendance::class, "teacher_id", "user_id");
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(TeacherLeave::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TeacherDocument::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(TeacherEvaluation::class);
    }

    public function payroll(): HasMany
    {
        return $this->hasMany(TeacherPayroll::class);
    }

    public function getCurrentAssignments()
    {
        return $this->teachingAssignments()
            ->where("is_active", true)
            ->whereHas("courseOffering.academicYear", function ($q) {
                $q->where("is_current", true);
            })
            ->get();
    }

    public function getTotalHoursThisWeek()
    {
        return $this->getCurrentAssignments()->sum(fn($a) => $a->courseOffering->hours_per_week ?? 0);
    }
}


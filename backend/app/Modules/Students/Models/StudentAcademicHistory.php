<?php

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAcademicHistory extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "academic_year_id",
        "class_group_id",
        "education_level_id",
        "academic_program_id",
        "status", // promoted, retained, transferred, graduated, dropped
        "final_average",
        "attendance_percentage",
        "conduct_grade",
        "observations",
        "settings",
    ];

    protected $casts = [
        "final_average" => "float",
        "attendance_percentage" => "float",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\ClassGroup::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\EducationLevel::class);
    }

    public function academicProgram(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicProgram::class);
    }
}


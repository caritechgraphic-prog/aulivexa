<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CourseOffering extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "academic_year_id",
        "class_group_id",
        "subject_id",
        "academic_program_id",
        "program_version_id",
        "teacher_id",
        "name",
        "code",
        "credits",
        "hours_per_week",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "credits" => "integer",
        "hours_per_week" => "integer",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function academicYear()
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function classGroup()
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicProgram()
    {
        return $this->belongsTo(AcademicProgram::class);
    }

    public function programVersion()
    {
        return $this->belongsTo(ProgramVersion::class);
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }

    public function teachingAssignments()
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function timetables()
    {
        return $this->hasMany(\App\Modules\Timetables\Models\Timetable::class);
    }
}


<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ClassGroup extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "branch_id",
        "academic_year_id",
        "education_level_id",
        "academic_program_id",
        "name",
        "slug",
        "code",
        "capacity",
        "current_students",
        "shift",
        "room_id",
        "teacher_id",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "capacity" => "integer",
        "current_students" => "integer",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function branch()
    {
        return $this->belongsTo(\App\Modules\Core\Models\Branch::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function educationLevel()
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function academicProgram()
    {
        return $this->belongsTo(AcademicProgram::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class, "room_id");
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }

    public function students()
    {
        return $this->hasMany(AcademicEnrollment::class);
    }

    public function courseOfferings()
    {
        return $this->hasMany(CourseOffering::class);
    }

    public function timetables()
    {
        return $this->hasMany(\App\Modules\Timetables\Models\Timetable::class);
    }
}


<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Timetable extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "academic_year_id",
        "class_group_id",
        "course_offering_id",
        "classroom_id",
        "teacher_id",
        "day_of_week", // 0=Sunday, 1=Monday, ..., 6=Saturday
        "start_time",
        "end_time",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "day_of_week" => "integer",
        "start_time" => "datetime:H:i",
        "end_time" => "datetime:H:i",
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

    public function courseOffering()
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }
}


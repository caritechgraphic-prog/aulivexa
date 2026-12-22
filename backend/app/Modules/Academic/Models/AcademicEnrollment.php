<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "class_group_id",
        "academic_year_id",
        "enrollment_date",
        "status", // active, cancelled, completed, transferred
        "enrollment_type", // new, renewal, transfer
        "previous_school",
        "notes",
        "settings",
    ];

    protected $casts = [
        "enrollment_date" => "date",
        "settings" => "array",
    ];

    public function student()
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
    }

    public function classGroup()
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function grades()
    {
        return $this->hasMany(\App\Modules\Assessments\Models\Grade::class);
    }

    public function attendances()
    {
        return $this->hasMany(\App\Modules\Attendance\Models\Attendance::class);
    }
}


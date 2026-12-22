<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "academic_enrollment_id",
        "course_offering_id",
        "teacher_id",
        "date",
        "status", // present, absent, late, justified_absent, excused
        "justification",
        "justified_by",
        "justified_at",
        "check_in_time",
        "check_out_time",
        "notes",
        "settings",
    ];

    protected $casts = [
        "date" => "date",
        "check_in_time" => "datetime:H:i",
        "check_out_time" => "datetime:H:i",
        "justified_at" => "datetime",
        "settings" => "array",
    ];

    public function academicEnrollment(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicEnrollment::class);
    }

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\CourseOffering::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }

    public function justifiedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "justified_by");
    }
}


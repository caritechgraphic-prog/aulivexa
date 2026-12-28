<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use App\Modules\Core\Casts\TimeOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;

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
        "date" => DateOnly::class,
        "check_in_time" => TimeOnly::class,
        "check_out_time" => TimeOnly::class,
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

    public function justifiedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "justified_by");
    }
}


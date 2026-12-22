<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherPayroll extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "teacher_id",
        "academic_year_id",
        "month",
        "year",
        "base_salary",
        "hours_worked",
        "hourly_overtime",
        "overtime_pay",
        "bonuses",
        "deductions",
        "net_pay",
        "status", // draft, processed, paid
        "paid_at",
        "payment_method",
        "notes",
        "settings",
    ];

    protected $casts = [
        "month" => "integer",
        "year" => "integer",
        "base_salary" => "decimal:2",
        "hours_worked" => "decimal:2",
        "hourly_overtime" => "decimal:2",
        "overtime_pay" => "decimal:2",
        "bonuses" => "decimal:2",
        "deductions" => "decimal:2",
        "net_pay" => "decimal:2",
        "paid_at" => "datetime",
        "settings" => "array",
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }
}


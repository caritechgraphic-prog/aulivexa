<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherPayroll extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $table = "teacher_payroll";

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
        "base_salary" => "float",
        "hours_worked" => "float",
        "hourly_overtime" => "float",
        "overtime_pay" => "float",
        "bonuses" => "float",
        "deductions" => "float",
        "net_pay" => "float",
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


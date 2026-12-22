<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installment extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "fee_id",
        "student_id",
        "academic_year_id",
        "installment_number",
        "total_installments",
        "amount",
        "due_date",
        "paid_date",
        "status", // pending, paid, overdue, cancelled
        "late_fee_applied",
        "settings",
    ];

    protected $casts = [
        "installment_number" => "integer",
        "total_installments" => "integer",
        "amount" => "decimal:2",
        "due_date" => "date",
        "paid_date" => "date",
        "late_fee_applied" => "decimal:2",
        "settings" => "array",
    ];

    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }
}


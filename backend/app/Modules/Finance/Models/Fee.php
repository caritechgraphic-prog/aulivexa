<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "academic_year_id",
        "name",
        "slug",
        "code",
        "description",
        "type", // tuition, enrollment, monthly, annual, exam, certificate, library, lab, transport, uniform, other
        "amount",
        "currency",
        "billing_frequency", // one_time, monthly, quarterly, semester, annual
        "due_day", // dia do mês para vencimento
        "grace_period_days", // dias de carência
        "late_fee_percentage",
        "late_fee_fixed",
        "is_recurring",
        "is_active",
        "applies_to_all", // se aplica a todos os alunos
        "education_levels", // JSON array of education level IDs
        "academic_programs", // JSON array of program IDs
        "status",
        "settings",
    ];

    protected $casts = [
        "amount" => "decimal:2",
        "late_fee_percentage" => "decimal:2",
        "late_fee_fixed" => "decimal:2",
        "due_day" => "integer",
        "grace_period_days" => "integer",
        "is_recurring" => "boolean",
        "is_active" => "boolean",
        "applies_to_all" => "boolean",
        "education_levels" => "array",
        "academic_programs" => "array",
        "settings" => "array",
    ];

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

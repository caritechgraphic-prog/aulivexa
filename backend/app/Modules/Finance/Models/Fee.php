<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $attributes = ["currency" => "MZN"];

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
        "due_date",
        "settings",
    ];

    protected $casts = [
        "due_date" => \App\Modules\Core\Casts\DateOnly::class,
        "amount" => "float",
        "late_fee_percentage" => "float",
        "late_fee_fixed" => "float",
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

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Students\Models\Student::class, "student_id");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function amountPaid(): float
    {
        return round((float) $this->payments()->where("status", "completed")->sum("amount"), 2);
    }

    /**
     * Recalcula o estado a partir dos pagamentos e do vencimento.
     */
    public function refreshStatus(): void
    {
        if (in_array($this->status, ["cancelled", "waived"], true)) {
            return;
        }

        $paid = $this->amountPaid();

        $this->update(["status" => match (true) {
            $paid >= $this->amount => "paid",
            $this->due_date !== null && $this->due_date->lt(today()) => "overdue",
            $paid > 0 => "partial",
            default => "pending",
        }]);
    }

    /**
     * Marca como vencidas as taxas em aberto cujo prazo terminou.
     */
    public static function markOverdue(): int
    {
        return static::query()
            ->whereIn("status", ["pending", "partial"])
            ->where("due_date", "<", today()->toDateString())
            ->update(["status" => "overdue"]);
    }
}

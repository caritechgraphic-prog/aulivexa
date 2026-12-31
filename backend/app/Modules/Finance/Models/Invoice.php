<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $attributes = ["currency" => "MZN"];

    protected $fillable = [
        "tenant_id",
        "student_id",
        "academic_year_id",
        "academic_enrollment_id",
        "invoice_number",
        "type", // fee, installment, penalty, adjustment, refund
        "status", // draft, pending, partial, paid, overdue, cancelled, refunded
        "issue_date",
        "due_date",
        "paid_date",
        "subtotal",
        "discount_amount",
        "tax_amount",
        "late_fee_amount",
        "total_amount",
        "paid_amount",
        "balance_amount",
        "currency",
        "payment_method", // cash, card, transfer, pix, boleto, other
        "notes",
        "settings",
    ];

    protected $casts = [
        "issue_date" => DateOnly::class,
        "due_date" => DateOnly::class,
        "paid_date" => DateOnly::class,
        "subtotal" => "float",
        "discount_amount" => "float",
        "tax_amount" => "float",
        "late_fee_amount" => "float",
        "total_amount" => "float",
        "paid_amount" => "float",
        "balance_amount" => "float",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Students\Models\Student::class, "student_id");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function academicEnrollment(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicEnrollment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(InvoiceDiscount::class);
    }

    public function isOverdue(): bool
    {
        return $this->status !== "paid" && $this->due_date->isPast();
    }

    public function getDaysOverdue(): int
    {
        if ($this->isOverdue()) {
            return (int) $this->due_date->diffInDays(today());
        }
        return 0;
    }
}


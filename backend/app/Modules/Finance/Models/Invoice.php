<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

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
        "issue_date" => "date",
        "due_date" => "date",
        "paid_date" => "date",
        "subtotal" => "decimal:2",
        "discount_amount" => "decimal:2",
        "tax_amount" => "decimal:2",
        "late_fee_amount" => "decimal:2",
        "total_amount" => "decimal:2",
        "paid_amount" => "decimal:2",
        "balance_amount" => "decimal:2",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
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
            return $this->due_date->diffInDays(now());
        }
        return 0;
    }
}


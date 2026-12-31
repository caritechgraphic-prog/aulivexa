<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields;

    protected $table = "subscription_invoices";

    protected $appends = ["is_paid", "is_overdue", "formatted_amount"];

    protected $attributes = ["currency" => "MZN"];

    protected $fillable = [
        'tenant_id',
        'subscription_id',
        'invoice_number',
        'status',
        'amount',
        'currency',
        'billing_cycle',
        'period_start',
        'period_end',
        'due_date',
        'paid_at',
        'pdf_url',
        'stripe_invoice_id',
        'paddle_transaction_id',
        'metadata',
        'settings',
    ];

    protected $casts = [
        'amount' => "float",
        'period_start' => DateOnly::class,
        'period_end' => DateOnly::class,
        'due_date' => DateOnly::class,
        'paid_at' => 'datetime',
        'metadata' => 'array',
        'settings' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->isPaid();
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_date && $this->due_date->isPast();
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 2, ',', '.') . ' ' . ($this->currency === "MZN" ? "MT" : $this->currency);
    }
}

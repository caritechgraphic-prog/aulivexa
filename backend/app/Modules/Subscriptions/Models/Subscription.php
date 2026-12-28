<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields;

    protected $appends = ["is_active", "is_on_trial", "is_cancelled", "is_past_due", "days_until_renewal", "current_price"];

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'billing_cycle',
        'current_period_start',
        'current_period_end',
        'trial_ends_at',
        'cancelled_at',
        'cancel_at_period_end',
        'quantity',
        'metadata',
        'stripe_subscription_id',
        'stripe_customer_id',
        'paddle_subscription_id',
        'paddle_customer_id',
        'settings',
    ];

    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'trial_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'cancel_at_period_end' => 'boolean',
        'quantity' => 'integer',
        'metadata' => 'array',
        'settings' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->isActive();
    }

    public function getIsOnTrialAttribute(): bool
    {
        return $this->isOnTrial();
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->isCancelled();
    }

    public function getIsPastDueAttribute(): bool
    {
        return $this->isPastDue();
    }

    public function getDaysUntilRenewalAttribute(): ?int
    {
        return $this->daysUntilRenewal();
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trialing']);
    }

    public function isOnTrial(): bool
    {
        return $this->status === 'trialing' && $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isPastDue(): bool
    {
        return $this->status === 'past_due';
    }

    public function daysUntilRenewal(): ?int
    {
        if (!$this->current_period_end) return null;
        return (int) ceil(now()->diffInDays($this->current_period_end, false));
    }

    public function getCurrentPriceAttribute(): float
    {
        return $this->billing_cycle === 'yearly' ? (float) $this->plan?->price_yearly : (float) $this->plan?->price_monthly;
    }
}

<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields;

    protected $appends = ["formatted_price_monthly", "formatted_price_yearly", "yearly_discount_percent"];

    protected $attributes = ["currency" => "MZN"];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'currency',
        'max_students',
        'max_teachers',
        'max_branches',
        'max_storage_gb',
        'features',
        'is_active',
        'is_popular',
        'sort_order',
        'stripe_price_id_monthly',
        'stripe_price_id_yearly',
        'paddle_price_id_monthly',
        'paddle_price_id_yearly',
        'settings',
    ];

    protected $casts = [
        'price_monthly' => "float",
        'price_yearly' => "float",
        'max_students' => 'integer',
        'max_teachers' => 'integer',
        'max_branches' => 'integer',
        'max_storage_gb' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
        'sort_order' => 'integer',
        'settings' => 'array',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function getFormattedPriceMonthlyAttribute(): string
    {
        return number_format($this->price_monthly, 2, ',', '.') . ' ' . ($this->currency === "MZN" ? "MT" : $this->currency);
    }

    public function getFormattedPriceYearlyAttribute(): string
    {
        return number_format($this->price_yearly, 2, ',', '.') . ' ' . ($this->currency === "MZN" ? "MT" : $this->currency);
    }

    public function getYearlyDiscountPercentAttribute(): int
    {
        if ($this->price_monthly <= 0) return 0;
        $yearlyEquivalent = $this->price_monthly * 12;
        $discount = (($yearlyEquivalent - $this->price_yearly) / $yearlyEquivalent) * 100;
        return (int) round($discount);
    }
}

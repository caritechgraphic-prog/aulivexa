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

class Discount extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "fee_id",
        "name",
        "code",
        "description",
        "type", // percentage, fixed_amount
        "value",
        "max_uses",
        "used_count",
        "valid_from",
        "valid_until",
        "is_active",
        "conditions", // JSON: student criteria, sibling discount, merit, financial need, etc.
        "settings",
    ];

    protected $casts = [
        "value" => "float",
        "max_uses" => "integer",
        "used_count" => "integer",
        "valid_from" => DateOnly::class,
        "valid_until" => DateOnly::class,
        "is_active" => "boolean",
        "conditions" => "array",
        "settings" => "array",
    ];

    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    public function invoiceDiscounts(): HasMany
    {
        return $this->hasMany(InvoiceDiscount::class);
    }
}


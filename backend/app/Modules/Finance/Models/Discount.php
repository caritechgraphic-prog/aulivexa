<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Discount extends Model
{
    use HasFactory;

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
        "value" => "decimal:2",
        "max_uses" => "integer",
        "used_count" => "integer",
        "valid_from" => "date",
        "valid_until" => "date",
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


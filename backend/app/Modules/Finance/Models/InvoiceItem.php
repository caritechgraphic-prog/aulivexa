<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "invoice_id",
        "fee_id",
        "description",
        "quantity",
        "unit_price",
        "discount_amount",
        "tax_amount",
        "total_amount",
        "settings",
    ];

    protected $casts = [
        "quantity" => "integer",
        "unit_price" => "decimal:2",
        "discount_amount" => "decimal:2",
        "tax_amount" => "decimal:2",
        "total_amount" => "decimal:2",
        "settings" => "array",
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }
}


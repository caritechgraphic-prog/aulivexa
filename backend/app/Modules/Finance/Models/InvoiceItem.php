<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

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
        "unit_price" => "float",
        "discount_amount" => "float",
        "tax_amount" => "float",
        "total_amount" => "float",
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


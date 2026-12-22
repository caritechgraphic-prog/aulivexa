<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "fee_id",
        "invoice_id",
        "student_id",
        "user_id",
        "amount",
        "currency",
        "payment_method", // cash, card, transfer, pix, boleto, check, other
        "transaction_id",
        "reference_number",
        "paid_at",
        "status", // pending, completed, failed, refunded, cancelled
        "gateway", // stripe, paypal, mercadopago, manual, other
        "gateway_response",
        "notes",
        "settings",
    ];

    protected $casts = [
        "amount" => "decimal:2",
        "paid_at" => "datetime",
        "gateway_response" => "array",
        "settings" => "array",
    ];

    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "user_id");
    }
}

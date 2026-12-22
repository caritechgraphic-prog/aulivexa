<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "payment_id",
        "receipt_number",
        "series",
        "issued_at",
        "status", // issued, cancelled
        "pdf_path",
        "settings",
    ];

    protected $casts = [
        "issued_at" => "datetime",
        "settings" => "array",
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}


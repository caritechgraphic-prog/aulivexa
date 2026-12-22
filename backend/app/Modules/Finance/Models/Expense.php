<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "branch_id",
        "expense_category_id",
        "user_id",
        "name",
        "description",
        "amount",
        "currency",
        "expense_date",
        "due_date",
        "paid_date",
        "status", // draft, pending, paid, cancelled
        "payment_method", // cash, card, transfer, pix, boleto, check, other
        "supplier",
        "document_number",
        "document_path",
        "is_recurring",
        "recurrence_pattern", // monthly, quarterly, annual
        "notes",
        "settings",
    ];

    protected $casts = [
        "amount" => "decimal:2",
        "expense_date" => "date",
        "due_date" => "date",
        "paid_date" => "date",
        "is_recurring" => "boolean",
        "settings" => "array",
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "user_id");
    }
}

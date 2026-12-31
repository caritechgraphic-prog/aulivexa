<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Core\Http\Controllers\CrudController;
use App\Modules\Communication\Services\Notifier;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\Fee;
use App\Modules\Finance\Models\Payment;
use App\Modules\Students\Support\StudentVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Taxas, pagamentos e despesas. Categorias de despesa e descontos usam o
 * CRUD genérico.
 */
class FinanceController extends CrudController
{
    private const FEE_RELATIONS = ["student", "academicYear:id,name"];
    private const METHODS = "cash,card,transfer,pix,check,other";

    protected function definitions(): array
    {
        return [
            "expense-categories" => [
                "model" => ExpenseCategory::class,
                "usedBy" => [[Expense::class, "category_id", "despesas"]],
                "paginate" => false,
                "filters" => ["is_active"],
                "rules" => fn ($model) => [
                    "name" => "required|string|max:100",
                    "slug" => "nullable|string|max:100|tenant_unique:expense_categories,slug," . $model?->id,
                    "description" => "nullable|string",
                    "color" => ["sometimes", "regex:/^#[0-9a-fA-F]{6}$/"],
                    "icon" => "nullable|string|max:50",
                    "is_active" => "sometimes|boolean",
                ],
            ],
            "discounts" => [
                "model" => Discount::class,
                "paginate" => false,
                "with" => ["fee:id,name"],
                "filters" => ["is_active"],
                "rules" => fn ($model) => [
                    "fee_id" => "nullable|uuid|tenant_exists:fees",
                    "name" => "required|string|max:255",
                    "code" => "required|string|max:50|tenant_unique:discounts,code," . $model?->id,
                    "description" => "nullable|string",
                    "type" => "required|in:percentage,fixed_amount",
                    "value" => "required|numeric|min:0.01" . (request("type", $model?->type) === "percentage" ? "|max:100" : ""),
                    "max_uses" => "nullable|integer|min:1",
                    "valid_from" => "required|date",
                    "valid_until" => "required|date|after_or_equal:valid_from",
                    "is_active" => "sometimes|boolean",
                ],
            ],
        ];
    }

    public function indexFees(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        Fee::markOverdue();

        $query = StudentVisibility::apply(
            Fee::with(self::FEE_RELATIONS)->withSum(["payments as paid_amount" => fn ($q) => $q->where("status", "completed")], "amount"),
            $request->user()
        );

        $query->when($request->query("student_id"), fn ($q, $id) => $q->where("student_id", $id))
            ->when($request->query("academic_year_id"), fn ($q, $id) => $q->where("academic_year_id", $id))
            // "open" agrupa tudo o que ainda pode receber pagamentos.
            ->when($request->query("status"), fn ($q, $status) => $status === "open"
                ? $q->whereIn("status", ["pending", "partial", "overdue"])
                : $q->where("status", $status))
            ->when($request->query("search"), fn ($q, $term) => $this->searchWithStudent($q, $term, "name"));

        return response()->json($query->orderBy("due_date")->paginate((int) $request->query("per_page", 15)));
    }

    public function storeFee(Request $request): JsonResponse
    {
        $fee = Fee::create($request->validate($this->feeRules()));
        $fee->refreshStatus();
        $fee->load(self::FEE_RELATIONS);
        Notifier::send([$fee->student?->user_id], $fee->tenant_id, "finance", "Nova taxa",
            "Foi registada a taxa \"{$fee->name}\" com vencimento em {$fee->due_date->format('d/m/Y')}.", "/finance");

        return response()->json(["message" => "Taxa criada com sucesso", "fee" => $fee], 201);
    }

    public function updateFee(Request $request, string $id): JsonResponse
    {
        $fee = Fee::findOrFail($id);
        $rules = array_map(fn ($rule) => "sometimes|{$rule}", $this->feeRules());
        $data = $request->validate($rules + ["status" => "sometimes|in:pending,paid,partial,overdue,cancelled,waived"]);

        if ($fee->payments()->exists() && isset($data["student_id"]) && $data["student_id"] !== $fee->student_id) {
            throw ValidationException::withMessages(["student_id" => "A taxa já tem pagamentos deste aluno."]);
        }

        if (isset($data["amount"]) && $data["amount"] < $fee->amountPaid()) {
            throw ValidationException::withMessages(["amount" => "O valor é inferior ao que já foi pago."]);
        }

        // Só anular/isentar é decisão manual; os outros estados são calculados.
        if (isset($data["status"]) && !in_array($data["status"], ["cancelled", "waived"], true)) {
            $data["status"] = "pending";
        }

        $fee->update($data);
        $fee->refreshStatus();

        return response()->json(["message" => "Taxa atualizada com sucesso", "fee" => $fee->load(self::FEE_RELATIONS)]);
    }

    /**
     * Aplica um desconto a uma taxa em aberto (uma única vez por taxa).
     */
    public function applyDiscount(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(["discount_id" => "required|uuid|tenant_exists:discounts"]);

        $fee = DB::transaction(function () use ($data, $id) {
            $fee = Fee::lockForUpdate()->findOrFail($id);
            $discount = Discount::lockForUpdate()->findOrFail($data["discount_id"]);
            $error = match (true) {
                !in_array($fee->status, ["pending", "partial", "overdue"], true) => "Esta taxa não aceita descontos.",
                isset($fee->settings["discount"]) => "Esta taxa já tem um desconto aplicado.",
                $discount->fee_id !== null && $discount->fee_id !== $fee->id => "O desconto destina-se a outra taxa.",
                !$discount->is_active,
                $discount->valid_from->gt(today()),
                $discount->valid_until->lt(today()) => "O desconto não está em vigor.",
                $discount->max_uses !== null && $discount->used_count >= $discount->max_uses => "O desconto atingiu o limite de utilizações.",
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(["discount_id" => $error]);
            }

            $value = $discount->type === "percentage" ? $fee->amount * $discount->value / 100 : $discount->value;
            $newAmount = max(round($fee->amount - $value, 2), $fee->amountPaid(), 0);
            $fee->update([
                "amount" => $newAmount,
                "settings" => [...($fee->settings ?? []), "discount" => [
                    "id" => $discount->id,
                    "code" => $discount->code,
                    "original_amount" => $fee->amount,
                ]],
            ]);
            $discount->increment("used_count");
            $fee->refreshStatus();

            return $fee;
        });

        return response()->json(["message" => "Desconto aplicado com sucesso", "fee" => $fee->load(self::FEE_RELATIONS)]);
    }

    public function destroyFee(string $id): JsonResponse
    {
        $fee = Fee::findOrFail($id);

        if ($fee->payments()->exists()) {
            throw ValidationException::withMessages(["fee" => "A taxa já tem pagamentos; cancele-a em vez de a remover."]);
        }

        $fee->delete();

        return response()->json(["message" => "Taxa removida com sucesso"]);
    }

    public function indexPayments(Request $request): JsonResponse
    {
        $request->validate([
            "per_page" => "sometimes|integer|min:1|max:200",
            "date_from" => "sometimes|date",
            "date_to" => "sometimes|date",
        ]);
        $query = StudentVisibility::apply(Payment::with(["fee:id,name,amount", "student", "user:id,name"]), $request->user());

        foreach (["student_id", "fee_id", "method"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        $query->when($request->query("date_from"), fn ($q, $date) => $q->where("payment_date", ">=", $date))
            ->when($request->query("date_to"), fn ($q, $date) => $q->where("payment_date", "<=", $date))
            ->when($request->query("search"), fn ($q, $term) => $this->searchWithStudent($q, $term, "reference"));

        return response()->json($query->latest("payment_date")->latest()->paginate((int) $request->query("per_page", 15)));
    }

    public function storePayment(Request $request): JsonResponse
    {
        $data = $request->validate([
            "fee_id" => "required|uuid|tenant_exists:fees",
            "student_id" => "nullable|uuid|tenant_exists:students",
            "amount" => "required|numeric|min:0.01",
            "payment_date" => "required|date",
            "method" => "required|in:" . self::METHODS,
            "reference" => "nullable|string|max:255",
            "notes" => "nullable|string",
        ]);

        $payment = DB::transaction(function () use ($request, $data) {
            // O bloqueio evita que dois pagamentos simultâneos excedam o valor.
            $fee = Fee::lockForUpdate()->findOrFail($data["fee_id"]);

            if (in_array($fee->status, ["paid", "cancelled", "waived"], true)) {
                throw ValidationException::withMessages(["fee_id" => "Esta taxa não aceita pagamentos."]);
            }

            if (!empty($data["student_id"]) && $data["student_id"] !== $fee->student_id) {
                throw ValidationException::withMessages(["student_id" => "A taxa pertence a outro aluno."]);
            }

            $remaining = round($fee->amount - $fee->amountPaid(), 2);

            if (round($data["amount"], 2) > $remaining) {
                throw ValidationException::withMessages([
                    "amount" => "O valor excede o saldo em dívida (" . number_format($remaining, 2, ",", ".") . ").",
                ]);
            }

            $payment = Payment::create([
                ...$data,
                "student_id" => $fee->student_id,
                "user_id" => $request->user()->id,
                "currency" => $fee->currency ?? "MZN",
                "status" => "completed",
            ]);
            $fee->refreshStatus();

            return $payment;
        });

        return response()->json([
            "message" => "Pagamento registrado com sucesso",
            "payment" => $payment->load(["fee", "student", "user:id,name"]),
        ], 201);
    }

    public function indexExpenses(Request $request): JsonResponse
    {
        $request->validate([
            "per_page" => "sometimes|integer|min:1|max:200",
            "date_from" => "sometimes|date",
            "date_to" => "sometimes|date",
        ]);
        $query = Expense::with(["category:id,name,color,icon", "user:id,name"]);

        foreach (["category_id", "status"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        $query->when($request->query("date_from"), fn ($q, $date) => $q->where("expense_date", ">=", $date))
            ->when($request->query("date_to"), fn ($q, $date) => $q->where("expense_date", "<=", $date))
            ->when($request->query("search"), function ($q, $term) {
                $term = "%" . mb_strtolower($term) . "%";
                $q->where(fn ($w) => $w->whereRaw("lower(name) like ?", [$term])->orWhereRaw("lower(supplier) like ?", [$term]));
            });

        return response()->json($query->latest("expense_date")->latest()->paginate((int) $request->query("per_page", 15)));
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $expense = Expense::create([
            "status" => "pending",
            ...$request->validate($this->expenseRules()),
            "user_id" => $request->user()->id,
        ]);

        return response()->json([
            "message" => "Despesa registrada com sucesso",
            "expense" => $expense->load(["category", "user:id,name"]),
        ], 201);
    }

    public function updateExpense(Request $request, string $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);
        $expense->update($request->validate(array_map(fn ($rule) => "sometimes|{$rule}", $this->expenseRules())));

        return response()->json([
            "message" => "Despesa atualizada com sucesso",
            "expense" => $expense->load(["category", "user:id,name"]),
        ]);
    }

    public function destroyExpense(string $id): JsonResponse
    {
        Expense::findOrFail($id)->delete();

        return response()->json(["message" => "Despesa removida com sucesso"]);
    }

    public function dashboard(): JsonResponse
    {
        Fee::markOverdue();

        $open = Fee::whereIn("status", ["pending", "partial", "overdue"]);
        $revenue = (float) Payment::where("status", "completed")->sum("amount");
        $expenses = (float) Expense::where("status", "paid")->sum("amount");
        $paidOnOpen = (float) Payment::where("status", "completed")->whereIn("fee_id", (clone $open)->select("id"))->sum("amount");

        return response()->json([
            "total_revenue" => round($revenue, 2),
            "total_expenses" => round($expenses, 2),
            "balance" => round($revenue - $expenses, 2),
            "pending_fees" => round((float) $open->sum("amount") - $paidOnOpen, 2),
            "overdue_count" => Fee::where("status", "overdue")->count(),
        ]);
    }

    private function feeRules(): array
    {
        return [
            "student_id" => "required|uuid|tenant_exists:students",
            "academic_year_id" => "required|uuid|tenant_exists:academic_years",
            "name" => "required|string|max:255",
            "description" => "nullable|string",
            "amount" => "required|numeric|min:0.01|max:99999999",
            "due_date" => "required|date",
            "type" => "required|in:tuition,registration,material,uniform,transport,other",
        ];
    }

    private function expenseRules(): array
    {
        return [
            "category_id" => "required|uuid|tenant_exists:expense_categories",
            "name" => "required|string|max:255",
            "description" => "nullable|string",
            "amount" => "required|numeric|min:0.01|max:99999999",
            "expense_date" => "required|date",
            "payment_method" => "required|in:" . self::METHODS,
            "supplier" => "nullable|string|max:255",
            "document_number" => "nullable|string|max:100",
            "status" => "sometimes|in:pending,paid,cancelled",
        ];
    }

    private function searchWithStudent($query, string $term, string $column)
    {
        $term = "%" . mb_strtolower($term) . "%";

        return $query->where(fn ($q) => $q
            ->whereRaw("lower({$column}) like ?", [$term])
            ->orWhereHas("student.user", fn ($user) => $user->whereRaw("lower(name) like ?", [$term])));
    }
}

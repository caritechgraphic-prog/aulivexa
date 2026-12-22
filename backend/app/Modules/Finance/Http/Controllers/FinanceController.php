<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\Fee;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Discount;
use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class FinanceController extends Controller
{
    /**
     * Listar taxas/propinas
     */
    public function indexFees(Request $request): JsonResponse
    {
        $query = Fee::with(['student', 'academicYear']);

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $fees = $query->orderBy('due_date', 'asc')
            ->paginate($request->get('per_page', 15));

        return response()->json($fees);
    }

    /**
     * Criar taxa/propina
     */
    public function storeFee(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|uuid|exists:students,id',
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'type' => 'required|in:tuition,registration,material,uniform,transport,other',
            'status' => 'sometimes|in:pending,paid,partial,overdue,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $fee = Fee::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'student_id' => $request->student_id,
            'academic_year_id' => $request->academic_year_id,
            'name' => $request->name,
            'description' => $request->description,
            'amount' => $request->amount,
            'due_date' => $request->due_date,
            'type' => $request->type,
            'status' => $request->status ?? 'pending',
        ]);

        return response()->json([
            'message' => 'Taxa criada com sucesso',
            'fee' => $fee->load('student', 'academicYear'),
        ], 201);
    }

    /**
     * Listar pagamentos
     */
    public function indexPayments(Request $request): JsonResponse
    {
        $query = Payment::with(['fee', 'student', 'user']);

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('fee_id')) {
            $query->where('fee_id', $request->fee_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        if ($request->has('method')) {
            $query->where('method', $request->method);
        }

        $payments = $query->orderBy('payment_date', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($payments);
    }

    /**
     * Criar pagamento
     */
    public function storePayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fee_id' => 'required|uuid|exists:fees,id',
            'student_id' => 'required|uuid|exists:students,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'method' => 'required|in:cash,card,transfer,pix,check,other',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        return DB::transaction(function () use ($request) {
            $fee = Fee::find($request->fee_id);

            if (!$fee) {
                return response()->json([
                    'message' => 'Taxa não encontrada',
                ], 404);
            }

            $payment = Payment::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'tenant_id' => $request->header('X-Tenant-ID'),
                'fee_id' => $request->fee_id,
                'student_id' => $request->student_id,
                'user_id' => $request->user()->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'notes' => $request->notes,
            ]);

            // Atualizar status da taxa
            $totalPaid = $fee->payments()->sum('amount') + $request->amount;

            if ($totalPaid >= $fee->amount) {
                $fee->update(['status' => 'paid']);
            } elseif ($totalPaid > 0) {
                $fee->update(['status' => 'partial']);
            }

            return response()->json([
                'message' => 'Pagamento registrado com sucesso',
                'payment' => $payment->load('fee', 'student'),
            ], 201);
        });
    }

    /**
     * Listar despesas
     */
    public function indexExpenses(Request $request): JsonResponse
    {
        $query = Expense::with(['category', 'user']);

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $expenses = $query->orderBy('expense_date', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($expenses);
    }

    /**
     * Criar despesa
     */
    public function storeExpense(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|uuid|exists:expense_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payment_method' => 'required|in:cash,card,transfer,pix,check,other',
            'supplier' => 'nullable|string|max:255',
            'document_number' => 'nullable|string|max:100',
            'status' => 'sometimes|in:pending,paid,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $expense = Expense::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'category_id' => $request->category_id,
            'name' => $request->name,
            'description' => $request->description,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'payment_method' => $request->payment_method,
            'supplier' => $request->supplier,
            'document_number' => $request->document_number,
            'status' => $request->status ?? 'pending',
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Despesa registrada com sucesso',
            'expense' => $expense->load('category', 'user'),
        ], 201);
    }

    /**
     * Dashboard financeiro
     */
    public function dashboard(Request $request): JsonResponse
    {
        $tenantId = $request->header('X-Tenant-ID');

        $totalRevenue = Payment::where('tenant_id', $tenantId)->sum('amount');
        $totalExpenses = Expense::where('tenant_id', $tenantId)
            ->where('status', 'paid')
            ->sum('amount');
        $pendingFees = Fee::where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->sum('amount');
        $overdueFees = Fee::where('tenant_id', $tenantId)
            ->where('status', 'overdue')
            ->count();

        return response()->json([
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'balance' => $totalRevenue - $totalExpenses,
            'pending_fees' => $pendingFees,
            'overdue_count' => $overdueFees,
        ]);
    }

    /**
     * Listar categorias de despesas
     */
    public function indexExpenseCategories(Request $request): JsonResponse
    {
        $categories = \App\Modules\Finance\Models\ExpenseCategory::where('tenant_id', $request->header('X-Tenant-ID'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }

    /**
     * Listar descontos
     */
    public function indexDiscounts(Request $request): JsonResponse
    {
        $discounts = \App\Modules\Finance\Models\Discount::where('tenant_id', $request->header('X-Tenant-ID'))
            ->where('is_active', true)
            ->with('fee')
            ->orderBy('name')
            ->get();

        return response()->json($discounts);
    }
}

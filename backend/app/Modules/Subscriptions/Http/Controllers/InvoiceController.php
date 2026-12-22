<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|string',
            'subscription_id' => 'sometimes|uuid|exists:subscriptions,id',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parametros invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Invoice::query()
            ->with(['subscription.plan', 'subscription.tenant'])
            ->orderBy('created_at', 'desc');

        if ($request->user()->hasRole('super-admin')) {
        } else {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->subscription_id) {
            $query->where('subscription_id', $request->subscription_id);
        }

        $perPage = $request->per_page ?? 20;
        $invoices = $query->paginate($perPage);

        return response()->json($invoices);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $query = Invoice::query()->with(['subscription.plan', 'subscription.tenant']);

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $invoice = $query->findOrFail($id);

        return response()->json($invoice);
    }

    public function markAsPaid(Request $request, string $id): JsonResponse
    {
        $query = Invoice::query();

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $invoice = $query->findOrFail($id);

        if ($invoice->isPaid()) {
            return response()->json([
                'message' => 'Fatura ja esta paga',
            ], 422);
        }

        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return response()->json($invoice->load(['subscription.plan', 'subscription.tenant']));
    }

    public function myInvoices(Request $request): JsonResponse
    {
        $query = Invoice::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->with(['subscription.plan'])
            ->orderBy('created_at', 'desc');

        $perPage = $request->per_page ?? 20;
        $invoices = $query->paginate($perPage);

        return response()->json($invoices);
    }
}

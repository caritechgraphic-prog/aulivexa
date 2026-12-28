<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Subscriptions\Models\Invoice;
use App\Modules\Subscriptions\Services\BillingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Faturas das assinaturas (plataforma -> instituição).
 */
class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:100"]);

        return response()->json($this->query()
            ->when($request->query("status"), fn ($q, $status) => $q->where("status", $status))
            ->when($request->query("subscription_id"), fn ($q, $id) => $q->where("subscription_id", $id))
            ->latest()
            ->paginate((int) $request->query("per_page", 20)));
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->query()->findOrFail($id));
    }

    public function markAsPaid(string $id, BillingService $billing): JsonResponse
    {
        $invoice = $this->query()->findOrFail($id);

        if ($invoice->isPaid()) {
            return response()->json(["message" => "Fatura já está paga"], 422);
        }

        $billing->markAsPaid($invoice);

        return response()->json($invoice->refresh()->load(["subscription.plan", "subscription.tenant"]));
    }

    private function query(): Builder
    {
        return Invoice::with(["subscription.plan", "subscription.tenant"])
            ->when(TenantContext::id(), fn ($q, $id) => $q->where("tenant_id", $id));
    }
}

<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Core\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|string',
            'plan_id' => 'sometimes|uuid|exists:plans,id',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parametros invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Subscription::query()
            ->with(['tenant', 'plan'])
            ->orderBy('created_at', 'desc');

        if ($request->user()->hasRole('super-admin')) {
        } else {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->plan_id) {
            $query->where('plan_id', $request->plan_id);
        }

        $perPage = $request->per_page ?? 20;
        $subscriptions = $query->paginate($perPage);

        return response()->json($subscriptions);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $query = Subscription::query()->with(['tenant', 'plan', 'invoices']);

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $subscription = $query->findOrFail($id);

        return response()->json($subscription);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tenant_id' => 'required|uuid|exists:tenants,id',
            'plan_id' => 'required|uuid|exists:plans,id',
            'billing_cycle' => 'required|in:monthly,yearly',
            'trial_days' => 'sometimes|integer|min:0|max:365',
            'quantity' => 'sometimes|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $existingSubscription = Subscription::where('tenant_id', $request->tenant_id)
            ->whereIn('status', ['active', 'trialing'])
            ->first();

        if ($existingSubscription) {
            return response()->json([
                'message' => 'Esta instituicao ja possui uma assinatura ativa',
            ], 422);
        }

        $plan = Plan::findOrFail($request->plan_id);
        $tenant = Tenant::findOrFail($request->tenant_id);

        DB::beginTransaction();
        try {
            $startsAt = now();
            $trialEndsAt = $request->trial_days ? now()->addDays($request->trial_days) : null;
            $status = $trialEndsAt ? 'trialing' : 'active';

            $endsAt = $request->billing_cycle === 'yearly'
                ? $startsAt->copy()->addYear()
                : $startsAt->copy()->addMonth();

            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => $status,
                'billing_cycle' => $request->billing_cycle,
                'current_period_start' => $startsAt,
                'current_period_end' => $endsAt,
                'trial_ends_at' => $trialEndsAt,
                'quantity' => $request->quantity ?? 1,
            ]);

            $tenant->update(['is_active' => true]);

            DB::commit();

            return response()->json($subscription->load(['tenant', 'plan']), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erro ao criar assinatura',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $query = Subscription::query();

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $subscription = $query->findOrFail($id);

        if ($subscription->isCancelled()) {
            return response()->json([
                'message' => 'Assinatura ja cancelada',
            ], 422);
        }

        $cancelAtPeriodEnd = $request->boolean('at_period_end', true);

        $subscription->update([
            'cancel_at_period_end' => $cancelAtPeriodEnd,
            'cancelled_at' => $cancelAtPeriodEnd ? null : now(),
            'status' => $cancelAtPeriodEnd ? $subscription->status : 'cancelled',
        ]);

        if (!$cancelAtPeriodEnd) {
            $subscription->tenant->update(['is_active' => false]);
        }

        return response()->json($subscription->load(['tenant', 'plan']));
    }

    public function reactivate(Request $request, string $id): JsonResponse
    {
        $query = Subscription::query();

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $subscription = $query->findOrFail($id);

        if (!$subscription->isCancelled()) {
            return response()->json([
                'message' => 'Assinatura nao esta cancelada',
            ], 422);
        }

        $subscription->update([
            'status' => 'active',
            'cancel_at_period_end' => false,
            'cancelled_at' => null,
        ]);

        $subscription->tenant->update(['is_active' => true]);

        return response()->json($subscription->load(['tenant', 'plan']));
    }

    public function changePlan(Request $request, string $id): JsonResponse
    {
        $query = Subscription::query();

        if (!$request->user()->hasRole('super-admin')) {
            $query->where('tenant_id', $request->user()->tenant_id);
        }

        $subscription = $query->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|uuid|exists:plans,id',
            'billing_cycle' => 'sometimes|in:monthly,yearly',
            'prorate' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $newPlan = Plan::findOrFail($request->plan_id);
        $billingCycle = $request->billing_cycle ?? $subscription->billing_cycle;

        $subscription->update([
            'plan_id' => $newPlan->id,
            'billing_cycle' => $billingCycle,
        ]);

        return response()->json($subscription->load(['tenant', 'plan']));
    }

    public function mySubscription(Request $request): JsonResponse
    {
        $subscription = Subscription::where('tenant_id', $request->user()->tenant_id)
            ->with(['plan', 'invoices' => function ($q) {
                $q->orderBy('created_at', 'desc')->limit(10);
            }])
            ->whereIn('status', ['active', 'trialing', 'past_due', 'cancelled'])
            ->first();

        if (!$subscription) {
            return response()->json([
                'message' => 'Nenhuma assinatura encontrada para esta instituicao',
            ], 404);
        }

        return response()->json($subscription);
    }
}

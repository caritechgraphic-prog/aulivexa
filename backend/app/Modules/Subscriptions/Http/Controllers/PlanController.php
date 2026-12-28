<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class PlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Plan::query()->orderBy("sort_order");

        // Rota pública: só o super administrador vê planos inativos.
        if (!$request->user("sanctum")?->isSuperAdmin()) {
            $query->where("is_active", true);
        } elseif ($request->has("is_active")) {
            $query->where("is_active", $request->boolean("is_active"));
        }

        $plans = $query->get();

        return response()->json($plans);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        return response()->json($plan);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:plans,slug',
            'description' => 'nullable|string',
            'price_monthly' => 'required|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'max_students' => 'nullable|integer|min:1',
            'max_teachers' => 'nullable|integer|min:1',
            'max_branches' => 'nullable|integer|min:1',
            'max_storage_gb' => 'nullable|integer|min:1',
            'features' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
            'is_popular' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer',
            'stripe_price_id_monthly' => 'nullable|string',
            'stripe_price_id_yearly' => 'nullable|string',
            'paddle_price_id_monthly' => 'nullable|string',
            'paddle_price_id_yearly' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $plan = Plan::create($validator->validated())->refresh();

        return response()->json($plan, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:100|unique:plans,slug,' . $id,
            'description' => 'nullable|string',
            'price_monthly' => 'sometimes|numeric|min:0',
            'price_yearly' => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'max_students' => 'nullable|integer|min:1',
            'max_teachers' => 'nullable|integer|min:1',
            'max_branches' => 'nullable|integer|min:1',
            'max_storage_gb' => 'nullable|integer|min:1',
            'features' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
            'is_popular' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer',
            'stripe_price_id_monthly' => 'nullable|string',
            'stripe_price_id_yearly' => 'nullable|string',
            'paddle_price_id_monthly' => 'nullable|string',
            'paddle_price_id_yearly' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $plan->update($validator->validated());

        return response()->json($plan);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        if ($plan->subscriptions()->exists()) {
            return response()->json([
                'message' => 'Não é possível excluir um plano que possui assinaturas ativas',
            ], 422);
        }

        $plan->delete();

        return response()->json(['message' => 'Plano removido com sucesso']);
    }
}

<?php

namespace App\Modules\Institutions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Institutions\Models\TenantSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->visible($request)
            ->when($request->query("group"), fn ($q, $group) => $q->where("group", $group))
            ->orderBy("key")
            ->get());
    }

    public function show(Request $request, string $key): JsonResponse
    {
        return response()->json($this->visible($request)->where("key", $key)->firstOrFail());
    }

    public function update(Request $request, string $key): JsonResponse
    {
        $data = $request->validate([
            "value" => "present",
            "group" => "sometimes|in:general,academic,financial,communication",
            "type" => "sometimes|in:string,integer,boolean,json,array",
            "description" => "nullable|string|max:255",
            "is_public" => "sometimes|boolean",
        ]);

        return response()->json(TenantSetting::updateOrCreate(["key" => $key], $data)->refresh());
    }

    private function visible(Request $request): Builder
    {
        return TenantSetting::query()->when(
            !$request->user()->hasAnyRole(["super-admin", "admin"]),
            fn ($q) => $q->where("is_public", true)
        );
    }
}

<?php

namespace App\Modules\Subscriptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('super-admin');
    }

    public function rules(): array
    {
        return [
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
        ];
    }
}

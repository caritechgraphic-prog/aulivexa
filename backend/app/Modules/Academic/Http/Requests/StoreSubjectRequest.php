<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'education_level_id' => 'required|uuid|exists:education_levels,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:subjects,code,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'credits' => 'nullable|integer|min:0',
            'workload' => 'nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
        ];
    }
}

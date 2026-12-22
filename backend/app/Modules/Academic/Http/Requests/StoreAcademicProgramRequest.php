<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicProgramRequest extends FormRequest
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
            'slug' => 'required|string|max:100|unique:academic_programs,slug,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'total_credits' => 'nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
        ];
    }
}

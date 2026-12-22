<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEducationLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:education_levels,slug,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'order' => 'required|integer',
            'duration_years' => 'required|integer|min:1',
        ];
    }
}

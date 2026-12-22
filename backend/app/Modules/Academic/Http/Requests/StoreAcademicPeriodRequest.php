<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:academic_periods,slug,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:trimester,semester,bimester,quarter,custom',
            'is_grading_period' => 'nullable|boolean',
            'status' => 'sometimes|in:active,inactive,completed',
        ];
    }
}

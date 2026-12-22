<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'program_version_id' => 'required|uuid|exists:program_versions,id',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:class_groups,slug,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'capacity' => 'nullable|integer|min:1',
            'classroom_id' => 'nullable|uuid|exists:classrooms,id',
            'main_teacher_id' => 'nullable|uuid|exists:teachers,id',
            'shift' => 'required|in:morning,afternoon,evening,full_time',
            'status' => 'sometimes|in:active,inactive',
        ];
    }
}

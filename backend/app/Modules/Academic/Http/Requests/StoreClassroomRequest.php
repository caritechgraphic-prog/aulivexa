<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => 'required|uuid|exists:branches,id',
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:classrooms,code,NULL,id,tenant_id,' . $this->header('X-Tenant-ID'),
            'capacity' => 'nullable|integer|min:1',
            'type' => 'nullable|in:classroom,lab,auditorium,gym,library,other',
            'resources' => 'nullable|array',
            'status' => 'sometimes|in:active,inactive,maintenance',
        ];
    }
}

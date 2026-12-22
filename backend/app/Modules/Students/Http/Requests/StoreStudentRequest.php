<?php

namespace App\Modules\Students\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'class_group_id' => 'nullable|uuid|exists:class_groups,id',
            'academic_year_id' => 'nullable|uuid|exists:academic_years,id',
            'status' => 'sometimes|in:active,inactive,transferred,graduated,dropped,suspended',
            'guardians' => 'nullable|array',
            'guardians.*.name' => 'required_with:guardians|string|max:255',
            'guardians.*.email' => 'required_with:guardians|email',
            'guardians.*.phone' => 'nullable|string|max:20',
            'guardians.*.relationship' => 'required_with:guardians|string|max:50',
            'guardians.*.is_main' => 'nullable|boolean',
        ];
    }
}

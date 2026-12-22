<?php

namespace App\Modules\Students\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studentId = $this->route('student');

        return [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $studentId,
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'class_group_id' => 'nullable|uuid|exists:class_groups,id',
            'academic_year_id' => 'nullable|uuid|exists:academic_years,id',
            'status' => 'sometimes|in:active,inactive,transferred,graduated,dropped,suspended',
        ];
    }
}

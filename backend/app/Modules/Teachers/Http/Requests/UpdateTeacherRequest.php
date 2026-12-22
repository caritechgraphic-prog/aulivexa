<?php

namespace App\Modules\Teachers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $teacherId = $this->route('teacher');

        return [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $teacherId,
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'employee_number' => 'sometimes|string|max:50|unique:teachers,employee_number,' . $teacherId,
            'hire_date' => 'nullable|date',
            'qualification' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:100',
            'status' => 'sometimes|in:active,inactive,on_leave,terminated',
        ];
    }
}

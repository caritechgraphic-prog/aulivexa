<?php

namespace App\Modules\Teachers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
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
            'employee_number' => 'required|string|max:50|unique:teachers,employee_number',
            'hire_date' => 'required|date',
            'qualification' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:100',
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ];
    }
}

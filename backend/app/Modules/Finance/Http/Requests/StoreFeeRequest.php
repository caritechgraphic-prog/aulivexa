<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|uuid|exists:users,id',
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'type' => 'required|in:tuition,registration,material,uniform,transport,other',
            'status' => 'sometimes|in:pending,paid,partial,overdue,cancelled',
        ];
    }
}

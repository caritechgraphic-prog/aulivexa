<?php

namespace App\Modules\Students\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'class_group_id' => 'required|uuid|exists:class_groups,id',
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
        ];
    }
}

<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceDisciplineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('attendanceDiscipline'));
    }

    public function rules(): array
    {
        return [
            'type' => 'sometimes|in:warning,detention,suspension,expulsion,other',
            'severity' => 'sometimes|in:low,medium,high,critical',
            'description' => 'sometimes|string',
            'location' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'action_taken' => 'nullable|string',
            'action_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ];
    }
}

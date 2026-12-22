<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceDisciplineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Modules\Attendance\Models\AttendanceDiscipline::class);
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|uuid|exists:users,id',
            'date' => 'required|date',
            'type' => 'required|in:warning,detention,suspension,expulsion,other',
            'severity' => 'required|in:low,medium,high,critical',
            'description' => 'required|string',
            'location' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'action_taken' => 'nullable|string',
            'action_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ];
    }
}

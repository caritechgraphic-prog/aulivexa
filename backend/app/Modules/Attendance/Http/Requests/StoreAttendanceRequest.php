<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Modules\Attendance\Models\Attendance::class);
    }

    public function rules(): array
    {
        return [
            'academic_enrollment_id' => 'required|uuid|exists:academic_enrollments,id',
            'course_offering_id' => 'required|uuid|exists:course_offerings,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late,justified_absent,excused',
            'justification' => 'nullable|string',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ];
    }
}

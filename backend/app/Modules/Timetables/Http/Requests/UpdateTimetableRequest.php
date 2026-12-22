<?php

namespace App\Modules\Timetables\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTimetableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('timetable'));
    }

    public function rules(): array
    {
        return [
            'class_group_id' => 'sometimes|uuid|exists:class_groups,id',
            'course_offering_id' => 'sometimes|uuid|exists:course_offerings,id',
            'teacher_id' => 'sometimes|uuid|exists:users,id',
            'classroom_id' => 'sometimes|uuid|exists:classrooms,id',
            'day_of_week' => 'sometimes|integer|min:1|max:7',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'effective_from' => 'sometimes|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'is_recurring' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ];
    }
}

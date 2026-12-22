<?php

namespace App\Modules\Timetables\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTimetableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Modules\Timetables\Models\Timetable::class);
    }

    public function rules(): array
    {
        return [
            'class_group_id' => 'required|uuid|exists:class_groups,id',
            'course_offering_id' => 'required|uuid|exists:course_offerings,id',
            'teacher_id' => 'required|uuid|exists:users,id',
            'classroom_id' => 'required|uuid|exists:classrooms,id',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'is_recurring' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ];
    }
}

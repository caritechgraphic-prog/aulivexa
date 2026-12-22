<?php

namespace App\Modules\Timetables\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'class_group_id',
        'course_offering_id',
        'teacher_id',
        'classroom_id',
        'day_of_week', // 1=Segunda, 2=Terca, 3=Quarta, 4=Quinta, 5=Sexta, 6=Sabado, 7=Domingo
        'start_time',
        'end_time',
        'effective_from',
        'effective_until',
        'is_recurring',
        'notes',
        'settings',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_recurring' => 'boolean',
        'settings' => 'array',
    ];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\ClassGroup::class);
    }

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\CourseOffering::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'teacher_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\Classroom::class);
    }
}

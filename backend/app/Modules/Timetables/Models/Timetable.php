<?php

namespace App\Modules\Timetables\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use App\Modules\Core\Casts\TimeOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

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
        'start_time' => TimeOnly::class,
        'end_time' => TimeOnly::class,
        'effective_from' => DateOnly::class,
        'effective_until' => DateOnly::class,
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

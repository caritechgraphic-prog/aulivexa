<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "course_offering_id",
        "teacher_id",
        "role", // main, assistant, substitute
        "start_date",
        "end_date",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "start_date" => "date",
        "end_date" => "date",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function courseOffering()
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }
}


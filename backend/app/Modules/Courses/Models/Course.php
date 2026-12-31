<?php

namespace App\Modules\Courses\Models;

use App\Models\User;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = "online_courses";

    protected $fillable = [
        "tenant_id",
        "instructor_id",
        "subject_id",
        "title",
        "description",
        "is_published",
        "published_at",
    ];

    protected $casts = [
        "is_published" => "boolean",
        "published_at" => "datetime",
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, "instructor_id");
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class, "online_course_class_groups", "course_id", "class_group_id");
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy("position")->orderBy("created_at");
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }
}

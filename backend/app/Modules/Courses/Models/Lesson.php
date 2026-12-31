<?php

namespace App\Modules\Courses\Models;

use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = "online_lessons";

    protected $fillable = [
        "tenant_id",
        "course_id",
        "topic",
        "title",
        "type", // lesson, quiz
        "content",
        "video_url",
        "material_url",
        "duration_minutes",
        "position",
        "questions", // [{text, options: [], correct: índice}]
        "pass_score",
        "max_attempts",
    ];

    protected $casts = [
        "questions" => "array",
        "duration_minutes" => "integer",
        "position" => "integer",
        "pass_score" => "integer",
        "max_attempts" => "integer",
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function isQuiz(): bool
    {
        return $this->type === "quiz";
    }
}

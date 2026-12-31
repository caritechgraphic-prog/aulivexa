<?php

namespace App\Modules\Courses\Models;

use App\Models\User;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    use HasUuids, BelongsToTenant;

    protected $table = "online_quiz_attempts";

    protected $fillable = ["tenant_id", "course_id", "lesson_id", "user_id", "answers", "score", "passed"];

    protected $casts = [
        "answers" => "array",
        "score" => "integer",
        "passed" => "boolean",
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

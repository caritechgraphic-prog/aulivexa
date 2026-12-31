<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Cursos online: aulas, questionários e progresso dos alunos. */
    public function up(): void
    {
        Schema::create("online_courses", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->foreignUuid("tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->foreignUuid("instructor_id")->nullable()->constrained("users")->nullOnDelete();
            $table->foreignUuid("subject_id")->nullable()->constrained("subjects")->nullOnDelete();
            $table->string("title");
            $table->text("description")->nullable();
            $table->boolean("is_published")->default(false);
            $table->timestamp("published_at")->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(["tenant_id", "is_published"]);
        });

        // Sem turmas associadas, o curso é para toda a escola.
        Schema::create("online_course_class_groups", function (Blueprint $table) {
            $table->foreignUuid("course_id")->constrained("online_courses")->cascadeOnDelete();
            $table->foreignUuid("class_group_id")->constrained("class_groups")->cascadeOnDelete();
            $table->primary(["course_id", "class_group_id"]);
        });

        Schema::create("online_lessons", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->foreignUuid("tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->foreignUuid("course_id")->constrained("online_courses")->cascadeOnDelete();
            $table->string("topic")->nullable();
            $table->string("title");
            $table->string("type")->default("lesson"); // lesson, quiz
            $table->longText("content")->nullable();
            $table->string("video_url", 500)->nullable();
            $table->string("material_url", 500)->nullable();
            $table->unsignedInteger("duration_minutes")->nullable();
            $table->unsignedInteger("position")->default(0);
            $table->json("questions")->nullable();
            $table->unsignedTinyInteger("pass_score")->nullable(); // percentagem
            $table->unsignedSmallInteger("max_attempts")->nullable(); // null = sem limite
            $table->timestamps();
            $table->softDeletes();
            $table->index(["course_id", "position"]);
        });

        Schema::create("online_lesson_completions", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->foreignUuid("tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->foreignUuid("course_id")->constrained("online_courses")->cascadeOnDelete();
            $table->foreignUuid("lesson_id")->constrained("online_lessons")->cascadeOnDelete();
            $table->foreignUuid("user_id")->constrained("users")->cascadeOnDelete();
            $table->timestamps();
            $table->unique(["lesson_id", "user_id"]);
            $table->index(["course_id", "user_id"]);
        });

        Schema::create("online_quiz_attempts", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->foreignUuid("tenant_id")->constrained("tenants")->cascadeOnDelete();
            $table->foreignUuid("course_id")->constrained("online_courses")->cascadeOnDelete();
            $table->foreignUuid("lesson_id")->constrained("online_lessons")->cascadeOnDelete();
            $table->foreignUuid("user_id")->constrained("users")->cascadeOnDelete();
            $table->json("answers");
            $table->unsignedTinyInteger("score"); // percentagem
            $table->boolean("passed");
            $table->timestamps();
            $table->index(["lesson_id", "user_id"]);
            $table->index(["course_id", "user_id"]);
        });
    }

    public function down(): void
    {
        foreach (["online_quiz_attempts", "online_lesson_completions", "online_lessons", "online_course_class_groups", "online_courses"] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

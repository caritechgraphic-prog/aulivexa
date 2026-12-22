<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->uuid('class_group_id');
            $table->foreign('class_group_id')->references('id')->on('class_groups')->onDelete('cascade');
            $table->uuid('course_offering_id');
            $table->foreign('course_offering_id')->references('id')->on('course_offerings')->onDelete('cascade');
            $table->uuid('teacher_id');
            $table->foreign('teacher_id')->references('id')->on('users')->onDelete('cascade');
            $table->uuid('classroom_id');
            $table->foreign('classroom_id')->references('id')->on('classrooms')->onDelete('cascade');
            $table->unsignedTinyInteger('day_of_week'); // 1=Segunda ... 7=Domingo
            $table->time('start_time');
            $table->time('end_time');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_recurring')->default(true);
            $table->text('notes')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'class_group_id']);
            $table->index(['tenant_id', 'teacher_id', 'day_of_week']);
            $table->index(['tenant_id', 'classroom_id', 'day_of_week']);
            $table->index(['tenant_id', 'effective_from', 'effective_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};

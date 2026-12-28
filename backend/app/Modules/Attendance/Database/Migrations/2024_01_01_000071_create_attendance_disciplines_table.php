<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_disciplines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->uuid('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->uuid('reported_by');
            $table->foreign('reported_by')->references('id')->on('users')->onDelete('cascade');
            $table->date('date');
            $table->string('type'); // warning, detention, suspension, expulsion, other
            $table->string('severity'); // low, medium, high, critical
            $table->text('description');
            $table->string('location')->nullable();
            $table->json('witnesses')->nullable();
            $table->text('action_taken')->nullable();
            $table->date('action_date')->nullable();
            $table->uuid('resolved_by')->nullable();
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'student_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_disciplines');
    }
};

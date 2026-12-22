<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("teaching_assignments", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("course_offering_id");
            $table->foreign("course_offering_id")->references("id")->on("course_offerings")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("users")->onDelete("cascade");
            $table->string("role"); // main, assistant, substitute
            $table->date("start_date");
            $table->date("end_date")->nullable();
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("teaching_assignments");
    }
};


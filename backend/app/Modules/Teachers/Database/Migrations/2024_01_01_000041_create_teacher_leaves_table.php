<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("teacher_leaves", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("teachers")->onDelete("cascade");
            $table->string("type"); // sick, vacation, maternity, paternity, study, unpaid, other
            $table->date("start_date");
            $table->date("end_date");
            $table->integer("days_count");
            $table->text("reason")->nullable();
            $table->string("document_path")->nullable();
            $table->string("status")->default("pending"); // pending, approved, rejected, cancelled
            $table->uuid("approved_by")->nullable();
            $table->foreign("approved_by")->references("id")->on("users")->onDelete("set null");
            $table->timestamp("approved_at")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("teacher_leaves");
    }
};


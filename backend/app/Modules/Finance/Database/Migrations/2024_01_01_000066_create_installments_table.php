<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("installments", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("fee_id");
            $table->foreign("fee_id")->references("id")->on("fees")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->integer("installment_number");
            $table->integer("total_installments");
            $table->decimal("amount", 10, 2);
            $table->date("due_date");
            $table->date("paid_date")->nullable();
            $table->string("status")->default("pending"); // pending, paid, overdue, cancelled
            $table->decimal("late_fee_applied", 10, 2)->default(0);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "fee_id", "student_id", "academic_year_id", "installment_number"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("installments");
    }
};


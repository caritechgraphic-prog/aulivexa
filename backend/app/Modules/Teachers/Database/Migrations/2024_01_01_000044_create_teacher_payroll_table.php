<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("teacher_payroll", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("teachers")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->integer("month");
            $table->integer("year");
            $table->decimal("base_salary", 10, 2);
            $table->decimal("hours_worked", 5, 2)->default(0);
            $table->decimal("hourly_overtime", 10, 2)->nullable();
            $table->decimal("overtime_pay", 10, 2)->default(0);
            $table->decimal("bonuses", 10, 2)->default(0);
            $table->decimal("deductions", 10, 2)->default(0);
            $table->decimal("net_pay", 10, 2);
            $table->string("status")->default("draft"); // draft, processed, paid
            $table->timestamp("paid_at")->nullable();
            $table->string("payment_method")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "teacher_id", "academic_year_id", "month", "year"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("teacher_payroll");
    }
};


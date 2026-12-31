<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("fees", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->string("name");
            $table->string("slug")->nullable();
            $table->string("code")->nullable();
            $table->text("description")->nullable();
            $table->string("type"); // tuition, enrollment, monthly, annual, exam, certificate, library, lab, transport, uniform, other
            $table->decimal("amount", 10, 2);
            $table->string("currency", 3)->default("MZN");
            $table->string("billing_frequency")->default("one_time"); // one_time, monthly, quarterly, semester, annual
            $table->integer("due_day")->nullable(); // dia do mês para vencimento
            $table->integer("grace_period_days")->default(0);
            $table->decimal("late_fee_percentage", 5, 2)->default(0);
            $table->decimal("late_fee_fixed", 10, 2)->default(0);
            $table->boolean("is_recurring")->default(false);
            $table->boolean("is_active")->default(true);
            $table->boolean("applies_to_all")->default(false);
            $table->json("education_levels")->nullable();
            $table->json("academic_programs")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
            $table->unique(["tenant_id", "code"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("fees");
    }
};


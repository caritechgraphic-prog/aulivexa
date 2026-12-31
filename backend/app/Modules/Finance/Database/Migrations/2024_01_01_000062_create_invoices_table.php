<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("invoices", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("academic_enrollment_id")->nullable();
            $table->foreign("academic_enrollment_id")->references("id")->on("academic_enrollments")->onDelete("set null");
            $table->string("invoice_number");
            $table->string("type"); // fee, installment, penalty, adjustment, refund
            $table->string("status")->default("draft"); // draft, pending, partial, paid, overdue, cancelled, refunded
            $table->date("issue_date");
            $table->date("due_date");
            $table->date("paid_date")->nullable();
            $table->decimal("subtotal", 10, 2);
            $table->decimal("discount_amount", 10, 2)->default(0);
            $table->decimal("tax_amount", 10, 2)->default(0);
            $table->decimal("late_fee_amount", 10, 2)->default(0);
            $table->decimal("total_amount", 10, 2);
            $table->decimal("paid_amount", 10, 2)->default(0);
            $table->decimal("balance_amount", 10, 2);
            $table->string("currency", 3)->default("MZN");
            $table->string("payment_method")->nullable(); // cash, card, transfer, pix, boleto, other
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "invoice_number"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("invoices");
    }
};


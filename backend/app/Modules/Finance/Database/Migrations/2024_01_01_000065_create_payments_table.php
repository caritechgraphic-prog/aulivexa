<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("payments", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("invoice_id")->nullable();
            $table->foreign("invoice_id")->references("id")->on("invoices")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->decimal("amount", 10, 2);
            $table->string("currency", 3)->default("MZN");
            $table->string("method"); // cash, card, transfer, pix, boleto, check, other
            $table->string("transaction_id")->nullable();
            $table->string("reference_number")->nullable();
            $table->date("payment_date");
            $table->string("status")->default("completed"); // pending, completed, failed, refunded, cancelled
            $table->string("gateway")->nullable(); // stripe, paypal, mercadopago, manual, other
            $table->json("gateway_response")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("payments");
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("expenses", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("branch_id")->nullable();
            $table->foreign("branch_id")->references("id")->on("branches")->onDelete("set null");
            $table->uuid("expense_category_id");
            $table->foreign("expense_category_id")->references("id")->on("expense_categories")->onDelete("cascade");
            $table->string("name");
            $table->text("description")->nullable();
            $table->decimal("amount", 10, 2);
            $table->string("currency", 3)->default("BRL");
            $table->date("expense_date");
            $table->date("due_date")->nullable();
            $table->date("paid_date")->nullable();
            $table->string("status")->default("draft"); // draft, pending, paid, cancelled
            $table->string("payment_method")->nullable(); // cash, card, transfer, pix, boleto, check, other
            $table->string("supplier")->nullable();
            $table->string("document_number")->nullable();
            $table->string("document_path")->nullable();
            $table->boolean("is_recurring")->default(false);
            $table->string("recurrence_pattern")->nullable(); // monthly, quarterly, annual
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("expenses");
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A plataforma trabalha em meticais: BRL era só o valor por omissão.
     * Muda a moeda dos registos, sem converter os valores.
     */
    public function up(): void
    {
        foreach (["plans", "subscription_invoices", "fees", "invoices", "payments", "expenses"] as $table) {
            DB::table($table)->where("currency", "BRL")->update(["currency" => "MZN"]);
        }
    }

    public function down(): void
    {
        // Não se sabe que registos estavam em BRL.
    }
};

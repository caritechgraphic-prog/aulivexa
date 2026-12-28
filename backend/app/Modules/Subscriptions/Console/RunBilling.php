<?php

namespace App\Modules\Subscriptions\Console;

use App\Modules\Subscriptions\Services\BillingService;
use Illuminate\Console\Command;

class RunBilling extends Command
{
    protected $signature = "aulivexa:billing";

    protected $description = "Renova assinaturas, emite faturas e assinala atrasos";

    public function handle(BillingService $billing): int
    {
        $this->info("Assinaturas processadas: " . $billing->run());

        return self::SUCCESS;
    }
}

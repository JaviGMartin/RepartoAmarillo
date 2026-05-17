<?php

namespace App\Console\Commands;

use App\Services\OrderBatchingService;
use Illuminate\Console\Command;

class CheckBatchTimeoutsCommand extends Command
{
    protected $signature = 'batches:check-timeout';

    protected $description = 'Pasa a «listo» los lotes pendientes cuya hora de cierre (expires_at) ya ha pasado';

    public function handle(OrderBatchingService $batching): int
    {
        $n = $batching->closeTimedOutPendingBatches();
        if ($n > 0) {
            $this->info("Lotes cerrados por tiempo: {$n}");
        }

        return self::SUCCESS;
    }
}

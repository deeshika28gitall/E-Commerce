<?php

namespace App\Console\Commands;

use App\Services\StockReservationService;
use Illuminate\Console\Command;

class ReleaseExpiredStockReservations extends Command
{
    protected $signature = 'inventory:release-expired-reservations';

    protected $description = 'Release expired active stock reservations.';

    public function handle(StockReservationService $reservations): int
    {
        $count = $reservations->releaseExpired();
        $this->info("Released {$count} expired stock reservation(s).");

        return self::SUCCESS;
    }
}

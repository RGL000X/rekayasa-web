<?php

namespace App\Console\Commands;

use App\Services\ResidentService;
use Illuminate\Console\Command;

class ReleaseExpiredReactivation extends Command
{
    protected $signature = 'kost:release-expired-reactivation';

    protected $description = 'Lepas kamar penghuni nonaktif melewati batas reaktivasi maksimal 2 hari';

    public function handle(ResidentService $residents): int
    {
        $count = $residents->releaseExpiredReactivation();
        $this->info("Release expired reactivation: {$count}");

        return self::SUCCESS;
    }
}

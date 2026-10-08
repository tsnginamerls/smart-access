<?php

namespace App\Console\Commands;

use App\Services\RiderAssignmentService;
use Illuminate\Console\Command;

class AssignWaitingDeliveries extends Command
{
    protected $signature   = 'deliveries:assign-riders';
    protected $description = 'Give a rider to every ready delivery order still waiting for one (system-picked, never manual)';

    public function handle(RiderAssignmentService $riders): void
    {
        $count = $riders->assignWaitingOrders();

        if ($count > 0) {
            $this->info("Assigned a rider to {$count} waiting delivery order(s).");
        }
    }
}

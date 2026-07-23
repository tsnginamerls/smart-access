<?php

namespace App\Console\Commands;

use App\Models\ImpactStat;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Seller;
use Illuminate\Console\Command;

class ImpactAggregateCommand extends Command
{
    protected $signature   = 'impact:aggregate {--month= : Month number (1-12)} {--year= : Year}';
    protected $description = 'Aggregate completed order data into impact_stats for the previous month';

    public function handle(): int
    {
        $month = (int) ($this->option('month') ?? now()->subMonth()->month);
        $year  = (int) ($this->option('year')  ?? now()->subMonth()->year);

        $this->info("Aggregating impact stats for {$year}-{$month}…");

        $completedOrders = Order::where('status', 'completed')
            ->whereYear('completed_at', $year)
            ->whereMonth('completed_at', $month)
            ->get();

        $ordersCompleted  = $completedOrders->count();
        $totalEarnings    = $completedOrders->sum('total');
        $productsSold     = OrderItem::whereIn('order_id', $completedOrders->pluck('id'))->sum('qty');
        $familiesCount    = Seller::whereHas('orderItems.order', function ($q) use ($year, $month) {
            $q->where('status', 'completed')
              ->whereYear('completed_at', $year)
              ->whereMonth('completed_at', $month);
        })->count();

        ImpactStat::updateOrCreate(
            ['year' => $year, 'month' => $month],
            [
                'orders_completed' => $ordersCompleted,
                'total_earnings'   => $totalEarnings,
                'products_sold'    => $productsSold,
                'families_count'   => $familiesCount,
            ]
        );

        $this->info("Done. Orders: {$ordersCompleted}, Revenue: ₱{$totalEarnings}, Families: {$familiesCount}");

        return self::SUCCESS;
    }
}

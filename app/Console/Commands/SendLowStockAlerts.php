<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\SmsService;
use Illuminate\Console\Command;

class SendLowStockAlerts extends Command
{
    protected $signature   = 'stock:alert {--threshold=5 : Units remaining to trigger alert}';
    protected $description = 'SMS sellers whose products are running low on stock';

    public function handle(SmsService $sms): void
    {
        $threshold = (int) $this->option('threshold');

        $lowStockProducts = Product::with('seller.user')
            ->where('active', true)
            ->where('stock', '>', 0)
            ->where('stock', '<=', $threshold)
            ->get()
            ->groupBy(fn ($p) => $p->seller_id);

        foreach ($lowStockProducts as $sellerId => $products) {
            $seller = $products->first()->seller;
            $phone  = $seller?->user?->phone;

            if (! $phone) continue;

            $lines = $products->map(fn ($p) => "• {$p->name_en}: {$p->stock} left")->join("\n");
            $msg   = "⚠️ SmartMarket Low Stock Alert:\n{$lines}\n\nPlease restock soon to avoid missed orders.";
            $sms->send($phone, $msg);

            $this->info("Notified seller #{$sellerId}: {$products->count()} product(s)");
        }

        $this->info('Low stock alerts sent.');
    }
}

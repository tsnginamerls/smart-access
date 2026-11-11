<?php

namespace App\Livewire\Concerns;

use App\Support\ReportPeriod;
use Livewire\Attributes\Url;

/**
 * Shared state of the admin and seller Reports pages: report type and period,
 * all URL-bound so the Print / CSV links (ReportController) get the same
 * report the page shows.
 */
trait BuildsReports
{
    #[Url(except: 'sales')]
    public string $type = 'sales';

    #[Url(except: 'this_month')]
    public string $period = 'this_month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /** Optional filters: one product, one order status (order reports only). */
    #[Url(except: 0)]
    public int $productId = 0;

    #[Url(except: '')]
    public string $status = '';

    /** Query string for the print/export routes. */
    protected function reportParams(array $extra = []): array
    {
        return array_filter([
            'type' => $this->type,
            'period' => $this->period,
            'from' => $this->period === 'custom' ? $this->from : null,
            'to' => $this->period === 'custom' ? $this->to : null,
            'product_id' => $this->productId ?: null,
            'status' => $this->status ?: null,
            ...$extra,
        ], fn ($v) => $v !== null && $v !== '');
    }

    protected function resolvePeriod(?string $locale): array
    {
        return ReportPeriod::resolve($this->period, $this->from, $this->to, $locale);
    }
}

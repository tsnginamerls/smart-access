<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Review Analytics dashboard (panel revision): product ratings, buyer
 * reviews and feedback trends — for one seller (their own products) or the
 * whole marketplace (admin). Same conventions as SellerAnalytics: computed
 * in PHP (SQLite and PostgreSQL group dates differently), dates in the site
 * timezone, and each headline figure compared with the previous period of
 * the same length (null when there's nothing to compare with).
 *
 * Only visible (approved) reviews are counted — the ones buyers see. Hidden
 * reviews are reported separately for the admin.
 */
class ReviewAnalytics
{
    public const RANGES = ['30d', '90d', '12m', 'all'];

    /** Words too common to say anything about feedback (English + Bisaya). */
    private const STOPWORDS = [
        'the', 'and', 'for', 'with', 'this', 'that', 'was', 'very', 'are', 'but', 'not', 'you', 'your', 'have', 'has',
        'had', 'its', 'it\'s', 'they', 'them', 'from', 'will', 'just', 'too', 'also', 'all', 'one', 'our', 'out', 'got',
        'kaayo', 'nga', 'ang', 'sa', 'ug', 'og', 'kay', 'lang', 'pud', 'pod', 'man', 'gyud', 'jud', 'ako', 'nako', 'akong',
        'siya', 'niya', 'kini', 'kana', 'mao', 'unta', 'pero', 'para', 'naa', 'wala', 'dili', 'ra', 'na', 'pa', 'ko', 'mi',
        'kami', 'kita', 'ninyo', 'nila', 'ila', 'ato', 'amo', 'ani', 'adto', 'diri', 'didto', 'usa', 'sab', 'sad', 'ning',
        'mga', 'ngadto', 'gikan', 'tungod', 'salamat', 'thank', 'thanks', 'product', 'produkto', 'order', 'seller',
    ];

    public function __construct(private ?Seller $seller = null, private string $range = '90d')
    {
        if (! in_array($this->range, self::RANGES, true)) {
            $this->range = '90d';
        }
    }

    public function report(): array
    {
        [$start, $end, $prevStart] = $this->period();

        // Only visible reviews from the start of the previous period are
        // needed (all of them for "all time"); hidden ones are just counted.
        $visible = $this->baseQuery()
            ->where('approved', true)
            ->when($prevStart, fn ($q) => $q->where('created_at', '>=', $prevStart))
            ->with(['product' => fn ($q) => $q->withTrashed()->select('id', 'seller_id', 'name_en', 'name_bisaya', 'thumbnail'), 'product.seller:id,business_name', 'user:id,name'])
            ->latest('id')
            ->get();

        // Split into this period and the one before in a single pass.
        $current = $start ? collect() : $visible;
        $previous = collect();
        if ($start) {
            foreach ($visible as $review) {
                $at = $review->created_at;
                if ($at >= $start && $at <= $end) {
                    $current->push($review);
                } elseif ($at < $start) {
                    $previous->push($review);
                }
            }
        }

        $count = $current->count();
        $average = $count ? round($current->avg('rating'), 2) : null;
        $prevAverage = $previous->count() ? round($previous->avg('rating'), 2) : null;

        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $stars) {
            $n = $current->where('rating', $stars)->count();
            $distribution[$stars] = ['count' => $n, 'pct' => $count ? (int) round($n / $count * 100) : 0];
        }

        $positive = $current->filter(fn ($r) => $r->isPositive())->count();
        $negative = $current->filter(fn ($r) => $r->isNegative())->count();

        return [
            'range' => $this->range,
            'start' => $start,
            'end' => $end,
            'count' => $count,
            'count_change' => $this->change($count, $previous->count(), $start !== null),
            'average' => $average,
            'average_change' => $average !== null && $prevAverage !== null ? round($average - $prevAverage, 2) : null,
            'distribution' => $distribution,
            'sentiment' => [
                'positive' => $positive,
                'neutral' => $count - $positive - $negative,
                'negative' => $negative,
                'positive_pct' => $count ? (int) round($positive / $count * 100) : 0,
                'negative_pct' => $count ? (int) round($negative / $count * 100) : 0,
            ],
            'with_text' => $current->filter(fn ($r) => filled($r->body))->count(),
            'review_rate' => $this->reviewRate($current, $start, $end),
            'hidden' => $this->baseQuery()->where('approved', false)->count(),
            'trend' => $this->trend($current, $start, $end),
            'top_products' => $this->products($current, best: true),
            'low_products' => $this->products($current, best: false),
            'keywords' => $this->keywords($current),
            'recent_negative' => $current->filter(fn ($r) => $r->isNegative())->take(5)->values(),
            'recent' => $current->take(8)->values(),
            'sellers' => $this->seller ? null : $this->sellers($current),
        ];
    }

    /** Reviews of the seller's products (or all), hidden ones included. */
    private function baseQuery()
    {
        return Review::query()
            ->when($this->seller, fn ($q) => $q->whereHas('product', fn ($p) => $p->withTrashed()->where('seller_id', $this->seller->id)));
    }

    /** [start, end, previousStart]; start = null for "all time". */
    private function period(): array
    {
        $end = now();

        return match ($this->range) {
            '30d' => [$s = now()->startOfDay()->subDays(29), $end, $s->copy()->subDays(30)],
            '90d' => [$s = now()->startOfDay()->subDays(89), $end, $s->copy()->subDays(90)],
            '12m' => [$s = now()->startOfMonth()->subMonths(11), $end, $s->copy()->subMonths(12)],
            'all' => [null, $end, null],
        };
    }

    private function change(int|float $now, int|float $before, bool $comparable): ?int
    {
        if (! $comparable || $before == 0) {
            return null;
        }

        return (int) round(($now - $before) / $before * 100);
    }

    /**
     * Share of purchased items (completed orders in the period) that got a
     * review — how much feedback buyers actually leave.
     */
    private function reviewRate(Collection $current, ?Carbon $start, Carbon $end): ?int
    {
        $items = OrderItem::query()
            ->when($this->seller, fn ($q) => $q->where('seller_id', $this->seller->id))
            ->whereHas('order', fn ($o) => $o->where('status', 'completed')
                ->when($start, fn ($w) => $w->whereBetween('completed_at', [$start, $end])))
            ->count();

        return $items ? min(100, (int) round($current->count() / $items * 100)) : null;
    }

    /** Review count + average per week (30d/90d) or month (12m/all), oldest first, empty buckets kept. */
    private function trend(Collection $current, ?Carbon $start, Carbon $end): array
    {
        $monthly = in_array($this->range, ['12m', 'all'], true);
        $from = $start ?? ($current->min('created_at')?->copy() ?? now()->subMonths(5));
        $cursor = $monthly ? $from->copy()->startOfMonth() : $from->copy()->startOfWeek();

        if ($this->range === 'all') {
            // At most the last 24 months — older months make the chart unreadable.
            $cursor = max($cursor, now()->startOfMonth()->subMonths(23));
        }

        // Bucket bounds as timestamps, then one pass over the reviews (reading
        // created_at parses a date, so it's done once per review, not per bucket).
        $bounds = $labels = [];
        while ($cursor <= $end) {
            $next = $monthly ? $cursor->copy()->addMonth() : $cursor->copy()->addWeek();
            $bounds[] = [$cursor->getTimestamp(), $next->getTimestamp()];
            $labels[] = $monthly ? $cursor->translatedFormat('M Y') : $cursor->translatedFormat('M j');
            $cursor = $next;
        }

        $sums = array_fill(0, count($bounds), ['count' => 0, 'stars' => 0, 'negative' => 0]);
        foreach ($current as $review) {
            $at = $review->created_at->getTimestamp();
            foreach ($bounds as $i => [$from, $to]) {
                if ($at >= $from && $at < $to) {
                    $sums[$i]['count']++;
                    $sums[$i]['stars'] += $review->rating;
                    $sums[$i]['negative'] += $review->isNegative() ? 1 : 0;
                    break;
                }
            }
        }

        return array_map(fn ($sum, $label) => [
            'label' => $label,
            'count' => $sum['count'],
            'average' => $sum['count'] ? round($sum['stars'] / $sum['count'], 1) : null,
            'negative' => $sum['negative'],
        ], $sums, $labels);
    }

    /** Best (or lowest) rated products in the period; at least 2 reviews to rank among the best. */
    private function products(Collection $current, bool $best): array
    {
        return $current->groupBy('product_id')
            ->map(fn (Collection $rows) => [
                'product' => $rows->first()->product,
                'count' => $rows->count(),
                'average' => round($rows->avg('rating'), 1),
                'negative' => $rows->filter(fn ($r) => $r->isNegative())->count(),
            ])
            ->filter(fn ($row) => $row['product'] !== null && ($best ? $row['count'] >= 2 : $row['average'] < 4))
            ->sort(fn ($a, $b) => $best
                ? [$b['average'], $b['count']] <=> [$a['average'], $a['count']]
                : [$a['average'], -$a['count']] <=> [$b['average'], -$b['count']])
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * Most-mentioned words in positive and in negative review text — a quick
     * read of what buyers praise and what they complain about.
     *
     * @return array{positive: list<array{word: string, count: int}>, negative: list<array{word: string, count: int}>}
     */
    private function keywords(Collection $current): array
    {
        $count = function (Collection $reviews) {
            $words = [];
            foreach ($reviews as $review) {
                $seen = [];
                foreach (preg_split('/[^\p{L}]+/u', mb_strtolower((string) $review->body), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    if (mb_strlen($word) < 4 || in_array($word, self::STOPWORDS, true) || isset($seen[$word])) {
                        continue;
                    }
                    $seen[$word] = true; // once per review
                    $words[$word] = ($words[$word] ?? 0) + 1;
                }
            }
            arsort($words);

            return collect($words)->filter(fn ($n) => $n >= 2)->take(8)
                ->map(fn ($n, $w) => ['word' => $w, 'count' => $n])->values()->all();
        };

        return [
            'positive' => $count($current->filter(fn ($r) => $r->isPositive())),
            'negative' => $count($current->filter(fn ($r) => $r->isNegative())),
        ];
    }

    /** Admin view: sellers with reviews in the period, worst first, with their reputation strikes. */
    private function sellers(Collection $current): array
    {
        $bySeller = $current->filter(fn ($r) => $r->product?->seller_id)->groupBy(fn ($r) => $r->product->seller_id);
        $sellers = Seller::with('user')->whereIn('id', $bySeller->keys())->get()->keyBy('id');
        $reputations = SellerReputation::summariesFor($sellers);

        return $bySeller->map(function (Collection $rows, $sellerId) use ($sellers, $reputations) {
            $seller = $sellers[$sellerId] ?? null;

            return $seller ? [
                'seller' => $seller,
                'count' => $rows->count(),
                'average' => round($rows->avg('rating'), 1),
                'negative' => $rows->filter(fn ($r) => $r->isNegative())->count(),
                'reputation' => $reputations[$seller->id],
            ] : null;
        })
            ->filter()
            ->sort(fn ($a, $b) => [$b['reputation']['strikes'], $b['negative'], $a['average']] <=> [$a['reputation']['strikes'], $a['negative'], $b['average']])
            ->take(15)
            ->values()
            ->all();
    }
}

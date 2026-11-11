{{-- A report table from SalesReport::table(): $table, $loc (language),
     optional $limit (rows shown on screen; null = all, for printing). --}}
@php
    $limit ??= null;
    $t = fn (string $key, array $replace = []) => __('reports.' . $key, $replace, $loc);
    $labelKey = ['order_number' => 'col_order'];
    $rows = $limit ? $table['rows']->take($limit) : $table['rows'];
    $format = function ($kind, $value) use ($t, $loc) {
        return match ($kind) {
            'money' => '₱' . number_format((float) $value, 2),
            'int' => number_format((int) $value),
            'date' => $value?->translatedFormat('M j, Y'),
            'datetime' => $value?->timezone(config('app.timezone'))->translatedFormat('M j, Y g:i A'),
            'payment' => $t('payment_' . $value),
            'fulfillment' => $t('fulfillment_' . $value),
            'status' => __('buyer.status_' . $value, [], $loc),
            default => $value,
        };
    };
@endphp

@if($table['rows']->isEmpty())
    <p class="report-empty px-5 py-10 text-center text-sm text-stone-400">{{ in_array($table['type'], ['orders', 'order_list'], true) ? $t('no_orders') : $t('no_data') }}</p>
@else
    <div class="overflow-x-auto">
        <table class="report-table w-full text-sm">
            <thead>
                <tr class="border-b border-stone-200 bg-stone-50 text-left">
                    @foreach($table['columns'] as $key => $kind)
                        <th scope="col" class="px-3 py-2.5 text-[11px] font-bold text-stone-500 uppercase tracking-wider whitespace-nowrap {{ in_array($kind, ['int', 'money'], true) ? 'text-right' : '' }}">
                            {{ $t($labelKey[$key] ?? 'col_' . $key) }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($rows as $row)
                    <tr>
                        @foreach($table['columns'] as $key => $kind)
                            <td class="px-3 py-2 align-top {{ in_array($kind, ['int', 'money'], true) ? 'text-right tabular-nums whitespace-nowrap' : '' }} {{ in_array($kind, ['date', 'datetime'], true) ? 'whitespace-nowrap' : '' }} {{ $key === 'items' ? 'min-w-[12rem]' : '' }}">
                                {{ $format($kind, $row[$key]) }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-stone-300 font-bold">
                    @foreach($table['columns'] as $key => $kind)
                        <td class="px-3 py-2.5 {{ isset($table['totals'][$key]) ? 'text-right tabular-nums whitespace-nowrap' : '' }}">
                            @if($loop->first)
                                {{ $t('total') }}
                            @elseif(isset($table['totals'][$key]))
                                {{ $format($kind, $table['totals'][$key]) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
    @if($limit && $table['rows']->count() > $limit)
        <p class="px-5 py-3 text-xs text-stone-500 border-t border-stone-100">{{ $t('showing_first', ['count' => $limit, 'total' => $table['rows']->count()]) }}</p>
    @endif
@endif

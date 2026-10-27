{{-- "Print monthly report" (sellers only): pick a month, open the printable
     SellerMonthlyReport in a new tab with the print dialog. --}}
@props(['seller'])

<x-ui.card {{ $attributes }}>
    <form method="GET" action="{{ route('seller.reports.monthly') }}" target="_blank" class="flex flex-col sm:flex-row sm:items-end gap-3">
        <input type="hidden" name="autoprint" value="1">
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-stone-800">🖨️ {{ __('reports.monthly_card_title') }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('reports.monthly_card_body') }}</p>
        </div>
        <div class="flex gap-2 shrink-0">
            <label class="sr-only" for="monthly-report-month">{{ __('reports.monthly_month') }}</label>
            <select id="monthly-report-month" name="month"
                    class="min-h-[44px] rounded-xl border border-stone-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200 focus:border-brand-500">
                @foreach(\App\Services\SellerMonthlyReport::availableMonths($seller) as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit">{{ __('reports.monthly_print') }}</x-ui.button>
        </div>
    </form>
</x-ui.card>

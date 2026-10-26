{{-- Shared manual body: table of contents + the rendered Markdown, styled
     without a typography plugin. $html, $toc, $updated, $title. --}}
<div class="lg:grid lg:grid-cols-[16rem_1fr] lg:gap-8 items-start">
    <nav class="hidden lg:block sticky top-4 bg-white border border-stone-200 rounded-2xl p-4 text-sm print:hidden" aria-label="Contents">
        <p class="text-[11px] font-bold uppercase tracking-widest text-stone-400 mb-2">Contents</p>
        <ol class="space-y-1">
            @foreach($toc as $item)
                <li><a href="#{{ $item['id'] }}" class="block py-1 text-stone-600 hover:text-brand-700">{{ $item['title'] }}</a></li>
            @endforeach
        </ol>
    </nav>

    <article class="bg-white border border-stone-200 rounded-2xl p-5 sm:p-8 print:border-0 print:p-0 min-w-0
                    text-[15px] leading-relaxed text-stone-700
                    [&_h1]:text-2xl [&_h1]:font-bold [&_h1]:text-stone-900 [&_h1]:mb-2
                    [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-stone-900 [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-stone-100 [&_h2]:scroll-mt-20
                    [&_h3]:text-base [&_h3]:font-bold [&_h3]:text-stone-800 [&_h3]:mt-6 [&_h3]:mb-2
                    [&_p]:my-2.5 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:my-2.5 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:my-2.5 [&_li]:my-1
                    [&_a]:text-brand-700 [&_a]:underline [&_strong]:text-stone-900
                    [&_code]:bg-stone-100 [&_code]:rounded [&_code]:px-1 [&_code]:text-[13px]
                    [&_blockquote]:border-l-4 [&_blockquote]:border-brand-300 [&_blockquote]:bg-brand-50 [&_blockquote]:px-4 [&_blockquote]:py-2 [&_blockquote]:rounded-r-xl [&_blockquote]:my-4
                    [&_table]:w-full [&_table]:text-sm [&_table]:my-4 [&_th]:text-left [&_th]:bg-stone-50 [&_th]:font-semibold [&_th]:p-2 [&_th]:border [&_th]:border-stone-200 [&_td]:p-2 [&_td]:border [&_td]:border-stone-200 [&_td]:align-top">
        <div class="flex items-start justify-between gap-3 mb-4 print:hidden">
            <p class="text-xs text-stone-400">Last updated {{ $updated }}</p>
            <button type="button" onclick="window.print()" class="min-h-[44px] px-4 rounded-xl border border-stone-200 text-sm font-semibold text-stone-700 hover:bg-stone-50">🖨️ Print / Save as PDF</button>
        </div>
        <div class="overflow-x-auto">{!! $html !!}</div>
    </article>
</div>

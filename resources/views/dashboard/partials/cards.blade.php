{{-- Multi-Role Universal 6-Card Grid --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 xl:grid-cols-6 gap-3.5 sm:gap-4 mt-6 w-full">
    @foreach($cards as $card)
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col justify-between group min-w-0">
        <div class="flex items-center justify-between gap-2 min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-wider {{ $card['color_text'] }} truncate" title="{{ $card['label'] }}">
                {{ $card['label'] }}
            </span>
            <div class="w-8 h-8 rounded-xl {{ $card['bg_icon'] }} {{ $card['color_icon'] }} flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-2xs">
                {!! $card['svg_icon'] !!}
            </div>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight font-mono">
                {{ $card['value'] }}
            </div>
            <p class="text-[11px] text-slate-500 font-medium mt-0.5 truncate" title="{{ $card['subtext'] }}">
                {{ $card['subtext'] }}
            </p>
        </div>
    </div>
    @endforeach
</div>

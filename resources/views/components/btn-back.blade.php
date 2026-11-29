@props([
    'href' => url()->previous(),
    'label' => 'Kembali',
])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'btn-back inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs rounded-xl border border-slate-200 shadow-2xs hover:border-slate-300 transition-all shrink-0 cursor-pointer']) }}>
    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
    </svg>
    <span>{{ $label }}</span>
</a>

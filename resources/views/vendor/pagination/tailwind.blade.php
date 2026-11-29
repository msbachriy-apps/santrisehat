@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col md:flex-row items-center justify-between gap-3 text-xs select-none w-full">
        
        {{-- Sisi Kiri: Informasi Total Data --}}
        <div class="text-slate-500 font-medium text-center md:text-left order-2 md:order-1">
            Menampilkan 
            <span class="font-bold text-slate-800">{{ $paginator->firstItem() ?? 0 }}</span>
            sampai 
            <span class="font-bold text-slate-800">{{ $paginator->lastItem() ?? 0 }}</span>
            dari 
            <span class="font-bold text-slate-800">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
            data
        </div>

        {{-- Sisi Kanan: Tombol Angka Halaman 1, 2, 3 dst --}}
        <div class="flex items-center gap-1 sm:gap-1.5 flex-wrap justify-center order-1 md:order-2">

            {{-- Tombol Sebelumnya (Previous) --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed select-none opacity-60" aria-disabled="true">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" 
                   rel="prev" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-blue-600 bg-white hover:bg-slate-50 border border-slate-200 hover:border-blue-400 rounded-lg transition-all shadow-sm active:scale-95" 
                   aria-label="Halaman Sebelumnya">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            {{-- Angka-angka Halaman (1, 2, 3, dst.) --}}
            @foreach ($elements as $element)
                {{-- Pemisah Tiga Titik (...) --}}
                @if (is_string($element))
                    <span class="inline-flex items-center justify-center w-7 h-8 text-xs font-bold text-slate-400 cursor-default select-none">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array Nomor Halaman --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            {{-- Halaman Aktif (Tombol Biru Menonjol) --}}
                            <span aria-current="page" class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 text-xs font-black text-white bg-blue-600 border border-blue-600 rounded-lg shadow-sm shadow-blue-500/30 cursor-default select-none">
                                {{ $page }}
                            </span>
                        @else
                            {{-- Halaman Tidak Aktif (Klikable) --}}
                            <a href="{{ $url }}" 
                               class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 text-xs font-semibold text-slate-700 hover:text-blue-600 bg-white hover:bg-blue-50/70 border border-slate-200 hover:border-blue-400 rounded-lg transition-all shadow-sm active:scale-95" 
                               aria-label="Pindah ke halaman {{ $page }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol Selanjutnya (Next) --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" 
                   rel="next" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-blue-600 bg-white hover:bg-slate-50 border border-slate-200 hover:border-blue-400 rounded-lg transition-all shadow-sm active:scale-95" 
                   aria-label="Halaman Selanjutnya">
                    <span class="hidden sm:inline">Selanjutnya</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed select-none opacity-60" aria-disabled="true">
                    <span class="hidden sm:inline">Selanjutnya</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            @endif

        </div>

    </nav>
@endif

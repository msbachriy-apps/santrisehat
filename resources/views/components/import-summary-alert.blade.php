{{-- Alert Error jika terjadi kegagalan sistem atau validasi berkas --}}
@if(session('error') || $errors->has('file'))
    <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 mb-6 text-slate-800 shadow-sm flex items-start justify-between gap-3 animate-in fade-in duration-150">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-900">Proses Impor Gagal</h4>
                <p class="text-xs text-rose-700 mt-0.5 leading-relaxed">
                    {{ session('error') ?? $errors->first('file') }}
                </p>
            </div>
        </div>
        <button type="button" onclick="this.closest('.bg-rose-50').remove()" class="text-rose-400 hover:text-rose-600 p-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
@endif

@if(session('import_summary'))
    @php
        $summary = session('import_summary');
        $totalDibaca = (int) ($summary['total_dibaca'] ?? ($summary['total'] ?? 0));
        $totalDitambahkan = (int) ($summary['total_ditambahkan'] ?? ($summary['created'] ?? 0));
        $totalDiperbarui = (int) ($summary['total_diperbarui'] ?? ($summary['updated'] ?? 0));
        $totalDilewati = (int) ($summary['total_dilewati'] ?? ($summary['skipped'] ?? 0));
        $detailUpdate = (array) ($summary['detail_update'] ?? []);
        $detailGagal = (array) ($summary['detail_gagal'] ?? []);
        $rollbackToken = $summary['rollback_token'] ?? null;
        $rollbackRoute = $summary['rollback_route'] ?? null;
        $approveRoute = $summary['approve_route'] ?? null;
        $hasChanges = ($totalDitambahkan > 0 || $totalDiperbarui > 0);
    @endphp

    <div class="import-summary-container {{ $hasChanges ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50/70 border-amber-200' }} border rounded-xl p-5 mb-6 text-slate-800 shadow-sm transition-all animate-in fade-in duration-150">
        <!-- Header Laporan -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 border-b {{ $hasChanges ? 'border-emerald-200/70' : 'border-amber-200/70' }}">
            <div>
                <h4 class="text-sm font-bold text-slate-900 tracking-tight">
                    {{ $hasChanges ? 'Laporan Hasil Impor Data' : 'Hasil Impor Data: Tidak Ada Pembaruan' }}
                </h4>
                <p class="text-xs text-slate-600 mt-0.5">
                    @if($hasChanges)
                        Total {{ number_format($totalDibaca, 0, ',', '.') }} baris data telah diproses oleh sistem.
                    @else
                        Semua baris data identik dengan database atau dilewati. Tidak ada data yang diubah.
                    @endif
                </p>
            </div>
            
            <div class="flex items-center gap-2 flex-wrap">
                @if($hasChanges)
                    @if($approveRoute)
                        <form action="{{ $approveRoute }}" method="POST" class="inline" onsubmit="handleApproveImport(event, this)">
                            @csrf
                            <input type="hidden" name="rollback_token" value="{{ $rollbackToken }}">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all cursor-pointer" title="Setujui dan simpan pembaruan data">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Setujui Update</span>
                            </button>
                        </form>
                    @else
                        <button type="button" onclick="dismissImportSummaryAlert(this)" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all cursor-pointer" title="Setujui dan tutup laporan">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Setujui Update</span>
                        </button>
                    @endif
                @else
                    <button type="button" onclick="dismissImportSummaryAlert(this)" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition-all cursor-pointer" title="Tutup laporan">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Oke, Selesai</span>
                    </button>
                @endif

                @if($hasChanges && $rollbackToken && $rollbackRoute)
                    <form action="{{ $rollbackRoute }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan perubahan dari impor ini? Seluruh data yang baru ditambahkan akan dihapus dan data lama yang diperbarui akan dikembalikan ke kondisi semula.')">
                        @csrf
                        <input type="hidden" name="rollback_token" value="{{ $rollbackToken }}">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            <span>Batalkan Update Data</span>
                        </button>
                    </form>
                @endif

                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $hasChanges ? 'bg-emerald-100 text-emerald-800 border border-emerald-200/60' : 'bg-amber-100 text-amber-800 border border-amber-200/60' }}">
                    {{ $hasChanges ? 'Selesai Diproses' : 'Ditolak / Dilewati' }}
                </span>
            </div>
        </div>

        <!-- 3 Kartu Metrik -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 my-4">
            <div class="bg-white border border-emerald-200/90 rounded-lg p-3 text-center shadow-xs">
                <div class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Data Baru Ditambahkan</div>
                <div class="text-xl font-bold text-emerald-800 mt-1">{{ number_format($totalDitambahkan, 0, ',', '.') }}</div>
            </div>

            <div class="bg-white border border-blue-200 rounded-lg p-3 text-center shadow-xs">
                <div class="text-[11px] font-semibold text-blue-700 uppercase tracking-wider">Data Berhasil Diperbarui</div>
                <div class="text-xl font-bold text-blue-800 mt-1">{{ number_format($totalDiperbarui, 0, ',', '.') }}</div>
            </div>

            <div class="bg-white border border-amber-200 rounded-lg p-3 text-center shadow-xs">
                <div class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider">Data Ditolak / Dilewati</div>
                <div class="text-xl font-bold text-amber-800 mt-1">{{ number_format($totalDilewati, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Rincian Data yang Diperbarui -->
        @if(!empty($detailUpdate))
            <details class="group bg-blue-50/80 border border-blue-200 rounded-lg p-3 text-xs text-slate-700 mt-3 transition-all">
                <summary class="font-semibold text-blue-900 cursor-pointer select-none list-none flex items-center justify-between">
                    <span>Rincian Data Berhasil Diperbarui ({{ count($detailUpdate) }} Data)</span>
                    <span class="text-xs font-normal text-blue-700 group-open:hidden">Lihat rincian perubahan &darr;</span>
                    <span class="text-xs font-normal text-blue-700 hidden group-open:inline">Tutup rincian &uarr;</span>
                </summary>
                <ul class="mt-2.5 space-y-1.5 divide-y divide-blue-200/60 pt-2 border-t border-blue-200/60 max-h-56 overflow-y-auto">
                    @foreach($detailUpdate as $update)
                        <li class="pt-2 first:pt-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-1.5 py-0.5 rounded bg-blue-200 text-blue-900 font-mono text-[10px] font-bold shrink-0">
                                    Baris {{ $update['baris'] ?? '-' }}
                                </span>
                                <span class="font-semibold text-slate-800">{{ $update['identitas'] ?? '-' }}</span>
                            </div>
                            <span class="text-[11px] text-slate-600 bg-white px-2 py-0.5 rounded border border-blue-100 self-start sm:self-auto">
                                Kolom diperbarui: <span class="font-medium text-blue-800">{{ $update['perubahan'] ?? '-' }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        <!-- Rincian Data Gagal / Dilewati / Identik -->
        @if($totalDilewati > 0 && !empty($detailGagal))
            <details class="group bg-amber-50/80 border border-amber-200 rounded-lg p-3 text-xs text-slate-700 mt-3 transition-all" {{ !$hasChanges ? 'open' : '' }}>
                <summary class="font-semibold text-amber-900 cursor-pointer select-none list-none flex items-center justify-between">
                    <span>Rincian Data Ditolak / Dilewati ({{ count($detailGagal) }} Catatan)</span>
                    <span class="text-xs font-normal text-amber-700 group-open:hidden">Lihat alasan penolakan &darr;</span>
                    <span class="text-xs font-normal text-amber-700 hidden group-open:inline">Tutup rincian &uarr;</span>
                </summary>
                <ul class="mt-2.5 space-y-1.5 divide-y divide-amber-200/60 pt-2 border-t border-amber-200/60 max-h-56 overflow-y-auto">
                    @foreach($detailGagal as $gagal)
                        <li class="pt-2 first:pt-0 flex items-start gap-2">
                            <span class="inline-block px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 font-mono text-[10px] font-bold shrink-0">
                                Baris {{ $gagal['baris'] ?? '-' }}
                            </span>
                            <span class="text-slate-800 leading-relaxed">{{ $gagal['alasan'] ?? 'Format data tidak valid.' }}</span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        <script>
            if (typeof window.dismissImportSummaryAlert === 'undefined') {
                window.dismissImportSummaryAlert = function(btn) {
                    const card = btn.closest('.import-summary-container');
                    if (card) {
                        card.style.transition = 'all 0.25s cubic-bezier(0.4, 0, 0.2, 1)';
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(-6px) scale(0.99)';
                        setTimeout(function() {
                            card.remove();
                        }, 250);
                    }
                };
            }

            if (typeof window.handleApproveImport === 'undefined') {
                window.handleApproveImport = function(event, form) {
                    if (event) event.preventDefault();
                    const card = form.closest('.import-summary-container');

                    try {
                        fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        }).catch(function() {});
                    } catch (e) {}

                    if (card) {
                        card.style.transition = 'all 0.25s cubic-bezier(0.4, 0, 0.2, 1)';
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(-6px) scale(0.99)';
                        setTimeout(function() {
                            card.remove();
                        }, 250);
                    }
                    return false;
                };
            }
        </script>
    </div>
@endif


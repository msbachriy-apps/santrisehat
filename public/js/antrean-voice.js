/**
 * Modul Pemanggilan Suara Antrean (FIFO Audio Queue & Dual-Engine TTS)
 * SantriSehat V2 - Clinical Front Office & Queue Paging Engine
 * 
 * Spesifikasi & Kompatibilitas:
 * - Format kalimat panggilan: Nomor antrean, ... Silakan menuju, / dipersilakan menuju ke
 * - Bel chime: dingdong.mp3
 * - Web Speech API: rate = 0.85 (legacy rate = 0.9), lang = id-ID, pitch = 1.0
 * - Anti-Collision FIFO Queue: Mencegah tabrakan pemanggilan antar-loket secara otomatis
 * - Dual Engine: High-Definition Indonesian Voice Stream (/api/antrean/tts) + Web Speech API Fallback
 */

// Helper pembacaan format nomor antrean
function formatNomorAntrean(nomor) {
    if (!nomor) return '';
    return nomor.replace('-', ' ')
        .replace(/([A-Za-z]+)(\d+)/, '$1 $2')
        .replace(/(\d)(?=\d)/g, '$1 ');
}

// Helper pembacaan ejaan nama santri (mengeja per huruf untuk singkatan seperti ach, moh, m., dsb.)
function formatNamaUntukUcapan(nama) {
    if (!nama) return 'Pasien';

    const words = nama.trim().split(/\s+/);

    const formattedWords = words.map(word => {
        const clean = word.replace(/[^a-zA-Z]/g, '');
        const lower = clean.toLowerCase();

        // 1. Singkatan santri umum yang harus dieja per huruf:
        if (lower === 'ach') return 'A C H';
        if (lower === 'moh' || lower === 'moch') return 'M O H';
        if (lower === 'muh') return 'M U H';
        if (lower === 'abd') return 'A B D';
        if (lower === 'st') return 'S T';
        if (lower === 'hj') return 'H J';
        if (lower === 'kh') return 'K H';

        // 2. Inisial 1 huruf (misal: M., A., R., S., dsb.)
        if (clean.length === 1) return clean.toUpperCase();

        // 3. Inisial majemuk yang dipisah titik tanpa spasi (misal: A.R. atau M.A.)
        if (/^[a-zA-Z](\.[a-zA-Z])+$/i.test(word.trim())) {
            return word.replace(/\./g, ' ').toUpperCase().trim();
        }

        // 4. Kata nama biasa
        return word.replace(/\./g, '');
    });

    return formattedWords.join(' ').replace(/\s+/g, ' ').trim();
}

// Preload daftar suara (voices) secara eagerly saat startup
let availableVoices = [];
function preloadVoices() {
    if (!('speechSynthesis' in window)) return;
    availableVoices = window.speechSynthesis.getVoices() || [];
}
preloadVoices();
if ('speechSynthesis' in window && window.speechSynthesis.onvoiceschanged !== undefined) {
    window.speechSynthesis.onvoiceschanged = preloadVoices;
}

window.antreanQueueManager = {
    queue: [],
    isPlaying: false,
    audioBel: new Audio('/audio/dingdong.mp3'),
    currentUtterance: null,
    currentVoiceAudio: null,
    recentCalls: {},
    activeItem: null,
    watchdogTimer: null,

    tambahPanggilan(nomor, nama, tujuan, onComplete = null) {
        if (!nomor) return;

        const now = Date.now();
        const dedupeKey = `${nomor}_${tujuan || ''}`;

        // Mencegah panggilan duplikat bertubi-tubi dalam rentang 4 detik
        if (this.recentCalls[dedupeKey] && (now - this.recentCalls[dedupeKey] < 4000)) {
            console.log('[AntreanVoice] Panggilan terdeteksi duplikat, diabaikan:', dedupeKey);
            return;
        }
        this.recentCalls[dedupeKey] = now;

        // Bersihkan memori cache panggilan lama (> 30 detik)
        for (const k in this.recentCalls) {
            if (now - this.recentCalls[k] > 30000) {
                delete this.recentCalls[k];
            }
        }

        this.queue.push({ nomor, nama, tujuan, onComplete });
        this.prosesBerikutnya();
    },

    prosesBerikutnya() {
        if (this.isPlaying || this.queue.length === 0) return;

        this.isPlaying = true;
        const item = this.queue.shift();
        this.activeItem = item;

        // 1. Format parameter ucapan
        const noFormatted = formatNomorAntrean(item.nomor);
        const namaSantri = formatNamaUntukUcapan(item.nama);
        const tujuanLayanan = item.tujuan ? item.tujuan.trim() : 'Ruang Pemeriksaan';
        const kalimat = `Nomor antrean ${noFormatted}, ${namaSantri}, dipersilakan menuju ke ${tujuanLayanan}.`;

        console.log('[AntreanVoice] Mempersiapkan panggilan:', kalimat);

        // Preload / Siapkan Audio Suara Alami (HD Indonesian Voice Stream)
        const ttsUrl = `/api/antrean/tts?text=${encodeURIComponent(kalimat)}`;
        const voiceAudio = new Audio(ttsUrl);
        this.currentVoiceAudio = voiceAudio;

        let bicaraStarted = false;

        const mulaiBicara = () => {
            if (bicaraStarted) return;
            bicaraStarted = true;

            let playedViaStream = false;

            // Watchdog: antisipasi jaringan macet / stream audio menggantung
            if (this.watchdogTimer) clearTimeout(this.watchdogTimer);
            this.watchdogTimer = setTimeout(() => {
                console.warn('[AntreanVoice] Watchdog timeout audio tercapai, menyelesaikan panggilan.');
                this.selesaikanPanggilan();
            }, 16000);

            voiceAudio.onended = () => {
                console.log('[AntreanVoice] Selesai pengucapan suara HD.');
                this.selesaikanPanggilan();
            };

            voiceAudio.onerror = (e) => {
                console.warn('[AntreanVoice] Gagal memutar HD stream, beralih ke Web Speech API:', e);
                if (!playedViaStream) {
                    this.bicaraWebSpeech(kalimat);
                }
            };

            const streamPromise = voiceAudio.play();
            if (streamPromise !== undefined) {
                streamPromise.then(() => {
                    playedViaStream = true;
                    console.log('[AntreanVoice] Memutar suara natural HD:', kalimat);
                }).catch((err) => {
                    console.warn('[AntreanVoice] Autoplay suara stream terhambat, beralih ke Web Speech API:', err);
                    this.bicaraWebSpeech(kalimat);
                });
            } else {
                playedViaStream = true;
            }
        };

        // Putar audio bel ding-dong dan pastikan bel SELESAI sebelum suara mulai berbicara
        try {
            this.audioBel.currentTime = 0;
            let belFired = false;
            let belFallbackTimer = null;

            const handleBelFinished = () => {
                if (belFired) return;
                belFired = true;
                if (belFallbackTimer) clearTimeout(belFallbackTimer);
                mulaiBicara();
            };

            this.audioBel.onended = handleBelFinished;
            this.audioBel.onerror = () => {
                console.warn('[AntreanVoice] Audio bel tidak dapat diputar, langsung beralih ke suara.');
                handleBelFinished();
            };

            // Batas pengaman: jika event onended browser tidak terpicu setelah 3.5 detik, lanjutkan bicara
            belFallbackTimer = setTimeout(handleBelFinished, 3500);

            const playPromise = this.audioBel.play();
            if (playPromise !== undefined) {
                playPromise.catch((err) => {
                    console.warn('[AntreanVoice] Bel terblokir oleh browser, langsung bicara:', err);
                    handleBelFinished();
                });
            }
        } catch (_) {
            mulaiBicara();
        }
    },

    bicaraWebSpeech(kalimat) {
        if (!('speechSynthesis' in window)) {
            console.warn('[AntreanVoice] Browser tidak mendukung Web Speech API.');
            this.selesaikanPanggilan();
            return;
        }

        try {
            window.speechSynthesis.resume();
        } catch (_) {}

        this.currentUtterance = new SpeechSynthesisUtterance(kalimat);
        this.currentUtterance.rate = 0.85;
        this.currentUtterance.pitch = 1.0;

        const voices = window.speechSynthesis.getVoices() || availableVoices || [];
        
        let selectedVoice = voices.find(v => {
            const lang = (v.lang || '').toLowerCase().replace('_', '-');
            const name = (v.name || '').toLowerCase();
            return lang.includes('id-id') || lang === 'id' || name.includes('indonesia');
        });

        if (!selectedVoice && voices.length > 0) {
            selectedVoice = voices.find(v => (v.lang || '').toLowerCase().startsWith('ms')) ||
                            voices.find(v => v.default) || 
                            voices[0];
        }

        if (selectedVoice) {
            this.currentUtterance.voice = selectedVoice;
            this.currentUtterance.lang = selectedVoice.lang || 'id-ID';
        } else {
            this.currentUtterance.lang = 'id-ID';
        }

        let watchdog = setInterval(() => {
            if (!window.speechSynthesis.speaking) {
                clearInterval(watchdog);
            } else {
                window.speechSynthesis.resume();
            }
        }, 1000);

        this.currentUtterance.onstart = () => {
            console.log('[AntreanVoice] Sedang berbicara (Web Speech API):', kalimat);
        };

        this.currentUtterance.onend = () => {
            console.log('[AntreanVoice] Selesai berbicara (Web Speech API).');
            clearInterval(watchdog);
            this.selesaikanPanggilan();
        };

        this.currentUtterance.onerror = (e) => {
            console.warn('[AntreanVoice] SpeechSynthesis error:', e.error || e);
            clearInterval(watchdog);
            this.selesaikanPanggilan();
        };

        setTimeout(() => {
            try {
                window.speechSynthesis.speak(this.currentUtterance);
            } catch (err) {
                console.error('[AntreanVoice] Gagal memanggil speechSynthesis.speak:', err);
                this.selesaikanPanggilan();
            }
        }, 30);
    },

    selesaikanPanggilan() {
        if (this.watchdogTimer) {
            clearTimeout(this.watchdogTimer);
            this.watchdogTimer = null;
        }

        const completedItem = this.activeItem;
        this.activeItem = null;

        if (this.currentVoiceAudio) {
            try {
                this.currentVoiceAudio.onended = null;
                this.currentVoiceAudio.onerror = null;
            } catch (_) {}
            this.currentVoiceAudio = null;
        }

        this.currentUtterance = null;

        // Callback penyelesaian panggilan (untuk sinkronisasi UI TV Display)
        if (completedItem && typeof completedItem.onComplete === 'function') {
            try {
                completedItem.onComplete();
            } catch (e) {
                console.error('[AntreanVoice] Error in onComplete callback:', e);
            }
        }

        // Jeda hening 1000ms sebelum antrean panggilan berikutnya diproses agar suara tidak bertabrakan
        setTimeout(() => {
            this.isPlaying = false;
            this.prosesBerikutnya();
        }, 1000);
    },

    tampilkanToastTunggal(nomor, nama) {
        // Notif / toast dinonaktifkan sesuai permintaan pengguna
    }
};

// Delegasi klik event tombol panggil tunggal di seluruh antarmuka
document.removeEventListener('click', window.handleAntreanClickDelegation);
window.handleAntreanClickDelegation = function(e) {
    const btn = e.target.closest('.btn-panggil-antrean');
    if (!btn || btn.disabled) return;

    e.preventDefault();
    e.stopImmediatePropagation();

    // Buka lock audio dan speech synthesis langsung saat user klik (User Gesture Activation)
    if ('speechSynthesis' in window) {
        try {
            window.speechSynthesis.resume();
        } catch (_) {}
    }

    btn.disabled = true;
    btn.classList.add('opacity-50', 'cursor-not-allowed');

    setTimeout(() => {
        btn.disabled = false;
        btn.classList.remove('opacity-50', 'cursor-not-allowed');
    }, 3000);

    const nomor = btn.dataset.nomor || btn.getAttribute('data-nomor') || '';
    const nama = btn.dataset.nama || btn.getAttribute('data-nama') || '';
    const tujuan = btn.dataset.tujuan || btn.getAttribute('data-tujuan') || '';
    const url = btn.dataset.url || btn.getAttribute('data-url') || (btn.dataset.id ? `/pendaftaran/${btn.dataset.id}/panggil` : '');
    const callId = 'call_' + Date.now() + '_' + Math.random().toString(36).substring(2, 8);

    // Tambahkan ke audio queue lokal
    window.antreanQueueManager.tambahPanggilan(nomor, nama, tujuan);

    // Sinkronisasi server & layar display monitor
    if (url) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ tujuan: tujuan || 'Ruang Pemeriksaan', call_id: callId })
        }).catch(() => {});
    }

    // Broadcast ke tab lain termasuk Layar TV Antrean
    const broadcastPayload = { nomor_antrean: nomor, nama: nama, tujuan: tujuan, call_id: callId, timestamp: Date.now() };

    if (typeof window.BroadcastChannel !== 'undefined') {
        try {
            const bc = new BroadcastChannel('santrisehat_antrean_call');
            bc.postMessage(broadcastPayload);
        } catch (_) {}
    }
    try {
        localStorage.setItem('santrisehat_active_call_event', JSON.stringify(broadcastPayload));
    } catch (_) {}
};
document.addEventListener('click', window.handleAntreanClickDelegation);

// Format helper functions & aliases
window.formatNomorAntrean = formatNomorAntrean;
window.formatNamaSantriSuara = formatNamaUntukUcapan;
window.ejaNomorAntrean = formatNomorAntrean;
window.formatKalimatTujuan = function(tujuan) { return tujuan ? tujuan.trim() : 'Ruang Pemeriksaan'; };
window.playSynthesizerChime = function() {};
window.currentUtterance = null;
window.panggilAntrean = function(nomor, nama, tujuan) {
    window.antreanQueueManager.tambahPanggilan(nomor, nama, tujuan);
};

window.AntreanVoice = {
    panggil: window.panggilAntrean,
    panggilDenganSelesai: function(nomor, nama, tujuan, onComplete) {
        window.antreanQueueManager.tambahPanggilan(nomor, nama, tujuan, onComplete);
    },
    enable: function() {
        if ('speechSynthesis' in window) {
            try { window.speechSynthesis.resume(); } catch (_) {}
        }
    },
    isEnabled: function() { return true; },
    playDingdong: function() {
        if (window.antreanQueueManager && window.antreanQueueManager.audioBel) {
            window.antreanQueueManager.audioBel.currentTime = 0;
            window.antreanQueueManager.audioBel.play().catch(() => {});
        }
    }
};

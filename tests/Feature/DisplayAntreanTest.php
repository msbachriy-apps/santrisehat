<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DisplayAntreanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'AKTIF',
        ]);

        $this->santri = Santri::factory()->create([
            'nama' => 'Ahmad Fauzi',
            'status' => 'AKTIF',
        ]);
    }

    /**
     * Test public access to Display Antrean TV Screen.
     */
    public function test_display_antrean_screen_accessible(): void
    {
        $response1 = $this->get(route('display-antrean'));
        $response1->assertOk();
        $response1->assertSee('Display Antrean Monitor TV');
        $response1->assertSee('live-clock');

        $response2 = $this->get(route('antrean.display'));
        $response2->assertOk();
    }

    /**
     * Test display data feed endpoint returns JSON with queues.
     */
    public function test_display_data_feed_endpoint(): void
    {
        $response = $this->getJson(route('api.antrean.display-data'));
        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'active_call',
            'antrean_poli',
            'antrean_kasir',
            'antrean_apotek',
            'server_time',
            'server_date',
        ]);
        $response->assertJson([
            'status' => true,
        ]);
    }

    /**
     * Test calling patient updates cache and feed returns active call.
     */
    public function test_panggil_updates_active_call_in_cache_and_api(): void
    {
        $pendaftaran = Pendaftaran::create([
            'id_santri' => $this->santri->id_santri,
            'nomor_antrean' => 'A-005',
            'no_pendaftaran' => 'REG-' . now()->format('Ymd') . '-0005',
            'tanggal_daftar' => now()->toDateString(),
            'jam_daftar' => now()->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU',
            'created_by' => $this->user->id_user,
        ]);

        // 1. Staff calls patient
        $callResp = $this->actingAs($this->user)->postJson(route('pendaftaran.panggil', $pendaftaran->id_pendaftaran), [
            'tujuan' => 'Poli Umum',
        ]);

        $callResp->assertOk();
        $callResp->assertJsonFragment([
            'status' => true,
            'nomor_antrean' => 'A-005',
            'nama' => 'Ahmad Fauzi',
            'tujuan' => 'Poli Umum',
        ]);
        $this->assertNotEmpty($callResp->json('call_id'));

        // 2. Cache contains the active call
        $cachedCall = Cache::get('antrean_active_call');
        $this->assertNotNull($cachedCall);
        $this->assertEquals('A-005', $cachedCall['nomor_antrean']);
        $this->assertEquals('Ahmad Fauzi', $cachedCall['nama']);

        // 3. Display API reflects the active call
        $activeCallResp = $this->getJson(route('api.antrean.active-call'));
        $activeCallResp->assertOk();
        $activeCallResp->assertJson([
            'status' => true,
            'has_call' => true,
            'call' => [
                'nomor_antrean' => 'A-005',
                'nama' => 'Ahmad Fauzi',
                'tujuan' => 'Poli Umum',
            ],
        ]);
    }

    /**
     * Test sound assets and JavaScript voice helper file exist and are intact.
     */
    public function test_sound_assets_and_voice_helper_integrity(): void
    {
        $this->assertFileExists(public_path('audio/dingdong.mp3'));
        $this->assertFileExists(public_path('js/antrean-voice.js'));
        $this->assertFileExists(resource_path('js/antrean-voice.js'));

        $jsContent = file_get_contents(public_path('js/antrean-voice.js'));
        $this->assertStringContainsString('Nomor antrean,', $jsContent);
        $this->assertStringContainsString('Silakan menuju,', $jsContent);
        $this->assertStringContainsString('dingdong.mp3', $jsContent);
        $this->assertStringContainsString('rate = 0.9', $jsContent);
    }

    /**
     * Test orphan active call in cache is purged when underlying pendaftaran record is deleted/reset.
     */
    public function test_orphan_active_call_is_cleared_when_pendaftaran_deleted(): void
    {
        $pendaftaran = Pendaftaran::create([
            'id_santri' => $this->santri->id_santri,
            'nomor_antrean' => 'A-099',
            'no_pendaftaran' => 'REG-' . now()->format('Ymd') . '-0099',
            'tanggal_daftar' => now()->toDateString(),
            'jam_daftar' => now()->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU',
            'created_by' => $this->user->id_user,
        ]);

        $this->actingAs($this->user)->postJson(route('pendaftaran.panggil', $pendaftaran->id_pendaftaran));
        $this->assertNotNull(Cache::get('antrean_active_call'));

        // Simulasikan penghapusan/reset data
        $pendaftaran->delete();

        // Feed display harus membersihkan orphan cache dan mengembalikan active_call null
        $response = $this->getJson(route('api.antrean.display-data'));
        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'active_call' => null,
        ]);
        $this->assertNull(Cache::get('antrean_active_call'));
    }

    /**
     * Test resetOperationalData purges active call and updates reset timestamp.
     */
    public function test_reset_operational_data_clears_active_call_in_cache(): void
    {
        Cache::put('antrean_active_call', [
            'id_pendaftaran' => 12345,
            'nomor_antrean' => 'A-001',
            'nama' => 'Santri Test',
        ], 3600);

        $pengaturanService = app(\App\Services\PengaturanService::class);
        $pengaturanService->resetOperationalData();

        $this->assertNull(Cache::get('antrean_active_call'));
        $this->assertNotNull(Cache::get('antrean_display_reset_timestamp'));
    }

    /**
     * Test manual reset display API endpoint.
     */
    public function test_api_reset_display_endpoint(): void
    {
        Cache::put('antrean_active_call', [
            'id_pendaftaran' => 999,
            'nomor_antrean' => 'A-010',
            'nama' => 'Santri Panggilan',
        ], 3600);

        $response = $this->postJson(route('api.antrean.reset-display'));
        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'message' => 'Layar display antrean berhasil direset.',
        ]);

        $this->assertNull(Cache::get('antrean_active_call'));
        $this->assertNotNull(Cache::get('antrean_display_reset_timestamp'));
    }

    /**
     * Test antrean TTS audio stream endpoint returns 200 with audio/mpeg or 400 when empty.
     */
    public function test_antrean_tts_audio_endpoint(): void
    {
        $responseBad = $this->get(route('api.antrean.tts'));
        $this->assertEquals(400, $responseBad->getStatusCode());

        $responseGood = $this->get(route('api.antrean.tts', [
            'text' => 'Nomor antrean A 0 0 5, Abdul, dipersilakan menuju ke Poli Umum.',
        ]));
        $this->assertContains($responseGood->getStatusCode(), [200, 503]);
        if ($responseGood->getStatusCode() === 200) {
            $this->assertStringContainsString('audio/mpeg', (string) $responseGood->headers->get('Content-Type'));
        }
    }

    /**
     * Test antrean yang lebih dari 24 jam otomatis direset / dibatalkan dan tidak muncul di list TV.
     */
    public function test_antrean_lebih_dari_24_jam_otomatis_direset_dan_tidak_muncul_di_tv(): void
    {
        $now = \Carbon\Carbon::now('Asia/Jakarta');
        $twentyFiveHoursAgo = $now->copy()->subHours(25);

        // Antrean basi > 24 jam yang lalu
        $pendaftaranBasi = Pendaftaran::create([
            'id_santri' => $this->santri->id_santri,
            'nomor_antrean' => 'A-099',
            'no_pendaftaran' => 'REG-' . $twentyFiveHoursAgo->format('Ymd') . '-0099',
            'tanggal_daftar' => $twentyFiveHoursAgo->toDateString(),
            'jam_daftar' => $twentyFiveHoursAgo->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU',
            'created_at' => $twentyFiveHoursAgo,
            'updated_at' => $twentyFiveHoursAgo,
        ]);

        // Antrean aktif baru hari ini
        $pendaftaranHariIni = Pendaftaran::create([
            'id_santri' => $this->santri->id_santri,
            'nomor_antrean' => 'A-001',
            'no_pendaftaran' => 'REG-' . $now->format('Ymd') . '-0001',
            'tanggal_daftar' => $now->toDateString(),
            'jam_daftar' => $now->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Panggil endpoint feed display antrean TV
        $response = $this->getJson(route('api.antrean.display-data'));
        $response->assertOk();

        $dataPoli = $response->json('antrean_poli');
        $nomorList = collect($dataPoli)->pluck('nomor')->all();

        // Antrean > 24 jam tidak boleh ada di feed TV
        $this->assertNotContains('A-099', $nomorList);
        // Antrean hari ini harus ada
        $this->assertContains('A-001', $nomorList);

        // Database harus sudah mengubah status antrean > 24 jam menjadi BATAL_KEDALUWARSA
        $this->assertDatabaseHas('pendaftaran', [
            'id_pendaftaran' => $pendaftaranBasi->id_pendaftaran,
            'status' => 'BATAL_KEDALUWARSA',
        ]);

        // Verifikasi pemanggilan bersihkanAntreanKedaluwarsa langsung berjalan aman
        $affected = Pendaftaran::bersihkanAntreanKedaluwarsa();
        $this->assertIsInt($affected);
    }

    /**
     * Test display shows dash (-) when no doctor or nurse is logged in.
     */
    public function test_display_antrean_shows_dash_when_no_medical_staff_logged_in(): void
    {
        // Pastikan tabel sessions kosong dari user dokter/perawat
        \Illuminate\Support\Facades\DB::table('sessions')->truncate();

        $responseView = $this->get(route('display-antrean'));
        $responseView->assertOk();
        $responseView->assertSee('hero-dokter-jaga');

        $responseFeed = $this->getJson(route('api.antrean.display-data'));
        $responseFeed->assertOk();
        $this->assertNull($responseFeed->json('dokter_jaga'));
    }

    /**
     * Test display shows logged-in doctor or nurse name when active session exists.
     */
    public function test_display_antrean_shows_logged_in_doctor_name(): void
    {
        $dokter = User::factory()->create([
            'nama_lengkap' => 'dr. Sarah Wijaya, Sp.A',
            'role' => 'DOKTER',
            'status' => 'AKTIF',
        ]);

        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'session_test_dokter_123',
            'user_id' => $dokter->id_user,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit Browser',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);

        $responseFeed = $this->getJson(route('api.antrean.display-data'));
        $responseFeed->assertOk();
        $this->assertEquals('dr. Sarah Wijaya, Sp.A', $responseFeed->json('dokter_jaga.nama'));

        $responseView = $this->get(route('display-antrean'));
        $responseView->assertOk();
        $responseView->assertSee('dr. Sarah Wijaya, Sp.A');
    }

    /**
     * Test pembayaran tidak muncul langsung setelah daftar sebelum selesai periksa dokter.
     */
    public function test_pembayaran_tidak_muncul_langsung_setelah_daftar(): void
    {
        $now = now('Asia/Jakarta');

        // 1. Santri baru saja mendaftar (status masih MENUNGGU)
        $pendaftaran = Pendaftaran::create([
            'id_santri' => $this->santri->id_santri,
            'nomor_antrean' => 'A-010',
            'no_pendaftaran' => 'REG-' . $now->format('Ymd') . '-0010',
            'tanggal_daftar' => $now->toDateString(),
            'jam_daftar' => $now->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU',
            'created_by' => $this->user->id_user,
        ]);

        \App\Models\Pembayaran::create([
            'no_pembayaran' => 'PAY-' . $now->format('Ymd') . '-0010',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'grand_total' => 3000.00,
            'total_bayar' => 3000.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->user->id_user,
        ]);

        // Antrean kasir tidak boleh memuat santri yang masih MENUNGGU pemeriksaan dokter
        $feed1 = $this->getJson(route('api.antrean.display-data'));
        $feed1->assertOk();
        $kasirNomorList = collect($feed1->json('antrean_kasir'))->pluck('nomor')->all();
        $this->assertNotContains('A-010', $kasirNomorList);

        // 2. Sekarang dokter menyelesaikan pemeriksaan (status pendaftaran jadi SELESAI_PEMERIKSAAN)
        $pendaftaran->update(['status' => 'SELESAI_PEMERIKSAAN']);

        // Sekarang santri sudah berhak masuk ke antrean kasir
        $feed2 = $this->getJson(route('api.antrean.display-data'));
        $feed2->assertOk();
        $kasirNomorList2 = collect($feed2->json('antrean_kasir'))->pluck('nomor')->all();
        $this->assertContains('A-010', $kasirNomorList2);
    }
}


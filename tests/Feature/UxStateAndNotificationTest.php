<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UxStateAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'AKTIF',
        ]);
    }

    public function test_flash_notification_renders_success_toast(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['success' => 'Operasi data berhasil dilakukan'])
            ->get(route('santri.index'));

        $response->assertStatus(200);
        $response->assertSee('data-toast="success"', false);
        $response->assertSee('Berhasil');
        $response->assertSee('Operasi data berhasil dilakukan');
        $response->assertSee('bg-emerald-600', false);
    }

    public function test_flash_notification_renders_error_toast(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['error' => 'Terjadi kegagalan saat menyimpan data'])
            ->get(route('santri.index'));

        $response->assertStatus(200);
        $response->assertSee('data-toast="error"', false);
        $response->assertSee('Gagal:');
        $response->assertSee('Terjadi kegagalan saat menyimpan data');
        $response->assertSee('bg-rose-600', false);
    }

    public function test_flash_notification_renders_validation_errors(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('santri.store'), [
                // Empty required fields
            ]);

        $response->assertSessionHasErrors(['nama', 'jenis_kelamin']);

        // Follow redirect back to check error toast rendering
        $redirectResponse = $this->actingAs($this->admin)
            ->get(route('santri.index'));

        $redirectResponse->assertStatus(200);
        $redirectResponse->assertSee('id="global-toast-container"', false);
    }

    public function test_master_santri_submission_redirects_with_success_toast(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('santri.store'), [
                'nama' => 'Ahmad Dahlan Test',
                'nis' => '998811',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '2008-01-01',
                'asrama' => 'Al-Falah',
                'kamar' => 'Kamar 10',
                'kelas' => '10A',
                'wali' => 'Bapak Dahlan',
                'no_hp' => '081234567890',
            ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success');

        $followResponse = $this->actingAs($this->admin)->get(route('santri.index'));
        $followResponse->assertStatus(200);
        $followResponse->assertSee('data-toast="success"', false);
        $followResponse->assertSee('Berhasil');
        $followResponse->assertSee('Ahmad Dahlan Test');
    }

    public function test_global_button_loading_script_and_css_spinner_are_present(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.index'));

        $response->assertStatus(200);
        // Verify pure CSS spinner class
        $response->assertSee('animate-spin', false);
        $response->assertSee('border-current', false);
        // Verify key loading messages
        $response->assertSee('Menyimpan...', false);
        $response->assertSee('Memperbarui...', false);
        $response->assertSee('Mengunggah data...', false);
        $response->assertSee('Memproses...', false);
        // Verify helpers are defined
        $response->assertSee('setButtonLoading', false);
        $response->assertSee('resetButtonLoading', false);
        $response->assertSee('showToast', false);
        $response->assertSee('Panggilan Antrean:', false);
    }
}

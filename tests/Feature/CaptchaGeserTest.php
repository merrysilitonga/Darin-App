<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Verifikasi "geser kepingan ke tempatnya" di login & daftar.
 */
class CaptchaGeserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.captcha_geser.enabled' => true]);
    }

    /** Buka halaman agar tantangan dibuat, lalu ambil posisi X dari session. */
    private function targetX(string $halaman, string $formulir): int
    {
        $this->get(route($halaman))->assertOk();

        return (int) session('captcha_geser.' . $formulir)['x'];
    }

    private function akun(): User
    {
        return User::factory()->create([
            'role' => 'mentor',
            'email' => 'mentor@esdm.go.id',
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_halaman_login_dan_daftar_menampilkan_verifikasi(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Verifikasi Keamanan')
            ->assertSee('Geser kepingan ke tempatnya')
            ->assertSee('name="captcha_x"', false)
            ->assertDontSee('captcha-canvas', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="captcha_x"', false);
    }

    public function test_posisi_target_tidak_dikirim_ke_halaman(): void
    {
        $respon = $this->get(route('login'));
        $x = (int) session('captcha_geser.login')['x'];

        $respon->assertDontSee('data-target="' . $x . '"', false);
        $this->assertStringNotContainsString('target_x', $respon->getContent());
    }

    public function test_login_berhasil_jika_kepingan_tepat(): void
    {
        $this->akun();
        $x = $this->targetX('login', 'login');

        $this->post(route('login'), [
            'email' => 'mentor@esdm.go.id',
            'password' => 'rahasia123',
            'captcha_x' => $x + 3,
        ])->assertRedirect(route('mentor.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_ditolak_jika_kepingan_meleset_atau_kosong(): void
    {
        $this->akun();
        $x = $this->targetX('login', 'login');

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'mentor@esdm.go.id',
                'password' => 'rahasia123',
                'captcha_x' => $x + 40,
            ])
            ->assertSessionHasErrors('captcha_x');

        $this->assertGuest();

        $this->targetX('login', 'login');

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'mentor@esdm.go.id',
                'password' => 'rahasia123',
            ])
            ->assertSessionHasErrors('captcha_x');

        $this->assertGuest();
    }

    public function test_jawaban_hanya_berlaku_sekali(): void
    {
        $this->akun();
        $x = $this->targetX('login', 'login');

        $this->post(route('login'), [
            'email' => 'mentor@esdm.go.id',
            'password' => 'salah-password',
            'captcha_x' => $x,
        ])->assertSessionHasErrors('email');

        // Dikirim ulang tanpa membuka halaman lagi: tantangan sudah dipakai.
        $this->post(route('login'), [
            'email' => 'mentor@esdm.go.id',
            'password' => 'rahasia123',
            'captcha_x' => $x,
        ])->assertSessionHasErrors('captcha_x');

        $this->assertGuest();
    }

    public function test_daftar_ditolak_tanpa_verifikasi(): void
    {
        $this->targetX('register', 'register');

        $this->from(route('register'))
            ->post(route('register'), [
                'role' => 'magang',
                'name' => 'Bot Pendaftar',
                'email' => 'bot@spam.test',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'domicile' => 'Jakarta',
                'captcha_x' => 0,
            ])
            ->assertSessionHasErrors('captcha_x');

        $this->assertDatabaseMissing('users', ['email' => 'bot@spam.test']);
    }

    public function test_daftar_berhasil_dengan_verifikasi_tepat(): void
    {
        $x = $this->targetX('register', 'register');

        $this->post(route('register'), [
            'role' => 'magang',
            'name' => 'Peserta Asli',
            'email' => 'asli@kampus.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'domicile' => 'Jakarta',
            'captcha_x' => $x - 2,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'asli@kampus.ac.id', 'approval_status' => 'Menunggu']);
    }

    public function test_periksa_langsung_lalu_login_tanpa_captcha_x(): void
    {
        $this->akun();
        $x = $this->targetX('login', 'login');

        $this->postJson(route('captcha-geser.periksa', 'login'), ['x' => $x + 2])
            ->assertOk()
            ->assertJson(['lolos' => true]);

        // Form dikirim otomatis setelah lolos.
        $this->post(route('login'), [
            'email' => 'mentor@esdm.go.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('mentor.dashboard'));
    }

    public function test_periksa_salah_tiga_kali_tantangan_hangus(): void
    {
        $x = $this->targetX('login', 'login');

        foreach (range(1, 3) as $i) {
            $this->postJson(route('captcha-geser.periksa', 'login'), ['x' => $x + 50])
                ->assertJson(['lolos' => false]);
        }

        // Jawaban benar pun ditolak karena tantangan sudah hangus.
        $this->postJson(route('captcha-geser.periksa', 'login'), ['x' => $x])
            ->assertJson(['lolos' => false]);
    }

    public function test_gambar_baru_tidak_membocorkan_posisi(): void
    {
        $this->get(route('login'));

        $respon = $this->getJson(route('captcha-geser.baru', 'login'))
            ->assertOk()
            ->assertJsonStructure(['latar', 'isi', 'y']);

        $this->assertArrayNotHasKey('x', $respon->json());
        $this->assertNotNull(session('captcha_geser.login')['x']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Password kuat wajib di halaman Daftar & Reset Password (Lupa Password).
 */
class PasswordKuatTest extends TestCase
{
    use RefreshDatabase;

    private function daftar(string $password): \Illuminate\Testing\TestResponse
    {
        return $this->from(route('register'))->post(route('register'), [
            'role' => 'magang',
            'name' => 'Calon',
            'email' => 'calon@kampus.ac.id',
            'password' => $password,
            'password_confirmation' => $password,
            'domicile' => 'Bekasi',
        ]);
    }

    public function test_daftar_menolak_password_lemah(): void
    {
        foreach (['rahasia123', 'RAHASIA123!', 'Rahasiaku!', 'Rahasia123'] as $lemah) {
            $this->daftar($lemah)->assertSessionHasErrors('password');
        }

        $this->assertDatabaseMissing('users', ['email' => 'calon@kampus.ac.id']);
    }

    public function test_daftar_menerima_password_kuat(): void
    {
        $this->daftar('Magang#2026')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'calon@kampus.ac.id']);
    }

    public function test_halaman_daftar_punya_petunjuk_dan_ikon_mata(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('berisi huruf besar, huruf kecil, angka, dan simbol')
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('data-toggle-password="password_confirmation"', false);
    }

    public function test_reset_password_juga_wajib_password_kuat(): void
    {
        $user = User::factory()->create(['email' => 'mhs@kampus.ac.id', 'password' => Hash::make('Lama#2026')]);
        $token = Password::createToken($user);

        $this->from(route('password.reset', $token))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => 'mhs@kampus.ac.id',
                'password' => 'lemah1234',
                'password_confirmation' => 'lemah1234',
            ])
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'mhs@kampus.ac.id',
            'password' => 'Baru#2026',
            'password_confirmation' => 'Baru#2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Baru#2026', $user->fresh()->password));
    }
}

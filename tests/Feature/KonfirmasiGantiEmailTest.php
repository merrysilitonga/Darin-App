<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Mengganti email di Profil wajib konfirmasi password saat ini.
 */
class KonfirmasiGantiEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'mentor',
            'email' => 'mentor@esdm.go.id',
            'password' => Hash::make('passwordlama1'),
        ]);
    }

    public function test_ganti_email_wajib_password_saat_ini(): void
    {
        $this->actingAs($this->user)
            ->from(route('profil'))
            ->put(route('profil.update'), [
                'name' => $this->user->name,
                'email' => 'baru@esdm.go.id',
            ])
            ->assertSessionHasErrors('konfirmasi_password');

        $this->assertSame('mentor@esdm.go.id', $this->user->fresh()->email);

        $this->actingAs($this->user)
            ->from(route('profil'))
            ->put(route('profil.update'), [
                'name' => $this->user->name,
                'email' => 'baru@esdm.go.id',
                'konfirmasi_password' => 'salah',
            ])
            ->assertSessionHasErrors('konfirmasi_password');

        $this->actingAs($this->user)
            ->from(route('profil'))
            ->put(route('profil.update'), [
                'name' => $this->user->name,
                'email' => 'baru@esdm.go.id',
                'konfirmasi_password' => 'passwordlama1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('baru@esdm.go.id', $this->user->fresh()->email);
    }

    public function test_ubah_data_lain_tanpa_ganti_email_tidak_perlu_password(): void
    {
        $this->actingAs($this->user)
            ->from(route('profil'))
            ->put(route('profil.update'), [
                'name' => 'Nama Baru',
                'email' => 'mentor@esdm.go.id',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $this->user->fresh()->name);
    }
}

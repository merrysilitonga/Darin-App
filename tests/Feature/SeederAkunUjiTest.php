<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Akun uji (password123) tidak boleh dibuat di server produksi.
 */
class SeederAkunUjiTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_uji_dibuat_di_lokal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@darin.test']);
    }

    public function test_akun_uji_tidak_dibuat_di_produksi(): void
    {
        $this->app['env'] = 'production';

        // Dipanggil langsung: db:seed di produksi meminta konfirmasi interaktif.
        (new DatabaseSeeder())->run();

        $this->assertSame(0, User::where('email', 'like', '%@darin.test')->count());
        $this->assertDatabaseHas('divisions', ['name' => 'Teknologi Informasi']);
    }
}

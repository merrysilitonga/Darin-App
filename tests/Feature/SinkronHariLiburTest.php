<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use App\Services\SinkronHariLibur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\DataAbsensi;
use Tests\TestCase;

/**
 * Hari libur nasional & cuti bersama diambil otomatis dari internet.
 */
class SinkronHariLiburTest extends TestCase
{
    use RefreshDatabase;
    use DataAbsensi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setWaktuWib('2026-12-09 09:00:00');
        config(['services.hari_libur.url' => 'https://contoh-api.test/api', 'services.hari_libur.otomatis' => true]);
    }

    private function apiPalsu(): void
    {
        Http::fake([
            'contoh-api.test/*' => function ($request) {
                if ($request['year'] == 2026) {
                    return Http::response([
                        ['name' => 'Hari Raya Natal', 'date' => '2026-12-25', 'is_national_holiday' => true],   // Jumat
                        ['name' => 'Cuti Bersama Natal', 'date' => '2026-12-24', 'is_national_holiday' => false], // Kamis
                        ['name' => 'Hari Belanja Online Nasional', 'date' => '2026-12-14', 'is_national_holiday' => false],
                        ['name' => 'Libur di hari Minggu', 'date' => '2026-12-27', 'is_national_holiday' => true],
                    ]);
                }

                return Http::response([], 404);
            },
        ]);
    }

    public function test_libur_nasional_dan_cuti_bersama_tersimpan_otomatis(): void
    {
        $this->apiPalsu();

        $hasil = app(SinkronHariLibur::class)->jalankan();

        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(2, $hasil['ditambah']);
        $this->assertNotNull(Holiday::activeOn('2026-12-25'));
        $this->assertNotNull(Holiday::activeOn('2026-12-24'));
        $this->assertNull(Holiday::activeOn('2026-12-14'), 'Harbolnas bukan libur');
        $this->assertNull(Holiday::activeOn('2026-12-27'), 'Minggu sudah otomatis libur');
    }

    public function test_tanggal_yang_sudah_ada_tidak_diubah_dan_tidak_dobel(): void
    {
        $this->apiPalsu();
        Holiday::create(['date' => '2026-12-25', 'name' => 'Natal (manual)', 'type' => 'Nasional', 'is_active' => false]);

        app(SinkronHariLibur::class)->jalankan();
        app(SinkronHariLibur::class)->jalankan();

        $this->assertSame(1, Holiday::whereDate('date', '2026-12-25')->count());
        $this->assertFalse(Holiday::whereDate('date', '2026-12-25')->first()->is_active);
        $this->assertSame(1, Holiday::whereDate('date', '2026-12-24')->count());
    }

    public function test_api_mati_tidak_merusak_aplikasi(): void
    {
        Http::fake(['contoh-api.test/*' => Http::response('error', 500)]);

        $hasil = app(SinkronHariLibur::class)->jalankan();

        $this->assertFalse($hasil['berhasil']);
        $this->assertSame(0, Holiday::count());
    }

    public function test_admin_tombol_perbarui_dan_hapus_libur_otomatis_menjadi_nonaktif(): void
    {
        $this->apiPalsu();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.holidays'))
            ->assertOk()
            ->assertSee('diambil otomatis dari internet')
            ->assertSee('Perbarui Sekarang');

        $this->actingAs($admin)
            ->from(route('admin.holidays'))
            ->post(route('admin.holidays.sinkron'))
            ->assertSessionHas('success');

        $natal = Holiday::whereDate('date', '2026-12-25')->firstOrFail();

        $this->actingAs($admin)->delete(route('admin.holidays.destroy', $natal->id));

        $this->assertDatabaseHas('holidays', ['id' => $natal->id, 'is_active' => false]);
    }

    public function test_perintah_artisan(): void
    {
        $this->apiPalsu();

        $this->artisan('darin:sinkron-libur')
            ->expectsOutputToContain('2 tanggal libur baru')
            ->assertExitCode(0);
    }
}

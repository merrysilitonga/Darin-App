<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DataAbsensi;
use Tests\TestCase;

/**
 * Entri yang ditolak Mentor bisa direvisi & dikirim ulang walau entri lain
 * di bulan yang sama sudah disetujui. Entri yang disetujui tetap terkunci.
 */
class LogbookRevisiDitolakTest extends TestCase
{
    use RefreshDatabase;
    use DataAbsensi;

    private User $magang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aturJadwalKerja();
        $this->setWaktuWib('2026-11-20 09:00:00');
        $this->magang = $this->buatMagang();
    }

    private function entri(string $tanggal, string $status): Logbook
    {
        return Logbook::create([
            'user_id' => $this->magang->id,
            'date' => $tanggal,
            'topic' => 'Topik ' . $tanggal,
            'description' => 'Deskripsi ' . $tanggal,
            'status' => $status,
        ]);
    }

    private function absen(string $tanggal): void
    {
        Attendance::create([
            'user_id' => $this->magang->id,
            'date' => $tanggal,
            'clock_in' => '08:00:00',
            'status' => 'Hadir',
        ]);
    }

    public function test_campuran_disetujui_dan_ditolak_tampil_perlu_revisi_dan_bisa_dikirim(): void
    {
        $this->entri('2026-11-02', 'Disetujui');
        $this->entri('2026-11-03', 'Ditolak');

        $this->actingAs($this->magang)
            ->get(route('logbook', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('yang ditolak Mentor')
            ->assertSee('Kirim untuk Approval');
    }

    public function test_entri_ditolak_bisa_diedit_lalu_dikirim_ulang(): void
    {
        $disetujui = $this->entri('2026-11-02', 'Disetujui');
        $ditolak = $this->entri('2026-11-03', 'Ditolak');
        $this->absen('2026-11-03');

        $this->actingAs($this->magang)
            ->from(route('logbook', ['bulan' => '2026-11']))
            ->put(route('logbook.update', $ditolak->id), [
                'bulan' => '2026-11',
                'date' => '2026-11-03',
                'description' => 'Deskripsi sudah diperbaiki',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $this->assertSame('Deskripsi sudah diperbaiki', $ditolak->fresh()->description);

        $this->actingAs($this->magang)
            ->from(route('logbook', ['bulan' => '2026-11']))
            ->post(route('logbook.submit-month'), ['bulan' => '2026-11'])
            ->assertSessionHas('success');

        $this->assertSame('Menunggu', $ditolak->fresh()->status);
        $this->assertSame('Disetujui', $disetujui->fresh()->status);
    }

    public function test_entri_disetujui_tetap_terkunci(): void
    {
        $disetujui = $this->entri('2026-11-02', 'Disetujui');
        $this->entri('2026-11-03', 'Ditolak');

        $this->actingAs($this->magang)
            ->from(route('logbook', ['bulan' => '2026-11']))
            ->put(route('logbook.update', $disetujui->id), [
                'bulan' => '2026-11',
                'date' => '2026-11-02',
                'description' => 'Coba ubah',
            ])
            ->assertSessionHas('error');

        $this->assertSame('Deskripsi 2026-11-02', $disetujui->fresh()->description);
    }

    public function test_bulan_disetujui_masih_bisa_tambah_entri_tanggal_lain(): void
    {
        $this->entri('2026-11-02', 'Disetujui');
        $this->absen('2026-11-04');

        $this->actingAs($this->magang)
            ->from(route('logbook', ['bulan' => '2026-11']))
            ->post(route('logbook.store'), [
                'bulan' => '2026-11',
                'date' => '2026-11-04',
                'description' => 'Kegiatan tanggal 4',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('logbooks', [
            'user_id' => $this->magang->id,
            'description' => 'Kegiatan tanggal 4',
            'status' => 'Draft',
        ]);
    }

    public function test_bulan_tetap_terkunci_selama_ada_yang_menunggu(): void
    {
        $this->entri('2026-11-02', 'Menunggu');
        $this->absen('2026-11-04');

        $this->actingAs($this->magang)
            ->from(route('logbook', ['bulan' => '2026-11']))
            ->post(route('logbook.store'), [
                'bulan' => '2026-11',
                'date' => '2026-11-04',
                'description' => 'Tidak boleh masuk',
            ])
            ->assertSessionHasErrors('date');
    }
}

<?php

namespace Tests\Feature;

use App\Filament\Resources\HasilUjians\Pages\ViewHasilUjian;
use App\Filament\Resources\Ujians\Pages\PengawasanUjian;
use App\Livewire\ExamRunner;
use App\Livewire\Pengawas\PortalPengawas;
use App\Models\BankSoal;
use App\Models\JadwalRuang;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\RuangUjian;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\UjianSesi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PengawasTandaiCurangTest extends TestCase
{
    use RefreshDatabase;

    private function setupExamScenario(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['name' => 'Pak Pengawas', 'role' => 'guru', 'is_active' => true]);

        $ruang = RuangUjian::create(['nama_ruang' => 'Lab CBT 1', 'kode_ruang' => 'LAB-1', 'kapasitas' => 30, 'is_active' => true]);
        $kelas = Kelas::create(['nama_kelas' => 'XII RPL 1', 'tingkat' => 'XII', 'is_active' => true]);
        $mapel = Mapel::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'tingkat' => 'XII']);

        $bank = BankSoal::create([
            'user_id' => $admin->id,
            'mapel_id' => $mapel->id,
            'judul' => 'Bank MTK XII',
            'kode_bank' => 'BS-MTK-XII',
            'durasi_menit' => 60,
            'is_active' => true,
        ]);
        Soal::create([
            'bank_soal_id' => $bank->id,
            'nomor_urut' => 1,
            'tipe_soal' => 'pilihan_ganda',
            'pertanyaan' => '2 + 2 = ?',
            'bobot_nilai' => 100,
        ]);

        $ujian = Ujian::create([
            'nama_ujian' => 'SAS Matematika XII',
            'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            'mapel_id' => $mapel->id,
            'bank_soal_id' => $bank->id,
            'guru_id' => $admin->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '07:00:00',
            'waktu_selesai' => '23:59:00',
            'durasi_menit' => 60,
            'status' => 'ONGOING',
        ]);
        $ujian->kelas()->attach($kelas->id);

        $jadwalRuang = JadwalRuang::create([
            'ruang_ujian_id' => $ruang->id,
            'ujian_id' => $ujian->id,
            'pengawas_id' => $guru->id,
            'tanggal' => now()->toDateString(),
            'sesi_ke' => 1,
            'waktu_mulai' => '07:00:00',
            'waktu_selesai' => '23:59:00',
            'status' => 'ONGOING',
        ]);

        $siswaUser = User::factory()->create(['name' => 'Andi Curang', 'role' => 'siswa', 'is_active' => true]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'kelas_id' => $kelas->id,
            'ruang_ujian_id' => $ruang->id,
            'nama' => 'Andi Curang',
            'nis' => '2409001',
            'is_active' => true,
        ]);

        $peserta = UjianPeserta::create([
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswa->id,
            'user_id' => $siswaUser->id,
            'status' => 'SEDANG_MENGERJAKAN',
        ]);

        $sesi = UjianSesi::create([
            'ujian_id' => $ujian->id,
            'jadwal_ruang_id' => $jadwalRuang->id,
            'ruang_ujian_id' => $ruang->id,
            'bank_soal_id' => $bank->id,
            'user_id' => $siswaUser->id,
            'nama_peserta' => $siswa->nama,
            'nomor_peserta' => $siswa->nis,
            'token_sesi' => 'SESICURANG01',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addMinutes(60),
            'durasi_menit' => 60,
            'status' => 'mengerjakan',
        ]);
        $peserta->update(['ujian_sesi_id' => $sesi->id]);

        return compact('admin', 'guru', 'ruang', 'kelas', 'mapel', 'bank', 'ujian', 'jadwalRuang', 'siswaUser', 'siswa', 'peserta', 'sesi');
    }

    public function test_guru_pengawas_dapat_menandai_siswa_curang_dan_mengunci_sesi_di_portal_pengawas(): void
    {
        $data = $this->setupExamScenario();

        $this->actingAs($data['guru']);

        $portal = Livewire::test(PortalPengawas::class)
            ->call('pilihJadwalRuang', $data['jadwalRuang']->id)
            ->assertSee('Tandai Curang')
            ->call('bukaModalCurang', $data['peserta']->id)
            ->set('curangCatatan', 'Membawa / menggunakan HP saat ujian')
            ->set('curangKunciSesi', true)
            ->call('simpanTandaiCurang')
            ->assertHasNoErrors();

        $freshPeserta = $data['peserta']->fresh();
        $freshSesi = $data['sesi']->fresh();

        $this->assertTrue($freshPeserta->is_curang);
        $this->assertEquals('Membawa / menggunakan HP saat ujian', $freshPeserta->catatan_curang);
        $this->assertEquals($data['guru']->id, $freshPeserta->ditandai_curang_by);
        $this->assertNotNull($freshPeserta->ditandai_curang_at);
        $this->assertTrue($freshSesi->isTerblokirPelanggaran());

        // Portal Pengawas menampilkan indikator curang & filter Pelanggaran / Curang
        $portal->assertSee('TERINDIKASI CURANG')
            ->assertSee('Membawa / menggunakan HP saat ujian')
            ->set('filterStatus', 'PELANGGARAN')
            ->assertSee('Andi Curang');

        // Saat modal BAP dibuka, catatan BAP otomatis memuat ringkasan siswa yang ditandai curang
        $portal->call('bukaModalBap', $data['jadwalRuang']->id);
        $this->assertStringContainsString('Andi Curang', $portal->get('bapForm.catatan'));
        $this->assertStringContainsString('Membawa / menggunakan HP saat ujian', $portal->get('bapForm.catatan'));

        // ExamRunner siswa mendeteksi status terkunci saat polling cekStatusSesiServer
        $this->actingAs($data['siswaUser']);
        $runner = Livewire::test(ExamRunner::class, ['token_sesi' => $data['sesi']->token_sesi]);
        $runner->call('cekStatusSesiServer')
            ->assertReturned(function ($res) use ($freshSesi) {
                return is_array($res)
                    && ($res['finished'] ?? null) === false
                    && ($res['locked'] ?? null) === true
                    && ($res['count'] ?? null) === UjianSesi::MAX_VIOLATION_LOCK
                    && ($res['end_timestamp'] ?? null) === $freshSesi->waktu_selesai?->timestamp
                    && isset($res['remaining_seconds'], $res['min_submit_remaining'], $res['total_duration_seconds']);
            });
        $this->assertTrue($runner->get('showViolationModal'));
        $this->assertGreaterThanOrEqual(UjianSesi::MAX_VIOLATION_LOCK, $runner->get('violationCount'));
    }

    public function test_pengawas_dapat_membatalkan_tanda_curang_dan_admin_dapat_menandai_di_pengawasan_ujian(): void
    {
        $data = $this->setupExamScenario();

        // 1. Admin menandai curang dari halaman Filament PengawasanUjian (tanpa kunci sesi)
        $this->actingAs($data['admin']);
        Livewire::test(PengawasanUjian::class, ['record' => $data['ujian']->id])
            ->call('bukaModalCurang', $data['peserta']->id)
            ->set('curangCatatan', 'Membuka catatan / contekan')
            ->set('curangKunciSesi', false)
            ->call('simpanTandaiCurang')
            ->assertHasNoErrors()
            ->assertSee('Membuka catatan / contekan')
            ->set('filterStatus', 'PELANGGARAN')
            ->assertSee('Andi Curang');

        $this->assertTrue($data['peserta']->fresh()->is_curang);
        $this->assertFalse($data['sesi']->fresh()->isTerblokirPelanggaran());

        // Berita Acara Ujian & ViewHasilUjian menampilkan catatan curang
        $this->get(route('hasil-ujian.berita-acara', $data['ujian']->id))
            ->assertStatus(200)
            ->assertSee('Ditandai Curang: Membuka catatan / contekan');

        Livewire::test(ViewHasilUjian::class, ['record' => $data['ujian']->id])
            ->assertSee('Membuka catatan / contekan');

        // 2. Guru pengawas membatalkan tanda curang dari PortalPengawas
        $this->actingAs($data['guru']);
        Livewire::test(PortalPengawas::class)
            ->call('pilihJadwalRuang', $data['jadwalRuang']->id)
            ->call('bukaModalCurang', $data['peserta']->id)
            ->call('batalkanTandaiCurang');

        $freshPeserta = $data['peserta']->fresh();
        $this->assertFalse($freshPeserta->is_curang);
        $this->assertNull($freshPeserta->catatan_curang);
        $this->assertNull($freshPeserta->ditandai_curang_by);
    }
}

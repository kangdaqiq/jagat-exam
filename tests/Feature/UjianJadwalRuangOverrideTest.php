<?php

namespace Tests\Feature;

use App\Filament\Resources\Ujians\Pages\CreateUjian;
use App\Livewire\Siswa\PortalUjian;
use App\Models\BankSoal;
use App\Models\JadwalRuang;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\RuangUjian;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianSesi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UjianJadwalRuangOverrideTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createBaseSetup(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama_kelas' => 'XI TKJ 1', 'tingkat' => '11', 'is_active' => true]);
        $ruang = RuangUjian::create(['nama_ruang' => 'Lab 1', 'kode_ruang' => 'LAB-1', 'kapasitas' => 30, 'is_active' => true]);

        $siswaUser = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'kelas_id' => $kelas->id,
            'ruang_ujian_id' => $ruang->id,
            'nis' => '2026001',
            'nama' => 'Siswa Uji',
            'is_active' => true,
        ]);

        $mapel = Mapel::create(['nama_mapel' => 'Bahasa Indonesia', 'kode_mapel' => 'BIN', 'tingkat' => '11']);
        $bankSoal = BankSoal::create([
            'user_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'judul' => 'Bank Soal BIN XI',
            'kode_bank' => 'BS-BIN-XI',
            'durasi_menit' => 90,
            'is_active' => true,
        ]);
        Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'nomor_urut' => 1,
            'tipe_soal' => 'pilihan_ganda',
            'pertanyaan' => 'Ibu kota Indonesia?',
            'bobot_nilai' => 100,
        ]);

        return compact('admin', 'guru', 'kelas', 'ruang', 'siswaUser', 'siswa', 'mapel', 'bankSoal');
    }

    public function test_sas_dan_sts_dapat_disimpan_tanpa_tanggal_dan_jam_di_form_ujian(): void
    {
        $setup = $this->createBaseSetup();
        $this->actingAs($setup['admin']);

        Livewire::test(CreateUjian::class)
            ->fillForm([
                'nama_ujian' => 'SAS Bahasa Indonesia XI',
                'mapel_id' => $setup['mapel']->id,
                'bank_soal_id' => $setup['bankSoal']->id,
                'kelas' => [$setup['kelas']->id],
                'guru_id' => $setup['guru']->id,
                'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            ])
            ->assertSet('data.tanggal', null)
            ->assertSet('data.waktu_mulai', null)
            ->assertSet('data.waktu_selesai', null)
            ->call('create')
            ->assertHasNoFormErrors();

        $sas = Ujian::where('nama_ujian', 'SAS Bahasa Indonesia XI')->first();
        $this->assertNotNull($sas);
        $this->assertNull($sas->tanggal);
        $this->assertNull($sas->waktu_mulai);
        $this->assertNull($sas->waktu_selesai);

        Livewire::test(CreateUjian::class)
            ->fillForm([
                'nama_ujian' => 'STS Bahasa Indonesia XI',
                'mapel_id' => $setup['mapel']->id,
                'bank_soal_id' => $setup['bankSoal']->id,
                'kelas' => [$setup['kelas']->id],
                'guru_id' => $setup['guru']->id,
                'tipe_ujian' => Ujian::TIPE_TENGAH_SEMESTER,
            ])
            ->assertSet('data.tanggal', null)
            ->assertSet('data.waktu_mulai', null)
            ->assertSet('data.waktu_selesai', null)
            ->call('create')
            ->assertHasNoFormErrors();

        $sts = Ujian::where('nama_ujian', 'STS Bahasa Indonesia XI')->first();
        $this->assertNotNull($sts);
        $this->assertNull($sts->tanggal);
        $this->assertNull($sts->waktu_mulai);
        $this->assertNull($sts->waktu_selesai);
    }

    public function test_ujian_yang_dimapping_ke_ruang_mengabaikan_jadwal_ujian_dan_mengikuti_jadwal_ruang(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));
        $setup = $this->createBaseSetup();

        // Jadwal pada tabel ujians sengaja dibuat kemarin & jam sudah lewat
        $ujian = Ujian::create([
            'nama_ujian' => 'SAS Bahasa Indonesia Terjadwal Lama',
            'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            'mapel_id' => $setup['mapel']->id,
            'bank_soal_id' => $setup['bankSoal']->id,
            'guru_id' => $setup['guru']->id,
            'tanggal' => '2026-12-01',
            'waktu_mulai' => '07:00:00',
            'waktu_selesai' => '08:00:00',
            'durasi_menit' => 90,
            'status' => 'SCHEDULED',
        ]);
        $ujian->kelas()->attach($setup['kelas']->id);

        // Mapping ke JadwalRuang aktif hari ini pukul 09:30 - 11:00
        $jadwal = JadwalRuang::create([
            'ruang_ujian_id' => $setup['ruang']->id,
            'ujian_id' => $ujian->id,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-02',
            'sesi_ke' => '2',
            'waktu_mulai' => '09:30:00',
            'waktu_selesai' => '11:00:00',
            'status' => 'SCHEDULED',
        ]);

        $this->assertFalse($ujian->fresh()->isJadwalBerakhir());
        $this->assertFalse($ujian->fresh()->isBelumMasukJadwal());

        $token = $jadwal->rilisToken();

        $this->actingAs($setup['siswaUser']);

        // Portal siswa harus menampilkan ujian dengan jam JadwalRuang (09:30 - 11:00), bukan 07:00 - 08:00
        Livewire::test(PortalUjian::class)
            ->assertSee('SAS Bahasa Indonesia Terjadwal Lama')
            ->assertSee('09:30 - 11:00 WIB')
            ->assertDontSee('07:00 - 08:00 WIB')
            ->set('token_input', $token)
            ->call('submitToken')
            ->assertHasNoErrors();

        $sesi = UjianSesi::where('ujian_id', $ujian->id)
            ->where('user_id', $setup['siswaUser']->id)
            ->first();
        $this->assertNotNull($sesi);
        $this->assertEquals($jadwal->id, $sesi->jadwal_ruang_id);
        $this->assertEquals('2026-12-02 11:00:00', $sesi->waktu_selesai->format('Y-m-d H:i:s'));
    }

    public function test_sas_sts_tanpa_tanggal_dan_belum_dimapping_hari_ini_tidak_tampil_di_portal_siswa(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0));
        $setup = $this->createBaseSetup();

        $ujianHariIni = Ujian::create([
            'nama_ujian' => 'SAS Hari 1 Aktif',
            'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            'mapel_id' => $setup['mapel']->id,
            'bank_soal_id' => $setup['bankSoal']->id,
            'guru_id' => $setup['guru']->id,
            'tanggal' => null,
            'waktu_mulai' => null,
            'waktu_selesai' => null,
            'durasi_menit' => 60,
            'status' => 'SCHEDULED',
        ]);
        $ujianHariIni->kelas()->attach($setup['kelas']->id);

        $ujianBesok = Ujian::create([
            'nama_ujian' => 'SAS Hari 2 Besok',
            'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            'mapel_id' => $setup['mapel']->id,
            'bank_soal_id' => $setup['bankSoal']->id,
            'guru_id' => $setup['guru']->id,
            'tanggal' => null,
            'waktu_mulai' => null,
            'waktu_selesai' => null,
            'durasi_menit' => 60,
            'status' => 'SCHEDULED',
        ]);
        $ujianBesok->kelas()->attach($setup['kelas']->id);

        $ujianBelumJadwal = Ujian::create([
            'nama_ujian' => 'STS Belum Dipetakan',
            'tipe_ujian' => Ujian::TIPE_TENGAH_SEMESTER,
            'mapel_id' => $setup['mapel']->id,
            'bank_soal_id' => $setup['bankSoal']->id,
            'guru_id' => $setup['guru']->id,
            'tanggal' => null,
            'waktu_mulai' => null,
            'waktu_selesai' => null,
            'durasi_menit' => 60,
            'status' => 'SCHEDULED',
        ]);
        $ujianBelumJadwal->kelas()->attach($setup['kelas']->id);

        JadwalRuang::create([
            'ruang_ujian_id' => $setup['ruang']->id,
            'ujian_id' => $ujianHariIni->id,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-02',
            'sesi_ke' => '1',
            'waktu_mulai' => '07:30:00',
            'waktu_selesai' => '09:30:00',
            'status' => 'SCHEDULED',
        ]);

        JadwalRuang::create([
            'ruang_ujian_id' => $setup['ruang']->id,
            'ujian_id' => $ujianBesok->id,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-03',
            'sesi_ke' => '1',
            'waktu_mulai' => '07:30:00',
            'waktu_selesai' => '09:30:00',
            'status' => 'SCHEDULED',
        ]);

        $this->actingAs($setup['siswaUser']);

        Livewire::test(PortalUjian::class)
            ->assertSee('SAS Hari 1 Aktif')
            ->assertDontSee('SAS Hari 2 Besok')
            ->assertDontSee('STS Belum Dipetakan');

        // Mode ANBK pada tanggal hari ini juga tidak boleh menyedot ujian SAS/STS yang sudah di-mapping ke besok atau tanpa tanggal
        $jadwalAnbk = JadwalRuang::create([
            'ruang_ujian_id' => $setup['ruang']->id,
            'ujian_id' => null,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-02',
            'sesi_ke' => '3',
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '11:30:00',
            'status' => 'SCHEDULED',
        ]);

        $autoDetectedIds = $jadwalAnbk->getAutoDetectedUjians()->pluck('id')->all();
        $this->assertNotContains($ujianHariIni->id, $autoDetectedIds);
        $this->assertNotContains($ujianBesok->id, $autoDetectedIds);
        $this->assertNotContains($ujianBelumJadwal->id, $autoDetectedIds);
    }

    public function test_ujian_multi_ruang_belum_berakhir_jika_masih_ada_ruang_aktif(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 9, 0, 0));
        $setup = $this->createBaseSetup();

        $ruang2 = RuangUjian::create(['nama_ruang' => 'Lab 2', 'kode_ruang' => 'LAB-2', 'kapasitas' => 30, 'is_active' => true]);

        $ujian = Ujian::create([
            'nama_ujian' => 'SAS Multi Ruang',
            'tipe_ujian' => Ujian::TIPE_AKHIR_SEMESTER,
            'mapel_id' => $setup['mapel']->id,
            'bank_soal_id' => $setup['bankSoal']->id,
            'guru_id' => $setup['guru']->id,
            'tanggal' => null,
            'waktu_mulai' => null,
            'waktu_selesai' => null,
            'durasi_menit' => 60,
            'status' => 'ONGOING',
        ]);
        $ujian->kelas()->attach($setup['kelas']->id);

        // Ruang 1 sudah selesai pukul 08:30
        JadwalRuang::create([
            'ruang_ujian_id' => $setup['ruang']->id,
            'ujian_id' => $ujian->id,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-02',
            'sesi_ke' => '1',
            'waktu_mulai' => '07:30:00',
            'waktu_selesai' => '08:30:00',
            'status' => 'COMPLETED',
        ]);

        // Ruang 2 masih berjalan sampai 10:00
        JadwalRuang::create([
            'ruang_ujian_id' => $ruang2->id,
            'ujian_id' => $ujian->id,
            'pengawas_id' => $setup['guru']->id,
            'tanggal' => '2026-12-02',
            'sesi_ke' => '2',
            'waktu_mulai' => '08:45:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'ONGOING',
        ]);

        $this->assertFalse($ujian->fresh()->isJadwalBerakhir());
        $ujian->autoCloseExpiredSessions();
        $this->assertEquals('ONGOING', $ujian->fresh()->status);
    }
}

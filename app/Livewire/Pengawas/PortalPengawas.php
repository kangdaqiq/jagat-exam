<?php

namespace App\Livewire\Pengawas;

use App\Models\BeritaAcara;
use App\Models\JadwalRuang;
use App\Models\RuangUjian;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.pengawas-pwa')]
#[Title('Portal Pengawas - Examuna')]
class PortalPengawas extends Component
{
    #[Url(as: 'ruang')]
    public ?int $selectedRuangId = null;

    #[Url(as: 'sesi_ruang')]
    public ?int $selectedJadwalRuangId = null;

    #[Url(as: 'ujian')]
    public ?int $selectedUjianId = null;

    public string $tabMode = 'ruang'; // 'ruang' | 'ujian'
    public string $scopeUjian = 'saya'; // 'saya' | 'semua'
    public string $scopeRuang = 'saya'; // 'saya' | 'semua'
    public string $filterSesiRuang = 'semua'; // 'semua' | 'aktif' | 'selesai'
    public string $search = '';
    public string $filterStatus = 'all'; // 'all' | 'SEDANG_MENGERJAKAN' | 'BELUM_MULAI' | 'SELESAI' | 'PELANGGARAN'
    public ?int $filterKelas = null;
    public ?int $selectedPesertaId = null;
    public ?int $curangPesertaId = null;
    public string $curangCatatan = '';
    public bool $curangKunciSesi = false;
    public ?int $bapJadwalRuangId = null;
    public array $bapForm = [];
    public ?string $flashMessage = null;
    public string $flashType = 'success';

    public function mount(?int $ujian = null)
    {
        if (!Auth::check()) {
            return redirect()->route('pengawas.login');
        }

        $user = Auth::user();
        if (!$user->isGuru() && !$user->isAdmin()) {
            return redirect()->route('siswa.portal');
        }

        if ($user->isAdmin()) {
            $this->scopeUjian = 'semua';
            $this->scopeRuang = 'semua';
        }

        if ($ujian) {
            $this->selectedUjianId = $ujian;
            $this->tabMode = 'ujian';
        } elseif ($this->selectedJadwalRuangId || $this->selectedRuangId) {
            $this->tabMode = 'ruang';
        } elseif (RuangUjian::where('is_active', true)->count() === 0 && JadwalRuang::count() === 0) {
            $this->tabMode = 'ujian';
        }
    }

    public function pilihJadwalRuang(int $jadwalRuangId): void
    {
        $jadwal = JadwalRuang::find($jadwalRuangId);
        if (! $jadwal) {
            return;
        }

        if (! in_array($jadwal->status, ['ONGOING', 'ACTIVE', 'COMPLETED']) && ! $jadwal->isTokenActive() && ! $jadwal->isSedangBerlangsung() && ! $jadwal->isSudahMasukJadwal() && ! Auth::user()?->isAdmin()) {
            $this->flashType = 'warning';
            $this->flashMessage = "Sesi {$jadwal->label_sesi_waktu} di {$jadwal->ruangUjian?->nama_ruang} belum berlangsung (status bukan ongoing). Ruang pengawasan belum dapat dibuka.";
            return;
        }

        $this->selectedJadwalRuangId = $jadwal->id;
        $this->selectedRuangId = null;
        $this->selectedUjianId = null;
        $this->search = '';
        $this->filterStatus = 'all';
        $this->filterKelas = null;
        $this->selectedPesertaId = null;
        $this->curangPesertaId = null;
        $this->flashMessage = null;
    }

    public function pilihRuang(int $ruangId): void
    {
        $ruang = RuangUjian::find($ruangId);
        if (!$ruang) {
            return;
        }

        $this->selectedRuangId = $ruang->id;
        $this->selectedJadwalRuangId = null;
        $this->selectedUjianId = null;
        $this->search = '';
        $this->filterStatus = 'all';
        $this->filterKelas = null;
        $this->selectedPesertaId = null;
        $this->curangPesertaId = null;
        $this->flashMessage = null;
    }

    public function pilihUjian(int $ujianId): void
    {
        $ujian = Ujian::find($ujianId);
        if (!$ujian) {
            return;
        }

        $this->selectedUjianId = $ujian->id;
        $this->selectedRuangId = null;
        $this->selectedJadwalRuangId = null;
        $this->search = '';
        $this->filterStatus = 'all';
        $this->filterKelas = null;
        $this->selectedPesertaId = null;
        $this->curangPesertaId = null;
        $this->flashMessage = null;
    }

    public function kembaliKeDaftarUjian(): void
    {
        $this->selectedUjianId = null;
        $this->selectedRuangId = null;
        $this->selectedJadwalRuangId = null;
        $this->selectedPesertaId = null;
        $this->curangPesertaId = null;
        $this->flashMessage = null;
    }

    public function getDaftarSesiRuangProperty()
    {
        $user = Auth::user();
        $query = JadwalRuang::with([
            'ruangUjian.siswas.kelas',
            'ujian.mapel',
            'ujian.kelas',
            'ujians.mapel',
            'ujians.kelas',
            'pengawas',
            'pengawasPendamping',
            'beritaAcaras',
        ]);

        if ($user && $user->isGuru() && $this->scopeRuang === 'saya') {
            $hasPenugasan = JadwalRuang::query()
                ->where(function ($q) use ($user) {
                    $q->where('pengawas_id', $user->id)
                      ->orWhere('pengawas_pendamping_id', $user->id)
                      ->orWhereHas('ruangUjian', fn ($rq) => $rq->where('pengawas_id', $user->id));
                })
                ->exists();

            if ($hasPenugasan) {
                $query->where(function ($q) use ($user) {
                    $q->where('pengawas_id', $user->id)
                      ->orWhere('pengawas_pendamping_id', $user->id)
                      ->orWhereHas('ruangUjian', fn ($rq) => $rq->where('pengawas_id', $user->id));
                });
            }
        }

        if ($this->filterSesiRuang === 'aktif') {
            $query->whereIn('status', ['SCHEDULED', 'ONGOING']);
        } elseif ($this->filterSesiRuang === 'selesai') {
            $query->where('status', 'COMPLETED');
        }

        $list = $query
            ->orderByDesc('tanggal')
            ->orderBy('sesi_ke')
            ->orderBy('waktu_mulai')
            ->get();

        // Gabungkan sesi 1 dan 2 jika gandeng (ruangan & tanggal sama, waktu / sesi_ke berurutan)
        $grouped = collect();
        $skipIds = [];

        $sorted = $list->sortBy([
            ['ruang_ujian_id', 'asc'],
            ['tanggal', 'desc'],
            ['sesi_ke', 'asc'],
            ['waktu_mulai', 'asc'],
        ])->values();

        for ($i = 0; $i < $sorted->count(); $i++) {
            $jr = $sorted[$i];
            if (in_array($jr->id, $skipIds)) {
                continue;
            }

            $nextJr = $sorted->get($i + 1);
            $isGandeng = false;

            if ($nextJr && ! in_array($nextJr->id, $skipIds)) {
                $sameRoom = (int) $jr->ruang_ujian_id === (int) $nextJr->ruang_ujian_id;
                $sameDate = $jr->tanggal && $nextJr->tanggal && $jr->tanggal->toDateString() === $nextJr->tanggal->toDateString();
                $sameProctor = ! $jr->pengawas_id || ! $nextJr->pengawas_id || (int) $jr->pengawas_id === (int) $nextJr->pengawas_id;

                // Sesi genap (misal Sesi 2) jangan digandengkan dengan sesi ganjil berikutnya (Sesi 3) jika Sesi 1 ada di ruang & hari itu
                $blockedEvenOddPair = ((int) $jr->sesi_ke % 2 === 0)
                    && ((int) $nextJr->sesi_ke === (int) $jr->sesi_ke + 1)
                    && JadwalRuang::where('ruang_ujian_id', $jr->ruang_ujian_id)
                        ->whereDate('tanggal', $jr->tanggal)
                        ->where('sesi_ke', $jr->sesi_ke - 1)
                        ->exists();

                if ($sameRoom && $sameDate && $sameProctor && ! $blockedEvenOddPair) {
                    $end1 = $jr->waktu_selesai ? strtotime((string) $jr->waktu_selesai) : null;
                    $start2 = $nextJr->waktu_mulai ? strtotime((string) $nextJr->waktu_mulai) : null;

                    if ($end1 && $start2) {
                        $diffMinutes = ($start2 - $end1) / 60;
                        if ($diffMinutes >= 0 && $diffMinutes <= 15) {
                            $isGandeng = true;
                        }
                    } elseif ((int) $nextJr->sesi_ke === (int) $jr->sesi_ke + 1) {
                        $isGandeng = true;
                    }
                }
            }

            if ($isGandeng && $nextJr) {
                $skipIds[] = $nextJr->id;

                // Utamakan sesi yang ONGOING / sedang berlangsung sesuai jam jadwal sebagai kartu utama
                $jrActive = $jr->status === 'ONGOING' || $jr->isTokenActive() || $jr->isSedangBerlangsung();
                $nextActive = $nextJr->status === 'ONGOING' || $nextJr->isTokenActive() || $nextJr->isSedangBerlangsung();
                $primary = $jrActive ? $jr : ($nextActive ? $nextJr : $jr);
                $secondary = ($primary->id === $jr->id) ? $nextJr : $jr;

                $primary->is_sesi_gandeng = true;
                $primary->gandeng_jr = $secondary;
                $primary->label_sesi_gandeng = "Sesi {$jr->sesi_ke} & {$nextJr->sesi_ke} (Gandeng)";

                $wMulai = $jr->waktu_mulai ? substr((string) $jr->waktu_mulai, 0, 5) : '06:30';
                $wSelesai = $nextJr->waktu_selesai ? substr((string) $nextJr->waktu_selesai, 0, 5) : ($jr->waktu_selesai ? substr((string) $jr->waktu_selesai, 0, 5) : '08:30');
                $primary->jam_jadwal_gandeng = "Sesi {$jr->sesi_ke} & {$nextJr->sesi_ke} ({$wMulai} - {$wSelesai})";

                if ($jr->status === 'ONGOING' || $nextJr->status === 'ONGOING' || $jr->isTokenActive() || $nextJr->isTokenActive()) {
                    $primary->status = 'ONGOING';
                }

                $mapels = array_filter([$jr->daftar_mapel, $nextJr->daftar_mapel]);
                if (! empty($mapels)) {
                    $primary->daftar_mapel_gandeng = implode(' & ', array_unique($mapels));
                }

                $grouped->push($primary);
            } else {
                $jr->is_sesi_gandeng = false;
                $grouped->push($jr);
            }
        }

        return $grouped->sortBy([
            fn ($a, $b) => ($a->status === 'ONGOING' ? 0 : ($a->status === 'SCHEDULED' ? 1 : 2)) <=> ($b->status === 'ONGOING' ? 0 : ($b->status === 'SCHEDULED' ? 1 : 2)),
            ['tanggal', 'desc'],
            ['sesi_ke', 'asc'],
            ['waktu_mulai', 'asc'],
        ])->values();
    }

    public function getActiveJadwalRuangProperty(): ?JadwalRuang
    {
        if (! $this->selectedJadwalRuangId) {
            return null;
        }

        $jr = JadwalRuang::with([
            'ruangUjian.siswas.kelas',
            'ujian.mapel',
            'ujian.kelas',
            'ujians.mapel',
            'ujians.kelas',
            'pengawas',
            'pengawasPendamping',
            'beritaAcaras',
        ])->find($this->selectedJadwalRuangId);

        if (! $jr) {
            return null;
        }

        foreach ($jr->getAllUjians() as $uj) {
            if ($uj->status === 'ONGOING') {
                $uj->autoCloseExpiredSessions();
            }
        }

        // Cek apakah sesi ini bagian dari sesi gandeng di ruangan & tanggal yang sama
        $otherGandeng = $jr->getGandengPair();

        if ($otherGandeng) {
            foreach ($otherGandeng->getAllUjians() as $uj) {
                if ($uj->status === 'ONGOING') {
                    $uj->autoCloseExpiredSessions();
                }
            }

            $sesiMin = min($jr->sesi_ke, $otherGandeng->sesi_ke);
            $sesiMax = max($jr->sesi_ke, $otherGandeng->sesi_ke);
            $firstJr = $jr->sesi_ke <= $otherGandeng->sesi_ke ? $jr : $otherGandeng;
            $secondJr = $jr->sesi_ke <= $otherGandeng->sesi_ke ? $otherGandeng : $jr;
            $wMulai = $firstJr->waktu_mulai ? substr((string) $firstJr->waktu_mulai, 0, 5) : '07:30';
            $wSelesai = $secondJr->waktu_selesai ? substr((string) $secondJr->waktu_selesai, 0, 5) : ($firstJr->waktu_selesai ? substr((string) $firstJr->waktu_selesai, 0, 5) : '09:30');

            $jr->is_sesi_gandeng = true;
            $jr->label_sesi_gandeng = "Sesi {$sesiMin} & {$sesiMax} (Gandeng)";
            $jr->jam_jadwal_gandeng = "Sesi {$sesiMin} & {$sesiMax} ({$wMulai} - {$wSelesai})";
            $jr->gandeng_jr = $otherGandeng;
        }

        return $jr;
    }

    /**
     * Daftar peserta pada sesi JadwalRuang tertentu (persisten untuk sesi berlangsung maupun riwayat selesai).
     */
    public function getPesertasSesiRuangListProperty()
    {
        $jr = $this->activeJadwalRuang;
        if (! $jr) {
            return collect();
        }

        $siswas = $jr->getSiswasForSession();

        if (! empty($this->search)) {
            $term = mb_strtolower(trim($this->search));
            $siswas = $siswas->filter(function (Siswa $s) use ($term) {
                return str_contains(mb_strtolower((string) $s->nama), $term)
                    || str_contains(mb_strtolower((string) $s->nis), $term);
            })->values();
        }

        if (! empty($this->filterKelas)) {
            $siswas = $siswas->where('kelas_id', (int) $this->filterKelas)->values();
        }

        $allUjians = $jr->getAllUjians();
        if (! empty($jr->gandeng_jr)) {
            $orderedJrs = collect([$jr, $jr->gandeng_jr])->sortBy([
                ['sesi_ke', 'asc'],
                ['waktu_mulai', 'asc'],
            ]);
            $allUjians = $orderedJrs->flatMap(fn (JadwalRuang $j) => $j->getAllUjians())->unique('id')->values();
        }
        $ujianIds = $allUjians->pluck('id')->all();

        $pesertasBySiswa = collect();
        if (! empty($ujianIds) && $siswas->isNotEmpty()) {
            $pesertasBySiswa = UjianPeserta::with([
                'ujian.mapel',
                'ujian.bankSoal' => fn ($q) => $q->withCount('soals'),
                'ujianSesi.jawabans',
                'ditandaiCurangOleh',
            ])
                ->whereIn('ujian_id', $ujianIds)
                ->whereIn('siswa_id', $siswas->pluck('id')->all())
                ->get()
                ->groupBy('siswa_id');
        }

        $rows = collect();
        foreach ($siswas as $siswa) {
            $subtestsSiswa = $allUjians->filter(fn (Ujian $u) => $siswa->kelas_id && $u->kelas->contains('id', $siswa->kelas_id))->values();
            if ($subtestsSiswa->isEmpty()) {
                $subtestsSiswa = $allUjians;
            }

            $subtestOrder = $subtestsSiswa->pluck('id')->flip();
            $siswaPesertas = $pesertasBySiswa->get($siswa->id, collect())
                ->sortBy(fn ($p) => $subtestOrder->get($p->ujian_id, 999))
                ->values();
            $pesertaAktif = $siswaPesertas->firstWhere('status', 'SEDANG_MENGERJAKAN')
                ?: $siswaPesertas->where('status', 'SELESAI')->last()
                ?: $siswaPesertas->first();

            $targetUjian = $pesertaAktif?->ujian ?: $subtestsSiswa->first();
            if (! $pesertaAktif && $targetUjian && $jr->status !== 'COMPLETED') {
                $pesertaAktif = UjianPeserta::firstOrCreate(
                    [
                        'ujian_id' => $targetUjian->id,
                        'siswa_id' => $siswa->id,
                    ],
                    [
                        'user_id' => $siswa->user_id,
                        'status' => 'BELUM_MULAI',
                    ]
                );
                $pesertaAktif->load(['ujian.mapel', 'ujian.bankSoal' => fn ($q) => $q->withCount('soals'), 'ujianSesi.jawabans']);
            }

            $status = $pesertaAktif?->status ?: 'BELUM_MULAI';
            $sesi = $pesertaAktif?->ujianSesi;
            $jmlPelanggaran = (int) ($sesi?->jumlah_pelanggaran ?? 0);
            $isCurang = (bool) ($pesertaAktif?->is_curang) || $siswaPesertas->contains('is_curang', true);

            if ($this->filterStatus === 'PELANGGARAN' && $jmlPelanggaran <= 0 && ! $isCurang) {
                continue;
            } elseif ($this->filterStatus !== 'all' && $this->filterStatus !== 'PELANGGARAN' && $status !== $this->filterStatus) {
                continue;
            }

            $rows->push((object) [
                'siswa' => $siswa,
                'peserta' => $pesertaAktif,
                'ujian' => $targetUjian,
                'sesi' => $sesi,
                'status' => $status,
                'subtests_peserta' => $siswaPesertas,
                'total_subtests' => $subtestsSiswa->count(),
            ]);
        }

        return $rows;
    }

    public function rilisTokenSesiRuang(): void
    {
        $jr = $this->activeJadwalRuang;
        if (! $jr) {
            return;
        }

        if ($jr->getSiswasForSession()->isEmpty()) {
            $this->flashType = 'warning';
            $this->flashMessage = "Sesi {$jr->ruangUjian?->nama_ruang} belum memiliki peserta yang terdaftar.";
            return;
        }

        $gandengJr = $jr->gandeng_jr;
        $belumMulai = $gandengJr
            ? ($jr->isBelumMasukJadwal() && $gandengJr->isBelumMasukJadwal())
            : $jr->isBelumMasukJadwal();

        if ($belumMulai) {
            $firstJr = ($gandengJr && $gandengJr->sesi_ke < $jr->sesi_ke) ? $gandengJr : $jr;
            $waktu = $firstJr->waktu_mulai ? ' (Mulai: ' . substr((string) $firstJr->waktu_mulai, 0, 5) . ' WIB)' : '';
            $this->flashType = 'warning';
            $this->flashMessage = "Waktu sesi ini belum dimulai{$waktu}. Rilis token ruangan belum dibuka.";
            return;
        }

        $sudahBerakhir = $gandengJr
            ? ($jr->isJadwalBerakhir() && $gandengJr->isJadwalBerakhir())
            : $jr->isJadwalBerakhir();

        if ($sudahBerakhir) {
            $this->flashType = 'warning';
            $this->flashMessage = 'Waktu jadwal sesi ini telah berakhir. Rilis token ditutup.';
            return;
        }

        $targetJr = ($gandengJr && $jr->isJadwalBerakhir() && ! $gandengJr->isJadwalBerakhir()) ? $gandengJr : $jr;
        $token = $targetJr->rilisToken();

        // Sinkronkan token ke pasangan sesi gandeng agar konsisten
        $partnerJr = ($targetJr->id === $jr->id) ? $gandengJr : $jr;
        if ($partnerJr) {
            $partnerJr->update([
                'token_ruang' => $token,
                'token_generated_at' => $targetJr->token_generated_at,
                'status' => $partnerJr->status === 'COMPLETED' ? 'COMPLETED' : 'ONGOING',
            ]);
            foreach ($partnerJr->getAllUjians() as $ujianItem) {
                if ($ujianItem->status === 'SCHEDULED') {
                    $ujianItem->update([
                        'status' => 'ONGOING',
                        'token_generated_at' => $targetJr->token_generated_at,
                    ]);
                }
                $ujianItem->syncPesertaFromKelas();
            }
        }

        $labelSesi = ! empty($jr->jam_jadwal_gandeng) ? $jr->jam_jadwal_gandeng : $jr->label_sesi_waktu;
        $this->flashType = 'success';
        $this->flashMessage = "Token {$jr->ruangUjian?->nama_ruang} ({$labelSesi}) berhasil dirilis: {$token} (Aktif 10 menit).";
    }

    public function selesaikanSesiRuang(): void
    {
        if (! Auth::user()?->isAdmin()) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Aksi menandai sesi selesai hanya dapat dilakukan oleh Admin.';
            return;
        }

        $jr = $this->activeJadwalRuang;
        if (! $jr) {
            return;
        }

        $jr->selesaikanSesi();
        if ($jr->gandeng_jr) {
            $jr->gandeng_jr->selesaikanSesi();
        }
        $labelSesi = ! empty($jr->jam_jadwal_gandeng) ? $jr->jam_jadwal_gandeng : $jr->label_sesi_waktu;
        $this->flashType = 'info';
        $this->flashMessage = "Sesi {$labelSesi} di {$jr->ruangUjian?->nama_ruang} telah ditandai selesai. Daftar Hadir, nilai peserta, dan BAP tetap tersimpan dan bisa diakses kapanpun.";
    }

    public function bukaModalBap(int $jadwalRuangId): void
    {
        $jr = JadwalRuang::with(['ruangUjian', 'pengawas', 'ujians.mapel', 'ujian.mapel'])->find($jadwalRuangId);
        if (! $jr) {
            return;
        }

        $existingBap = BeritaAcara::where('jadwal_ruang_id', $jr->id)->latest()->first();
        $stats = $jr->computeAttendanceStats();
        $tglObj = $jr->tanggal ?: now();
        $hariIndo = match ($tglObj->dayOfWeek) {
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', default => 'Senin',
        };

        $tipeUjian = $jr->getAllUjians()->first()?->tipe_ujian;
        $ketuaInfo = \App\Models\Setting::getKetuaUjianFor($tipeUjian);

        $nipPengawas = $existingBap?->nip_pengawas;
        if (in_array($nipPengawas, ['198001012005011001', '198705122010012004', '-'])) {
            $nipPengawas = '';
        }

        $this->bapJadwalRuangId = $jr->id;
        $this->bapForm = [
            'hari' => $existingBap?->hari ?: $hariIndo,
            'nama_ujian' => ($existingBap?->nama_ujian && !str_contains($existingBap->nama_ujian, ','))
                ? $existingBap->nama_ujian
                : $jr->label_tipe_ujian,
            'sesi' => $existingBap?->sesi ?: (string) ($jr->sesi_ke ?: '1'),
            'waktu_mulai' => $existingBap?->waktu_mulai ?: ($jr->waktu_mulai ? substr((string) $jr->waktu_mulai, 0, 5) : '07:30'),
            'waktu_selesai' => $existingBap?->waktu_selesai ?: ($jr->waktu_selesai ? substr((string) $jr->waktu_selesai, 0, 5) : '09:30'),
            'jumlah_peserta_seharusnya' => $existingBap?->jumlah_peserta_seharusnya ?? $stats['seharusnya'],
            'jumlah_hadir' => $existingBap?->jumlah_hadir ?? $stats['hadir'],
            'jumlah_tidak_hadir' => $existingBap?->jumlah_tidak_hadir ?? $stats['tidak_hadir'],
            'usernames_tidak_hadir' => is_array($existingBap?->usernames_tidak_hadir)
                ? implode(', ', $existingBap->usernames_tidak_hadir)
                : implode(', ', $stats['usernames_tidak_hadir']),
            'catatan' => $existingBap?->catatan ?: ($jr->getCurangNotesSummary() ?: 'Pelaksanaan ujian berlangsung tertib, aman, dan lancar tanpa kendala.'),
            'nama_pengawas' => $existingBap?->nama_pengawas ?: ($jr->pengawas?->name ?: ''),
            'nip_pengawas' => $nipPengawas ?: ($jr->pengawas?->nip ?: ''),
            'nama_ketua_ujian' => $existingBap?->nama_ketua_ujian ?: $ketuaInfo['nama'],
            'nip_ketua_ujian' => $existingBap?->nip_ketua_ujian ?: $ketuaInfo['nip'],
            'nama_kepala_sekolah' => $existingBap?->nama_kepala_sekolah ?: \App\Models\Setting::get('kepala_sekolah', 'Mahsun, M.Pd.'),
            'nip_kepala_sekolah' => $existingBap?->nip_kepala_sekolah ?: \App\Models\Setting::get('nip_kepala_sekolah', '197508102005011008'),
        ];
    }

    public function tutupModalBap(): void
    {
        $this->bapJadwalRuangId = null;
        $this->bapForm = [];
    }

    public function simpanBap(): void
    {
        if (! $this->bapJadwalRuangId) {
            return;
        }

        $jr = JadwalRuang::with('ruangUjian')->find($this->bapJadwalRuangId);
        if (! $jr) {
            return;
        }

        $usernamesRaw = trim((string) ($this->bapForm['usernames_tidak_hadir'] ?? ''));
        $usernamesArr = $usernamesRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $usernamesRaw))))
            : [];

        $seharusnya = max(0, (int) ($this->bapForm['jumlah_peserta_seharusnya'] ?? 0));
        $tidakHadir = max(0, (int) ($this->bapForm['jumlah_tidak_hadir'] ?? count($usernamesArr)));
        $hadir = max(0, (int) ($this->bapForm['jumlah_hadir'] ?? max(0, $seharusnya - $tidakHadir)));

        $tglBap = $jr->tanggal ? \Illuminate\Support\Carbon::parse($jr->tanggal) : now();
        $bulanBap = (int) $tglBap->format('n');
        $tahunBap = (int) $tglBap->format('Y');
        $tahunPelajaran = ($bulanBap >= 7) ? "{$tahunBap}/" . ($tahunBap + 1) : ($tahunBap - 1) . "/{$tahunBap}";

        BeritaAcara::updateOrCreate(
            ['jadwal_ruang_id' => $jr->id],
            [
                'ruang_ujian_id' => $jr->ruang_ujian_id,
                'ujian_id' => $jr->ujian_id,
                'hari' => $this->bapForm['hari'] ?? null,
                'tanggal' => $jr->tanggal ?: now()->toDateString(),
                'waktu_mulai' => $this->bapForm['waktu_mulai'] ?? null,
                'waktu_selesai' => $this->bapForm['waktu_selesai'] ?? null,
                'nama_ujian' => $this->bapForm['nama_ujian'] ?? $jr->label_tipe_ujian,
                'tahun_pelajaran' => $tahunPelajaran,
                'username_sekolah' => 'K12130106',
                'nama_sekolah' => \App\Models\Setting::get('nama_sekolah', 'SMKS ASSUNIYAH'),
                'id_server' => $jr->ruangUjian?->kode_ruang ? 'K12130106-' . strtoupper($jr->ruangUjian->kode_ruang) : 'K12130106-AJ9K',
                'ruang' => $jr->ruangUjian?->nama_ruang ?: 'RUANG 1',
                'sesi' => (string) ($this->bapForm['sesi'] ?? ($jr->sesi_ke ?: '1')),
                'jumlah_peserta_seharusnya' => $seharusnya,
                'jumlah_hadir' => $hadir,
                'jumlah_tidak_hadir' => $tidakHadir,
                'usernames_tidak_hadir' => $usernamesArr,
                'catatan' => $this->bapForm['catatan'] ?? null,
                'nama_pengawas' => $this->bapForm['nama_pengawas'] ?? null,
                'nip_pengawas' => $this->bapForm['nip_pengawas'] ?? null,
                'nama_ketua_ujian' => $this->bapForm['nama_ketua_ujian'] ?? null,
                'nip_ketua_ujian' => $this->bapForm['nip_ketua_ujian'] ?? null,
                'nama_kepala_sekolah' => $this->bapForm['nama_kepala_sekolah'] ?? null,
                'nip_kepala_sekolah' => $this->bapForm['nip_kepala_sekolah'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        $this->flashType = 'success';
        $this->flashMessage = "Berita Acara Pelaksanaan (BAP) untuk {$jr->ruangUjian?->nama_ruang} {$jr->label_sesi_waktu} berhasil disimpan dan dapat dicetak kapanpun.";
        $this->bapJadwalRuangId = null;
        $this->bapForm = [];
    }

    public function getDaftarRuangProperty()
    {
        $user = Auth::user();
        $query = RuangUjian::with(['pengawas', 'siswas.kelas', 'jadwalRuangs.pengawas', 'jadwalRuangs.pengawasPendamping'])
            ->withCount('siswas')
            ->where('is_active', true);

        if ($user && $user->isGuru() && $this->scopeRuang === 'saya') {
            $hasPenugasan = RuangUjian::where('is_active', true)
                ->where(function ($q) use ($user) {
                    $q->where('pengawas_id', $user->id)
                      ->orWhereHas('jadwalRuangs', function ($jq) use ($user) {
                          $jq->where('pengawas_id', $user->id)
                             ->orWhere('pengawas_pendamping_id', $user->id);
                      });
                })->exists();

            if ($hasPenugasan) {
                $query->where(function ($q) use ($user) {
                    $q->where('pengawas_id', $user->id)
                      ->orWhereHas('jadwalRuangs', function ($jq) use ($user) {
                          $jq->where('pengawas_id', $user->id)
                             ->orWhere('pengawas_pendamping_id', $user->id);
                      });
                });
            }
        }

        return $query->orderBy('nama_ruang', 'asc')->get();
    }

    public function getJumlahRuangTugasSayaProperty(): int
    {
        $user = Auth::user();
        if (! $user) return 0;

        if (JadwalRuang::exists()) {
            return JadwalRuang::query()
                ->where(function ($q) use ($user) {
                    $q->where('pengawas_id', $user->id)
                      ->orWhere('pengawas_pendamping_id', $user->id)
                      ->orWhereHas('ruangUjian', fn ($rq) => $rq->where('pengawas_id', $user->id));
                })
                ->count();
        }

        return RuangUjian::where('is_active', true)
            ->where(function ($q) use ($user) {
                $q->where('pengawas_id', $user->id)
                  ->orWhereHas('jadwalRuangs', function ($jq) use ($user) {
                      $jq->where('pengawas_id', $user->id)
                         ->orWhere('pengawas_pendamping_id', $user->id);
                  });
            })
            ->count();
    }

    public function getJumlahSemuaRuangProperty(): int
    {
        if (JadwalRuang::exists()) {
            return JadwalRuang::count();
        }

        return RuangUjian::where('is_active', true)->count();
    }

    public function getActiveRuangProperty(): ?RuangUjian
    {
        if (!$this->selectedRuangId) {
            return null;
        }

        $ruang = RuangUjian::with(['pengawas', 'siswas.kelas'])->find($this->selectedRuangId);
        if (!$ruang) {
            return null;
        }

        // Auto-close sesi kedaluwarsa untuk seluruh jadwal ujian yang aktif di ruangan ini
        $activeUjians = $ruang->getActiveUjiansForRoom();
        foreach ($activeUjians as $uj) {
            if ($uj->status === 'ONGOING') {
                $uj->autoCloseExpiredSessions();
            }
        }

        return $ruang;
    }

    /**
     * Daftar peserta di dalam Ruang Ujian terpilih (bisa campuran berbagai kelas,
     * masing-masing terhubung ke Ujian sesuai kelas/tingkatannya).
     */
    public function getPesertasRuangListProperty()
    {
        $ruang = $this->activeRuang;
        if (!$ruang) {
            return collect();
        }

        $activeUjians = $ruang->getActiveUjiansForRoom();
        $activeUjianIds = $activeUjians->pluck('id')->all();

        // Pastikan setiap siswa di ruangan ini sudah tersinkron ke UjianPeserta sesuai kelasnya
        $siswasQuery = Siswa::with(['kelas', 'user'])
            ->where('ruang_ujian_id', $ruang->id)
            ->where('is_active', true);

        if (!empty($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $siswasQuery->where(function ($q) use ($term) {
                $q->where('nama', 'like', $term)
                  ->orWhere('nis', 'like', $term);
            });
        }

        if (!empty($this->filterKelas)) {
            $siswasQuery->where('kelas_id', $this->filterKelas);
        }

        $siswas = $siswasQuery->orderBy('kelas_id', 'asc')->orderBy('nama', 'asc')->get();

        // Map Ujian aktif berdasarkan kelas_id
        $ujianByKelas = [];
        foreach ($activeUjians as $uj) {
            foreach ($uj->kelas as $kls) {
                // Utamakan ONGOING jika ada lebih dari 1 ujian pada kelas yang sama
                if (!isset($ujianByKelas[$kls->id]) || $uj->status === 'ONGOING') {
                    $ujianByKelas[$kls->id] = $uj;
                }
            }
        }

        // Ambil seluruh UjianPeserta milik siswa di ruangan ini untuk jadwal ujian yang aktif
        $pesertasMap = collect();
        if (!empty($activeUjianIds) && $siswas->isNotEmpty()) {
            $pesertas = UjianPeserta::with(['ujian.mapel', 'ujian.bankSoal' => fn ($q) => $q->withCount('soals'), 'ujianSesi.jawabans', 'ditandaiCurangOleh'])
                ->whereIn('ujian_id', $activeUjianIds)
                ->whereIn('siswa_id', $siswas->pluck('id')->all())
                ->get();

            foreach ($pesertas as $p) {
                $existing = $pesertasMap->get($p->siswa_id);
                if (!$existing || $p->status === 'SEDANG_MENGERJAKAN' || ($existing->status === 'BELUM_MULAI' && $p->status === 'SELESAI')) {
                    $pesertasMap->put($p->siswa_id, $p);
                }
            }
        }

        $rows = collect();
        foreach ($siswas as $siswa) {
            $peserta = $pesertasMap->get($siswa->id);
            $ujianKelas = $siswa->kelas_id ? ($ujianByKelas[$siswa->kelas_id] ?? null) : null;

            // Jika belum ada record UjianPeserta padahal kelasnya punya ujian aktif, buatkan otomatis
            if (!$peserta && $ujianKelas) {
                $peserta = UjianPeserta::firstOrCreate(
                    [
                        'ujian_id' => $ujianKelas->id,
                        'siswa_id' => $siswa->id,
                    ],
                    [
                        'user_id' => $siswa->user_id,
                        'status' => 'BELUM_MULAI',
                    ]
                );
                $peserta->load(['ujian.mapel', 'ujian.bankSoal' => fn ($q) => $q->withCount('soals'), 'ujianSesi.jawabans']);
            }

            $status = $peserta?->status ?: 'BELUM_MULAI';
            $sesi = $peserta?->ujianSesi;
            $jmlPelanggaran = (int) ($sesi?->jumlah_pelanggaran ?? 0);
            $isCurang = (bool) ($peserta?->is_curang);

            if ($this->filterStatus === 'PELANGGARAN' && $jmlPelanggaran <= 0 && ! $isCurang) {
                continue;
            } elseif ($this->filterStatus !== 'all' && $this->filterStatus !== 'PELANGGARAN' && $status !== $this->filterStatus) {
                continue;
            }

            $rows->push((object) [
                'siswa' => $siswa,
                'peserta' => $peserta,
                'ujian' => $peserta?->ujian ?: $ujianKelas,
                'sesi' => $sesi,
                'status' => $status,
            ]);
        }

        return $rows;
    }

    /**
     * Rilis Token 6 Karakter untuk Ruang Ujian (10 menit)
     */
    public function rilisTokenRuang(): void
    {
        $ruang = $this->activeRuang;
        if (!$ruang) return;

        if ($ruang->siswas()->count() === 0) {
            $this->flashType = 'warning';
            $this->flashMessage = "Ruang {$ruang->nama_ruang} belum memiliki peserta. Silakan atur penempatan siswa di menu Ruang Ujian.";
            return;
        }

        if ($ruang->isBelumMasukJadwal()) {
            $waktu = $ruang->jadwal_berikutnya ? " (Mulai: {$ruang->jadwal_berikutnya})" : '';
            $this->flashType = 'warning';
            $this->flashMessage = "Waktu pelaksanaan ujian belum dimulai{$waktu}. Rilis token ruangan belum dibuka.";
            return;
        }

        if ($ruang->isSemuaJadwalBerakhir()) {
            $this->flashType = 'warning';
            $this->flashMessage = 'Waktu jadwal ujian untuk kelas di ruangan ini telah berakhir. Rilis token ditutup.';
            return;
        }

        $token = $ruang->rilisToken();

        $this->flashType = 'success';
        $this->flashMessage = "Token {$ruang->nama_ruang} berhasil dirilis: {$token} (Aktif 10 menit untuk seluruh siswa di ruangan ini).";
    }

    public function getDaftarUjianProperty()
    {
        $user = Auth::user();
        $query = Ujian::with(['mapel', 'guru', 'kelas', 'bankSoal' => fn ($q) => $q->withCount('soals')])
            ->withCount([
                'pesertas',
                'pesertas as sedang_mengerjakan_count' => fn ($q) => $q->where('status', 'SEDANG_MENGERJAKAN'),
                'pesertas as selesai_count' => fn ($q) => $q->where('status', 'SELESAI'),
            ]);

        if ($user && $user->isGuru() && $this->scopeUjian === 'saya') {
            $query->where('guru_id', $user->id);
        }

        return $query
            ->orderByRaw("CASE WHEN status = 'ONGOING' THEN 1 WHEN status = 'SCHEDULED' THEN 2 ELSE 3 END")
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getActiveUjianProperty(): ?Ujian
    {
        if (!$this->selectedUjianId) {
            return null;
        }

        $ujian = Ujian::with(['mapel', 'guru', 'kelas', 'bankSoal' => fn ($q) => $q->withCount('soals')])
            ->find($this->selectedUjianId);

        if ($ujian && $ujian->status === 'ONGOING') {
            $ujian->autoCloseExpiredSessions();
        }

        return $ujian;
    }

    public function getPesertasListProperty()
    {
        $ujian = $this->activeUjian;
        if (!$ujian) {
            return collect();
        }

        $query = $ujian->pesertas()
            ->with(['siswa.kelas', 'siswa.ruangUjian', 'user', 'ujianSesi.jawabans', 'ditandaiCurangOleh'])
            ->join('siswas', 'ujian_pesertas.siswa_id', '=', 'siswas.id')
            ->select('ujian_pesertas.*');

        if (!empty($this->search)) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('siswas.nama', 'like', $term)
                  ->orWhere('siswas.nis', 'like', $term);
            });
        }

        if ($this->filterStatus === 'PELANGGARAN') {
            $query->where(function ($pq) {
                $pq->where('ujian_pesertas.is_curang', true)
                   ->orWhereHas('ujianSesi', function ($q) {
                       $q->where('jumlah_pelanggaran', '>', 0);
                   });
            });
        } elseif ($this->filterStatus !== 'all') {
            $query->where('ujian_pesertas.status', $this->filterStatus);
        }

        if (!empty($this->filterKelas)) {
            $query->where('siswas.kelas_id', $this->filterKelas);
        }

        return $query->orderBy('siswas.nama', 'asc')->get();
    }

    /**
     * Mulai sesi ujian & rilis token akses 10 menit
     */
    public function mulaiUjian(): void
    {
        $ujian = $this->activeUjian;
        if (!$ujian) return;

        if ($ujian->isJadwalBerakhir()) {
            $this->flashType = 'warning';
            $this->flashMessage = 'Waktu jadwal ujian telah habis. Rilis token sudah ditutup.';
            return;
        }

        $token = $ujian->startExam();
        $ujian->syncPesertaFromKelas();

        $this->flashType = 'success';
        $this->flashMessage = "Sesi ujian dimulai! Token Akses: {$token} (Aktif 10 menit).";
    }

    /**
     * Rilis / perbarui token akses 6 karakter baru (10 menit)
     */
    public function rilisTokenBaru(): void
    {
        $ujian = $this->activeUjian;
        if (!$ujian) return;

        if ($ujian->isJadwalBerakhir()) {
            $this->flashType = 'warning';
            $this->flashMessage = 'Waktu jadwal ujian telah habis. Rilis token sudah ditutup.';
            return;
        }

        $newToken = $ujian->refreshToken();

        $this->flashType = 'success';
        $this->flashMessage = "Token baru berhasil dirilis: {$newToken} (Aktif 10 menit ke depan).";
    }

    /**
     * Sinkronkan daftar peserta dari rombel kelas ujian
     */
    public function syncPesertaKelas(): void
    {
        $ujian = $this->activeUjian;
        if (!$ujian) return;

        $count = $ujian->syncPesertaFromKelas();

        $this->flashType = 'success';
        $this->flashMessage = "Sinkronisasi selesai ({$count} peserta baru ditambahkan dari rombel kelas).";
    }

    /**
     * Tutup sesi pelaksanaan ujian secara keseluruhan
     */
    public function selesaikanUjian(): void
    {
        if (! Auth::user()?->isAdmin()) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Aksi menutup pelaksanaan ujian hanya dapat dilakukan oleh Admin.';
            return;
        }

        $ujian = $this->activeUjian;
        if (!$ujian) return;

        $ujian->finishExam();

        $this->flashType = 'info';
        $this->flashMessage = "Pelaksanaan ujian telah ditutup dan seluruh lembar jawaban dikoreksi otomatis.";
    }

    /**
     * Reset login akun siswa berdasarkan siswa_id (untuk siswa yang belum memiliki sesi)
     */
    public function resetLoginSiswaById(int $siswaId): void
    {
        $siswa = Siswa::with('user')->find($siswaId);
        if (!$siswa) return;

        if ($siswa->user) {
            $siswa->user->resetDeviceLogin();
        }

        $this->flashType = 'success';
        $this->flashMessage = "Kunci perangkat untuk {$siswa->nama} berhasil di-reset.";
    }

    /**
     * Reset login & buka kunci sesi siswa (tanpa menghapus jawaban tersimpan)
     */
    public function resetSesiSiswa(int $pesertaId): void
    {
        $peserta = UjianPeserta::with(['ujianSesi', 'siswa.user', 'user'])->find($pesertaId);
        if (!$peserta) return;

        // Lepas kunci sesi perangkat aktif pada akun siswa
        $targetUser = $peserta->user ?: $peserta->siswa?->user;
        if ($targetUser) {
            $targetUser->resetDeviceLogin();
        }

        $sesi = $peserta->ujianSesi;
        $wasLocked = $sesi && ((int) $sesi->jumlah_pelanggaran >= 3);

        if ($peserta->status === 'SELESAI') {
            $peserta->update([
                'status' => 'SEDANG_MENGERJAKAN',
                'waktu_selesai' => null,
            ]);
        }

        if ($sesi) {
            $waktuSelesaiBaru = $sesi->waktu_selesai;
            if (!$waktuSelesaiBaru || now()->addMinutes(10)->greaterThan($waktuSelesaiBaru)) {
                $waktuSelesaiBaru = now()->addMinutes(15);
            }

            $sesi->update([
                'status' => 'mengerjakan',
                'submitted_at' => null,
                'waktu_selesai' => $waktuSelesaiBaru,
                'jumlah_pelanggaran' => 0,
                'device_token' => null,
            ]);
        }

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'success';
        if ($wasLocked) {
            $this->flashMessage = "Kunci pelanggaran pindah tab untuk {$nama} berhasil dibuka. Siswa dapat langsung melanjutkan pengerjaan ujian.";
        } else {
            $this->flashMessage = "Login & kunci perangkat {$nama} berhasil di-reset. Siswa dapat langsung login dari perangkat baru.";
        }
    }

    /**
     * Reset total ujian siswa: hapus semua jawaban, reset waktu mulai, waktu selesai, dan status kembali ke awal (Belum Mulai).
     */
    public function resetUjianSiswaTotal(int $pesertaId): void
    {
        if (! Auth::user()?->isAdmin()) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Aksi reset total ujian hanya dapat dilakukan oleh Admin.';
            return;
        }

        $peserta = UjianPeserta::with(['ujianSesi.jawabans', 'siswa.user', 'user'])->find($pesertaId);
        if (!$peserta) return;

        // Lepas device token
        $targetUser = $peserta->user ?: $peserta->siswa?->user;
        if ($targetUser) {
            $targetUser->resetDeviceLogin();
        }

        // Hapus atau reset sesi
        if ($peserta->ujianSesi) {
            $sesi = $peserta->ujianSesi;
            $sesi->jawabans()->delete();
            $sesi->delete();
        }

        $peserta->update([
            'status' => 'BELUM_MULAI',
            'is_curang' => false,
            'catatan_curang' => null,
            'ditandai_curang_at' => null,
            'ditandai_curang_by' => null,
            'ujian_sesi_id' => null,
            'nilai' => null,
            'waktu_mulai' => null,
            'waktu_selesai' => null,
        ]);

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'success';
        $this->flashMessage = "Ujian untuk {$nama} berhasil di-reset total dari nol. Jawaban & waktu pengerjaan telah dibersihkan.";
    }

    /**
     * Tambah waktu pengerjaan siswa (+10 menit default)
     */
    public function tambahWaktuSiswa(int $pesertaId, int $menit = 10): void
    {
        if (! Auth::user()?->isAdmin()) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Aksi penambahan waktu pengerjaan hanya dapat dilakukan oleh Admin.';
            return;
        }

        $peserta = UjianPeserta::with(['ujianSesi', 'siswa'])->find($pesertaId);
        if (!$peserta || !$peserta->ujianSesi) return;

        $sesi = $peserta->ujianSesi;
        $baseTime = ($sesi->waktu_selesai && $sesi->waktu_selesai->isFuture()) ? $sesi->waktu_selesai : now();
        $newEndTime = $baseTime->copy()->addMinutes($menit);

        $sesi->update([
            'waktu_selesai' => $newEndTime,
            'durasi_menit' => ((int) $sesi->durasi_menit) + $menit,
            'status' => 'mengerjakan',
        ]);

        if ($peserta->status === 'SELESAI') {
            $peserta->update(['status' => 'SEDANG_MENGERJAKAN']);
        }

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'success';
        $this->flashMessage = "Waktu pengerjaan {$nama} ditambah +{$menit} menit (hingga {$newEndTime->format('H:i')} WIB).";
    }

    /**
     * Paksa selesaikan ujian siswa secara manual
     */
    public function paksaSelesaiSiswa(int $pesertaId): void
    {
        if (! Auth::user()?->isAdmin()) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Aksi menyelesaikan ujian siswa secara paksa hanya dapat dilakukan oleh Admin.';
            return;
        }

        $peserta = UjianPeserta::with(['ujianSesi', 'siswa'])->find($pesertaId);
        if (!$peserta) return;

        $sesi = $peserta->ujianSesi;
        if ($sesi && !$sesi->isSelesai()) {
            $sesi->koreksiDanSelesaikan();
        } else {
            $peserta->update([
                'status' => 'SELESAI',
                'waktu_selesai' => now(),
                'nilai' => $peserta->nilai ?? 0,
            ]);
        }

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'info';
        $this->flashMessage = "Ujian untuk {$nama} telah diselesaikan secara manual.";
    }

    public function getSelectedPesertaProperty(): ?UjianPeserta
    {
        if (!$this->selectedPesertaId) {
            return null;
        }

        return UjianPeserta::with([
            'siswa.kelas',
            'ujianSesi.jawabans.soal.opsiJawabans',
        ])->find($this->selectedPesertaId);
    }

    public function bukaLembarJawaban(int $pesertaId): void
    {
        $this->selectedPesertaId = $pesertaId;
    }

    public function tutupLembarJawaban(): void
    {
        $this->selectedPesertaId = null;
    }

    public function getCurangPesertaProperty(): ?UjianPeserta
    {
        if (! $this->curangPesertaId) {
            return null;
        }

        return UjianPeserta::with(['siswa.kelas', 'ujian.mapel', 'ujianSesi', 'ditandaiCurangOleh'])
            ->find($this->curangPesertaId);
    }

    public function bukaModalCurang(int $pesertaId): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isGuru() && ! $user->isAdmin())) {
            return;
        }

        $peserta = UjianPeserta::with(['ujianSesi'])->find($pesertaId);
        if (! $peserta) {
            return;
        }

        $this->curangPesertaId = $peserta->id;
        $this->curangCatatan = (string) ($peserta->catatan_curang ?? '');
        $this->curangKunciSesi = false;
        $this->resetErrorBag('curangCatatan');
    }

    public function tutupModalCurang(): void
    {
        $this->curangPesertaId = null;
        $this->curangCatatan = '';
        $this->curangKunciSesi = false;
        $this->resetErrorBag('curangCatatan');
    }

    public function simpanTandaiCurang(): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isGuru() && ! $user->isAdmin())) {
            return;
        }

        $peserta = UjianPeserta::with(['siswa', 'ujianSesi'])->find($this->curangPesertaId);
        if (! $peserta) {
            $this->tutupModalCurang();
            return;
        }

        $this->validate([
            'curangCatatan' => 'required|string|min:3|max:500',
        ], [
            'curangCatatan.required' => 'Silakan pilih atau tuliskan alasan/keterangan kecurangan siswa.',
            'curangCatatan.min' => 'Keterangan kecurangan minimal 3 karakter.',
        ]);

        $peserta->tandaiCurang($this->curangCatatan, $user->id, $this->curangKunciSesi);
        $peserta->refresh();

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'warning';
        $this->flashMessage = $this->curangKunciSesi && $peserta->ujianSesi
            ? "{$nama} ditandai curang dan lembar ujiannya telah dikunci sementara."
            : "{$nama} berhasil ditandai curang ({$peserta->catatan_curang}).";

        $this->tutupModalCurang();
    }

    public function batalkanTandaiCurang(?int $pesertaId = null): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isGuru() && ! $user->isAdmin())) {
            return;
        }

        $targetId = $pesertaId ?: $this->curangPesertaId;
        $peserta = $targetId ? UjianPeserta::with('siswa')->find($targetId) : null;
        if (! $peserta) {
            $this->tutupModalCurang();
            return;
        }

        $peserta->batalTandaiCurang();

        $nama = $peserta->siswa?->nama ?: 'Siswa';
        $this->flashType = 'info';
        $this->flashMessage = "Penandaan curang untuk {$nama} telah dibatalkan.";
        $this->tutupModalCurang();
    }

    public function getTugasJadwalHariIniProperty()
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return JadwalRuang::query()
            ->hariIni()
            ->forUser($user)
            ->with(['ruangUjian', 'ujian.mapel', 'ujian.kelas', 'pengawas', 'pengawasPendamping'])
            ->orderBy('sesi_ke')
            ->orderBy('waktu_mulai')
            ->get();
    }

    public function rilisTokenJadwal(int $jadwalId): void
    {
        $jadwal = JadwalRuang::find($jadwalId);
        if (! $jadwal) {
            return;
        }

        $token = $jadwal->rilisToken();
        $namaRuang = $jadwal->ruangUjian?->nama_ruang ?: 'Ruang Ujian';
        $this->flashType = 'success';
        $this->flashMessage = "Token {$namaRuang} (Sesi {$jadwal->sesi_ke}) berhasil dirilis: {$token} (Aktif 10 menit)";

        // Otomatis arahkan view ke ruang ini
        $this->pilihRuang($jadwal->ruang_ujian_id);
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('pengawas.login');
    }

    public function render()
    {
        if (!Auth::check()) {
            return view('livewire.pengawas.portal-pengawas', [
                'user' => null,
                'tugasJadwalHariIni' => collect(),
                'daftarSesiRuang' => collect(),
                'activeJadwalRuang' => null,
                'pesertasSesiRuang' => collect(),
                'daftarRuang' => collect(),
                'activeRuang' => null,
                'pesertasRuang' => collect(),
                'daftarUjian' => collect(),
                'activeUjian' => null,
                'pesertas' => collect(),
            ]);
        }

        return view('livewire.pengawas.portal-pengawas', [
            'user' => Auth::user(),
            'tugasJadwalHariIni' => $this->tugasJadwalHariIni,
            'daftarSesiRuang' => $this->daftarSesiRuang,
            'activeJadwalRuang' => $this->activeJadwalRuang,
            'pesertasSesiRuang' => $this->pesertasSesiRuangList,
            'daftarRuang' => $this->daftarRuang,
            'activeRuang' => $this->activeRuang,
            'pesertasRuang' => $this->pesertasRuangList,
            'daftarUjian' => $this->daftarUjian,
            'activeUjian' => $this->activeUjian,
            'pesertas' => $this->pesertasList,
        ]);
    }
}

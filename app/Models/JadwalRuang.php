<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class JadwalRuang extends Model
{
    use HasFactory;

    protected $table = 'jadwal_ruangs';

    public const TOKEN_EXPIRY_MINUTES = 10;

    // Properti runtime untuk pengelompokan sesi gandeng di UI (tidak disimpan ke database)
    public bool $is_sesi_gandeng = false;
    public ?self $gandeng_jr = null;
    public ?string $label_sesi_gandeng = null;
    public ?string $jam_jadwal_gandeng = null;
    public ?string $daftar_mapel_gandeng = null;

    protected static function booted(): void
    {
        static::saved(function (JadwalRuang $jadwal) {
            if ($jadwal->ujian_id) {
                $jadwal->ujians()->syncWithoutDetaching([$jadwal->ujian_id]);
            }
        });
    }

    protected $fillable = [
        'ruang_ujian_id',
        'ujian_id',
        'pengawas_id',
        'pengawas_pendamping_id',
        'tanggal',
        'sesi_ke',
        'waktu_mulai',
        'waktu_selesai',
        'token_ruang',
        'token_generated_at',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'token_generated_at' => 'datetime',
        ];
    }

    // ==========================================
    // RELASI ELOQUENT
    // ==========================================

    public function ruangUjian(): BelongsTo
    {
        return $this->belongsTo(RuangUjian::class, 'ruang_ujian_id');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function ujians(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'jadwal_ruang_ujian', 'jadwal_ruang_id', 'ujian_id')
            ->withPivot('urutan')
            ->withTimestamps()
            ->orderBy('jadwal_ruang_ujian.urutan')
            ->orderBy('ujians.id');
    }

    public function ujianSesis(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UjianSesi::class, 'jadwal_ruang_id');
    }

    /**
     * Apakah jadwal ruangan ini menggunakan Mode ANBK (otomatis mendeteksi ujian sesuai kelas peserta tanpa mapping manual).
     */
    public function isModeAnbk(): bool
    {
        return $this->ujians()->doesntExist() && empty($this->ujian_id);
    }

    /**
     * Ambil seluruh agenda ujian yang terkait dengan jadwal ruangan ini (terurut sesuai urutan subtest).
     * Jika tidak di-setting manual (Mode ANBK), sistem otomatis mendeteksi ujian yang aktif untuk kelas peserta di ruangan ini.
     */
    public function getAllUjians(): Collection
    {
        $collection = $this->ujians()
            ->with(['mapel', 'kelas', 'bankSoal'])
            ->get();

        if ($this->ujian_id && ! $collection->contains('id', $this->ujian_id) && $this->ujian) {
            $collection->prepend($this->ujian->loadMissing(['mapel', 'kelas', 'bankSoal']));
        }

        // MODE ANBK: Jika tidak ada mapping manual, ambil ujian aktif hari ini / sesi ini untuk kelas peserta di ruangan ini
        if ($collection->isEmpty()) {
            $collection = $this->getAutoDetectedUjians();
        }

        return $collection;
    }

    /**
     * Deteksi otomatis ujian aktif berdasarkan daftar kelas siswa yang ada di ruangan ini (Konsep ANBK).
     */
    public function getAutoDetectedUjians(): Collection
    {
        $ruang = $this->ruangUjian ?: RuangUjian::find($this->ruang_ujian_id);
        if (! $ruang) {
            return collect();
        }

        $kelasIds = $ruang->siswas()
            ->where('is_active', true)
            ->pluck('kelas_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $query = Ujian::query()
            ->with(['mapel', 'kelas', 'bankSoal'])
            ->whereIn('status', ['SCHEDULED', 'ONGOING'])
            // Ujian yang sudah di-mapping manual ke JadwalRuang hanya berjalan di JadwalRuang-nya masing-masing
            ->whereDoesntHave('jadwalRuangs')
            ->whereDoesntHave('jadwalRuangsMulti');

        if ($this->tanggal) {
            $query->where(function ($q) {
                $q->whereDate('tanggal', $this->tanggal)
                  ->orWhere(function ($nq) {
                      $nq->whereNull('tanggal')
                         ->whereNotIn('tipe_ujian', [Ujian::TIPE_TENGAH_SEMESTER, Ujian::TIPE_AKHIR_SEMESTER]);
                  });
            });
        }

        if (! empty($kelasIds)) {
            $query->where(function ($q) use ($kelasIds, $ruang) {
                $q->whereHas('kelas', fn ($kq) => $kq->whereIn('kelas.id', $kelasIds))
                  ->orWhereHas('pesertas', fn ($pq) => $pq->whereIn('siswa_id', $ruang->siswas()->pluck('id')));
            });
        }

        $candidates = $query->orderBy('waktu_mulai', 'asc')->orderBy('id', 'asc')->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $sesiKeInt = (int) ($this->sesi_ke ?: 1);

        // Helper regex untuk mendeteksi nomor sesi dari judul ujian (misal: "H2 S1 X", "H1 S2", "Sesi 2", "SESI 3", "S-2", dsb)
        $extractSesiFromName = function (string $nama): ?int {
            if (preg_match('/(?:^|[\s_\-\(\[\.\,\/])(?:H\d+\s*)?(?:S|Sesi)[\s\-_]*(\d+)(?:$|[\s_\-\)\]\.\,\/])/i', $nama, $m)) {
                return (int) $m[1];
            }
            return null;
        };

        // 1. Prioritas Utama: Jika nama ujian secara eksplisit memuat nomor sesi (misal "H2 S1", "H2 S2", "H2 S3")
        $namedExactMatches = $candidates->filter(fn (Ujian $u) => $extractSesiFromName($u->nama_ujian) === $sesiKeInt);
        if ($namedExactMatches->isNotEmpty()) {
            return $namedExactMatches->values();
        }

        // 2. Eksklusi: Jika jadwal ini Sesi 2, JANGAN PERNAH masukkan ujian yang jelas-jelas bertuliskan Sesi 1 atau Sesi 3
        $candidates = $candidates->filter(function (Ujian $u) use ($extractSesiFromName, $sesiKeInt) {
            $named = $extractSesiFromName($u->nama_ujian);
            return $named === null || $named === $sesiKeInt;
        });

        if ($candidates->isEmpty()) {
            return collect();
        }

        // 3. Filter Waktu Pelaksanaan ($this->waktu_mulai & $this->waktu_selesai)
        if ($this->waktu_mulai && $this->waktu_selesai) {
            $mulaiSesi = strtotime("1970-01-01 {$this->waktu_mulai}");
            $selesaiSesi = strtotime("1970-01-01 {$this->waktu_selesai}");

            $timeMatches = $candidates->filter(function (Ujian $u) use ($mulaiSesi, $selesaiSesi) {
                if (! $u->waktu_mulai) {
                    return true;
                }

                $mulaiUjian = strtotime("1970-01-01 {$u->waktu_mulai}");
                $selesaiUjian = $u->waktu_selesai
                    ? strtotime("1970-01-01 {$u->waktu_selesai}")
                    : ($mulaiUjian + (($u->durasi_menit ?: 60) * 60));

                // A. Jam mulai ujian sama persis atau toleransi selisih <= 10 menit
                if (abs($mulaiUjian - $mulaiSesi) <= 600) {
                    return true;
                }

                // B. Ujian dimulai di dalam jendela waktu sesi ini
                if ($mulaiUjian >= $mulaiSesi && $mulaiUjian < $selesaiSesi) {
                    return true;
                }

                // C. Ujian selesai sebelum atau tepat pada jam mulai sesi (misal Sesi 1 selesai 08:30 <= 08:30)
                if ($selesaiUjian <= $mulaiSesi) {
                    return false;
                }

                // D. Ujian baru dimulai setelah sesi ini selesai (misal Sesi 3 mulai 10:00 >= 09:30)
                if ($mulaiUjian >= $selesaiSesi) {
                    return false;
                }

                // E. Jika overlap, jangan izinkan ujian yang mulainya jauh lebih awal (>= 30 menit sebelum sesi mulai)
                if ($mulaiSesi - $mulaiUjian >= 1800) {
                    return false;
                }

                return true;
            });

            if ($timeMatches->isNotEmpty()) {
                return $timeMatches->values();
            }

            // Jika ada rentang jam sesi tetapi tidak ada ujian yang cocok, return kosong (jangan dump sesi lain!)
            return collect();
        }

        return $candidates->values();
    }

    /**
     * Cari pasangan jadwal ruang yang gandeng (ruang & tanggal sama, selisih waktu <= 15 menit).
     */
    public function getGandengPair(): ?self
    {
        if (! $this->ruang_ujian_id || ! $this->tanggal) {
            return null;
        }

        $candidates = static::where('ruang_ujian_id', $this->ruang_ujian_id)
            ->where('id', '!=', $this->id)
            ->whereDate('tanggal', $this->tanggal)
            ->where(function ($q) {
                $q->where('sesi_ke', $this->sesi_ke + 1)
                  ->orWhere('sesi_ke', $this->sesi_ke - 1);
            })
            ->get();

        foreach ($candidates as $cand) {
            // Jika pengawas berbeda, bukan sesi gandeng
            if ($this->pengawas_id && $cand->pengawas_id && (int) $this->pengawas_id !== (int) $cand->pengawas_id) {
                continue;
            }

            $first = $this->sesi_ke < $cand->sesi_ke ? $this : $cand;
            $second = $this->sesi_ke < $cand->sesi_ke ? $cand : $this;

            // Sesi genap (misal Sesi 2) tidak boleh gandeng dengan sesi ganjil berikutnya (Sesi 3) jika Sesi 1 ada di ruang & hari yang sama
            if (((int) $first->sesi_ke % 2 === 0) && ((int) $second->sesi_ke === (int) $first->sesi_ke + 1)) {
                $hasPrevOdd = static::where('ruang_ujian_id', $this->ruang_ujian_id)
                    ->whereDate('tanggal', $this->tanggal)
                    ->where('sesi_ke', $first->sesi_ke - 1)
                    ->exists();
                if ($hasPrevOdd) {
                    continue;
                }
            }

            $end1 = $first->waktu_selesai ? strtotime((string) $first->waktu_selesai) : null;
            $start2 = $second->waktu_mulai ? strtotime((string) $second->waktu_mulai) : null;

            if ($end1 && $start2) {
                $diffMinutes = ($start2 - $end1) / 60;
                if ($diffMinutes >= 0 && $diffMinutes <= 15) {
                    return $cand;
                }
            } elseif ((int) $second->sesi_ke === (int) $first->sesi_ke + 1) {
                return $cand;
            }
        }

        return null;
    }

    /**
     * Ambil daftar subtest (agenda soal) di sesi ruangan ini yang diperuntukkan bagi kelas siswa.
     */
    public function getSubtestsForSiswa(?Siswa $siswa): Collection
    {
        $all = $this->getAllUjians();
        if (! $siswa) {
            return collect();
        }

        return $all->filter(function (Ujian $u) use ($siswa) {
            if ($siswa->kelas_id && $u->kelas->contains('id', $siswa->kelas_id)) {
                return true;
            }

            return UjianPeserta::where('ujian_id', $u->id)
                ->where(function ($q) use ($siswa) {
                    $q->where('siswa_id', $siswa->id);
                    if ($siswa->user_id) {
                        $q->orWhere('user_id', $siswa->user_id);
                    }
                })
                ->exists();
        })->values();
    }

    /**
     * Cari subtest berikutnya setelah ujian saat ini pada sesi jadwal ruang yang sama,
     * tanpa siswa perlu memasukkan token ulang.
     */
    public function getNextSubtestForSiswa(int $currentUjianId, ?Siswa $siswa): ?Ujian
    {
        if (! $siswa || $this->isJadwalBerakhir()) {
            return null;
        }

        $subtests = $this->getSubtestsForSiswa($siswa);
        $gandengPair = $this->getGandengPair();
        if ($gandengPair && (int) $gandengPair->sesi_ke > (int) $this->sesi_ke) {
            $subtests = $subtests->merge($gandengPair->getSubtestsForSiswa($siswa))->unique('id')->values();
        }
        $currentIndex = $subtests->search(fn (Ujian $u) => (int) $u->id === $currentUjianId);
        if ($currentIndex === false) {
            return null;
        }

        $selesaiIds = UjianPeserta::where(function ($q) use ($siswa) {
            $q->where('siswa_id', $siswa->id);
            if ($siswa->user_id) {
                $q->orWhere('user_id', $siswa->user_id);
            }
        })->where('status', 'SELESAI')->pluck('ujian_id')->all();

        foreach ($subtests->slice($currentIndex + 1) as $candidate) {
            if (in_array($candidate->status, ['COMPLETED', 'CANCELLED'], true) || $candidate->isJadwalBerakhir()) {
                continue;
            }
            if (in_array($candidate->id, $selesaiIds, true)) {
                continue;
            }
            if (! $candidate->bankSoal || $candidate->bankSoal->soals()->count() === 0) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Ambil daftar siswa di ruang ini yang menjadi peserta untuk sesi jadwal ini.
     */
    public function getSiswasForSession(): Collection
    {
        $ruang = $this->ruangUjian;
        if (! $ruang) {
            return collect();
        }

        $siswas = Siswa::with(['kelas', 'user'])
            ->where('ruang_ujian_id', $ruang->id)
            ->where('is_active', true)
            ->orderBy('kelas_id', 'asc')
            ->orderBy('nama', 'asc')
            ->get();

        $ujians = $this->getAllUjians();
        $allowedKelasIds = $ujians->flatMap(fn (Ujian $u) => $u->kelas->pluck('id'))->filter()->unique()->values()->all();

        if (! empty($allowedKelasIds)) {
            $filtered = $siswas->whereIn('kelas_id', $allowedKelasIds)->values();
            if ($filtered->isNotEmpty()) {
                return $filtered;
            }
        }

        return $siswas;
    }

    /**
     * Hitung statistik kehadiran peserta riil pada sesi jadwal ruang ini (unik per siswa, mendukung multi-subtest).
     */
    public function computeAttendanceStats(): array
    {
        $siswas = $this->getSiswasForSession();
        $seharusnya = $siswas->count();
        $ujianIds = $this->getAllUjians()->pluck('id')->all();

        if ($seharusnya === 0 || empty($ujianIds)) {
            return [
                'seharusnya' => $seharusnya,
                'hadir' => $seharusnya,
                'tidak_hadir' => 0,
                'usernames_tidak_hadir' => [],
            ];
        }

        $hadirSiswaIds = UjianPeserta::whereIn('ujian_id', $ujianIds)
            ->whereIn('siswa_id', $siswas->pluck('id')->all())
            ->whereIn('status', ['SEDANG_MENGERJAKAN', 'SELESAI'])
            ->distinct()
            ->pluck('siswa_id')
            ->all();

        if (empty($hadirSiswaIds) && $this->status === 'SCHEDULED') {
            return [
                'seharusnya' => $seharusnya,
                'hadir' => $seharusnya,
                'tidak_hadir' => 0,
                'usernames_tidak_hadir' => [],
            ];
        }

        $absentSiswas = $siswas->reject(fn (Siswa $s) => in_array((int) $s->id, array_map('intval', $hadirSiswaIds), true));
        $hadir = count(array_unique(array_map('intval', $hadirSiswaIds)));
        $tidakHadir = $absentSiswas->count();

        return [
            'seharusnya' => $seharusnya,
            'hadir' => $hadir,
            'tidak_hadir' => $tidakHadir,
            'usernames_tidak_hadir' => $absentSiswas
                ->map(fn (Siswa $s) => $s->nis ?: ($s->user?->nip ?: "SISWA-{$s->id}"))
                ->values()
                ->all(),
        ];
    }

    /**
     * Ringkasan catatan siswa yang ditandai curang oleh pengawas pada sesi ini (untuk prefill Berita Acara).
     */
    public function getCurangNotesSummary(): ?string
    {
        $ujianIds = $this->getAllUjians()->pluck('id')->all();
        $siswaIds = $this->getSiswasForSession()->pluck('id')->all();
        if (empty($ujianIds) || empty($siswaIds)) {
            return null;
        }

        $flagged = UjianPeserta::with(['siswa', 'ujian.mapel'])
            ->whereIn('ujian_id', $ujianIds)
            ->whereIn('siswa_id', $siswaIds)
            ->where('is_curang', true)
            ->orderBy('ditandai_curang_at')
            ->get();

        if ($flagged->isEmpty()) {
            return null;
        }

        $items = $flagged->map(function (UjianPeserta $p) {
            $nama = $p->siswa?->nama ?: 'Siswa';
            $nis = $p->siswa?->nis ? " ({$p->siswa->nis})" : '';
            $alasan = $p->catatan_curang ?: 'Terindikasi curang';
            return "{$nama}{$nis}: {$alasan}";
        })->implode('; ');

        return "Terdapat {$flagged->count()} peserta ditandai curang oleh pengawas: {$items}.";
    }

    /**
     * Tutup sesi ruangan secara manual & tandai COMPLETED tanpa menghapus data/riwayat/BAP.
     */
    public function selesaikanSesi(): void
    {
        $this->update(['status' => 'COMPLETED']);
    }

    public function syncOrderedUjians(array $ujianIds, bool $detaching = true): void
    {
        $syncData = [];
        $pos = 1;
        foreach ($ujianIds as $id) {
            $intId = (int) $id;
            if ($intId > 0 && ! isset($syncData[$intId])) {
                $syncData[$intId] = ['urutan' => $pos++];
            }
        }

        $this->syncPivotUjianData($syncData, $detaching);
    }

    /**
     * Sinkronisasi ujian berdasarkan tahapan subtest: setiap tahap (baris 1, 2, dst)
     * bisa berisi banyak ujian lintas kelas dengan nilai urutan tahap yang sama.
     *
     * @param  array<int, array<int, int|string>>  $stages
     */
    public function syncSubtestStages(array $stages, bool $detaching = true): void
    {
        $syncData = [];
        $stageNum = 1;

        foreach ($stages as $stageUjianIds) {
            $addedInStage = false;
            foreach ((array) $stageUjianIds as $id) {
                $intId = (int) $id;
                if ($intId > 0 && ! isset($syncData[$intId])) {
                    $syncData[$intId] = ['urutan' => $stageNum];
                    $addedInStage = true;
                }
            }
            if ($addedInStage) {
                $stageNum++;
            }
        }

        $this->syncPivotUjianData($syncData, $detaching);
    }

    protected function syncPivotUjianData(array $syncData, bool $detaching = true): void
    {
        if ($detaching) {
            $this->ujians()->sync($syncData);
        } else {
            $this->ujians()->syncWithoutDetaching($syncData);
        }

        $firstId = array_key_first($syncData);
        if ($firstId !== null && (int) $this->ujian_id !== $firstId) {
            $this->updateQuietly(['ujian_id' => $firstId]);
        } elseif ($firstId === null && $detaching && $this->ujian_id !== null) {
            $this->updateQuietly(['ujian_id' => null]);
        }
    }

    public function getDaftarNamaUjianAttribute(): string
    {
        $ujians = $this->getAllUjians();
        if ($ujians->isEmpty()) {
            return $this->isModeAnbk() ? 'Mode ANBK (Otomatis Lintas Kelas)' : '-';
        }

        return $ujians->map(fn (Ujian $u) => $u->nama_ujian)->join(', ');
    }

    /**
     * Dapatkan label tipe ujian gabungan untuk agenda di jadwal ruangan ini
     * Contoh: 'Sumatif Akhir Semester (SAS) Ganjil', 'Sumatif Tengah Semester (STS) Genap'
     */
    public function getLabelTipeUjianAttribute(): string
    {
        $ujians = $this->getAllUjians();
        $date = $this->tanggal ?: now();
        $month = (int) $date->format('n');
        $semester = ($month >= 7 && $month <= 12) ? 'Ganjil' : 'Genap';

        if ($ujians->isEmpty()) {
            return $this->ujian ? $this->ujian->getTipeLabel($date) : "Sumatif Akhir Semester (SAS) {$semester}";
        }

        $labels = $ujians->map(fn (Ujian $u) => $u->getTipeLabel($date))->filter()->unique()->values();

        return $labels->isNotEmpty() ? $labels->join(' / ') : "Sumatif Akhir Semester (SAS) {$semester}";
    }

    /**
     * Dapatkan format tahun pelajaran (contoh: 2026/2027) sesuai tanggal pelaksanaan sesi
     */
    public function getTahunPelajaran(): string
    {
        $date = $this->tanggal ?: now();
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');
        if ($month >= 7) {
            return $year . '/' . ($year + 1);
        }
        return ($year - 1) . '/' . $year;
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_id');
    }

    public function pengawasPendamping(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_pendamping_id');
    }

    public function beritaAcaras(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BeritaAcara::class, 'jadwal_ruang_id');
    }

    // ==========================================
    // METODE TOKEN & STATUS SESI
    // ==========================================

    /**
     * Rilis / perbarui token masuk untuk jadwal sesi ruang ini (berlaku 10 menit).
     * Otomatis mengaktifkan status jadwal menjadi ONGOING, menyinkronkan token ke RuangUjian,
     * serta memastikan semua Ujian terkait dan peserta tersinkronkan.
     */
    public function rilisToken(): string
    {
        $token = RuangUjian::generateUniqueToken();
        $now = now();

        $this->update([
            'token_ruang' => $token,
            'token_generated_at' => $now,
            'status' => 'ONGOING',
        ]);

        // Sinkronkan ke Ruang Ujian induk
        if ($this->ruangUjian) {
            $this->ruangUjian->update([
                'token_ruang' => $token,
                'token_generated_at' => $now,
            ]);
        }

        // Sinkronkan status semua ujian terkait pada sesi ruangan ini
        foreach ($this->getAllUjians() as $ujianItem) {
            if ($ujianItem->status === 'SCHEDULED') {
                $ujianItem->update([
                    'status' => 'ONGOING',
                    'token_generated_at' => $now,
                ]);
            }
            $ujianItem->syncPesertaFromKelas();
        }

        return $token;
    }

    public function isTokenExpired(): bool
    {
        if (empty($this->token_ruang) || ! $this->token_generated_at) {
            return true;
        }

        if ($this->status === 'COMPLETED' || $this->isJadwalBerakhir()) {
            return true;
        }

        return now()->greaterThan($this->token_generated_at->copy()->addMinutes(self::TOKEN_EXPIRY_MINUTES));
    }

    public function isTokenActive(): bool
    {
        return ! empty($this->token_ruang) && ! $this->isTokenExpired();
    }

    public function sisaDetikToken(): int
    {
        if (! $this->isTokenActive() || ! $this->token_generated_at) {
            return 0;
        }

        $expiredAt = $this->token_generated_at->copy()->addMinutes(self::TOKEN_EXPIRY_MINUTES);

        return max(0, (int) now()->diffInSeconds($expiredAt, false));
    }

    public function sisaWaktuTokenFormatted(): string
    {
        if (empty($this->token_ruang)) {
            return 'Belum dirilis';
        }

        if (! $this->isTokenActive()) {
            return 'Kedaluwarsa';
        }

        $s = $this->sisaDetikToken();

        return sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
    }

    /**
     * Memeriksa apakah waktu jadwal telah terlewat.
     */
    public function isJadwalBerakhir(): bool
    {
        if (in_array($this->status, ['COMPLETED', 'CANCELLED'], true)) {
            return true;
        }

        if ($this->tanggal && $this->waktu_selesai) {
            $tglStr = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y-m-d') : substr((string) $this->tanggal, 0, 10);
            $selesai = Carbon::parse("{$tglStr} {$this->waktu_selesai}");

            return now()->greaterThan($selesai);
        }

        return false;
    }

    /**
     * Memeriksa apakah saat ini belum memasuki waktu jadwal pelaksanaan sesi.
     */
    public function isBelumMasukJadwal(): bool
    {
        if (! $this->tanggal) {
            return false;
        }

        $tglStr = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y-m-d') : substr((string) $this->tanggal, 0, 10);

        if ($this->waktu_mulai) {
            $mulai = Carbon::parse("{$tglStr} {$this->waktu_mulai}");
            return now()->lessThan($mulai);
        }

        $tglMulai = Carbon::parse($tglStr)->startOfDay();
        return now()->lessThan($tglMulai);
    }

    /**
     * Memeriksa apakah saat ini sudah masuk jadwal dan belum berakhir (layak rilis token).
     */
    public function isSudahMasukJadwal(): bool
    {
        return ! $this->isBelumMasukJadwal() && ! $this->isJadwalBerakhir();
    }

    /**
     * Memeriksa apakah saat ini berada dalam rentang waktu pelaksanaan jadwal ini.
     */
    public function isSedangBerlangsung(): bool
    {
        if ($this->status === 'ONGOING') {
            return true;
        }

        if ($this->status !== 'SCHEDULED' || ! $this->tanggal) {
            return false;
        }

        $tglStr = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y-m-d') : substr((string) $this->tanggal, 0, 10);
        $mulai = $this->waktu_mulai ? Carbon::parse("{$tglStr} {$this->waktu_mulai}") : null;
        $selesai = $this->waktu_selesai ? Carbon::parse("{$tglStr} {$this->waktu_selesai}") : null;

        if ($mulai && $selesai) {
            return now()->between($mulai, $selesai);
        }

        return false;
    }

    // ==========================================
    // ATTRIBUTES & HELPERS
    // ==========================================

    public function getLabelSesiWaktuAttribute(): string
    {
        $sesi = $this->sesi_ke ? "Sesi {$this->sesi_ke}" : 'Sesi 1';
        $waktu = '';
        if ($this->waktu_mulai && $this->waktu_selesai) {
            $waktu = ' (' . substr((string) $this->waktu_mulai, 0, 5) . ' - ' . substr((string) $this->waktu_selesai, 0, 5) . ')';
        }

        return "{$sesi}{$waktu}";
    }

    // ==========================================
    // QUERY SCOPES
    // ==========================================

    public function scopeHariIni(Builder $query): Builder
    {
        return $query->whereDate('tanggal', now()->toDateString());
    }

    public function scopeForUser(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();
        if (! $user || $user->isAdmin()) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('pengawas_id', $user->id)
              ->orWhere('pengawas_pendamping_id', $user->id);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['SCHEDULED', 'ONGOING']);
    }
}


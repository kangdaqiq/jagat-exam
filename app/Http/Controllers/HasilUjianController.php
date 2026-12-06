<?php

namespace App\Http\Controllers;

use App\Models\BankSoal;
use App\Models\HasilUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HasilUjianController extends Controller
{
    /**
     * Konstanta kode akses / password untuk membuka Preview Soal Guru tanpa login.
     */
    private const PREVIEW_GURU_PASSWORD = 'SOALGURU';

    /**
     * Halaman daftar paket soal untuk Preview Guru tanpa login (dilindungi password SOALGURU).
     */
    public function previewGuruIndex(Request $request)
    {
        if ($request->boolean('lock')) {
            $request->session()->forget('preview_guru_unlocked');
            return redirect()->route('bank-soal.preview-guru.index');
        }

        $errorMessage = null;
        if ($request->isMethod('post') || $request->filled('password')) {
            $inputPassword = strtoupper(trim((string) $request->input('password', '')));
            if ($inputPassword === self::PREVIEW_GURU_PASSWORD) {
                $request->session()->put('preview_guru_unlocked', true);
                return redirect()->route('bank-soal.preview-guru.index');
            }
            $errorMessage = 'Kode password salah. Silakan masukkan kode password yang benar.';
        }

        $isUnlocked = (bool) $request->session()->get('preview_guru_unlocked', false);

        $bankSoals = collect();
        if ($isUnlocked) {
            $bankSoals = BankSoal::with(['mapel', 'user', 'kelases'])
                ->withCount('soals')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('print.preview-soal-guru', [
            'mode' => 'index',
            'isUnlocked' => $isUnlocked,
            'errorMessage' => $errorMessage,
            'bankSoals' => $bankSoals,
            'bankSoal' => null,
            'soals' => collect(),
        ]);
    }

    /**
     * Pratinjau 1 halaman penuh seluruh butir soal & kunci jawaban (Bold + Merah)
     * yang dapat diakses tanpa login menggunakan kode password SOALGURU.
     */
    public function previewGuru(Request $request, BankSoal $bankSoal)
    {
        if ($request->boolean('lock')) {
            $request->session()->forget('preview_guru_unlocked');
            return redirect()->route('bank-soal.preview-guru', ['bankSoal' => $bankSoal->id]);
        }

        $errorMessage = null;
        if ($request->isMethod('post') || $request->filled('password')) {
            $inputPassword = strtoupper(trim((string) $request->input('password', '')));
            if ($inputPassword === self::PREVIEW_GURU_PASSWORD) {
                $request->session()->put('preview_guru_unlocked', true);
                return redirect()->route('bank-soal.preview-guru', ['bankSoal' => $bankSoal->id]);
            }
            $errorMessage = 'Kode password salah. Silakan masukkan kode password yang benar.';
        }

        $isUnlocked = (bool) $request->session()->get('preview_guru_unlocked', false);

        $bankSoal->loadMissing(['mapel', 'user', 'kelases']);
        $soals = $isUnlocked
            ? $bankSoal->soals()->with('opsiJawabans')->orderBy('nomor_urut', 'asc')->get()
            : collect();

        return view('print.preview-soal-guru', [
            'mode' => 'detail',
            'isUnlocked' => $isUnlocked,
            'errorMessage' => $errorMessage,
            'bankSoal' => $bankSoal,
            'soals' => $soals,
            'bankSoals' => collect(),
        ]);
    }

    /**
     * Endpoint AJAX untuk mengubah / mengedit jawaban yang benar langsung dari halaman Preview Soal Guru.
     */
    public function updateKunciPreviewGuru(Request $request, BankSoal $bankSoal)
    {
        $isUnlocked = (bool) $request->session()->get('preview_guru_unlocked', false);
        $user = auth()->user();
        $isAuthGuruOrAdmin = $user && ($user->isAdmin() || $user->isGuru());

        if (!$isUnlocked && !$isAuthGuruOrAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi akses preview guru telah terkunci. Silakan masukkan kembali password SOALGURU.',
            ], 403);
        }

        $soalId = (int) $request->input('soal_id');
        $soal = $bankSoal->soals()->with('opsiJawabans')->find($soalId);

        if (!$soal) {
            return response()->json([
                'success' => false,
                'message' => 'Butir soal tidak ditemukan.',
            ], 404);
        }

        $nomor = $soal->nomor_urut;

        // 1. Pilihan Ganda & Benar/Salah (Single Choice)
        if (in_array($soal->tipe_soal, ['pilihan_ganda', 'benar_salah'])) {
            $opsiId = (int) $request->input('opsi_id');
            $targetOpsi = $soal->opsiJawabans->firstWhere('id', $opsiId);

            if (!$targetOpsi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilihan jawaban tidak ditemukan.',
                ], 404);
            }

            $soal->opsiJawabans()->update(['is_jawaban_benar' => false]);
            $targetOpsi->update(['is_jawaban_benar' => true]);

            return response()->json([
                'success' => true,
                'tipe_soal' => $soal->tipe_soal,
                'soal_id' => $soal->id,
                'active_opsi_ids' => [$targetOpsi->id],
                'has_key' => true,
                'message' => "Kunci jawaban Soal No. {$nomor} berhasil diubah ke pilihan {$targetOpsi->label}.",
            ]);
        }

        // 2. Pilihan Ganda Kompleks (Multi Choice)
        if ($soal->tipe_soal === 'pg_kompleks') {
            if ($request->has('opsi_ids')) {
                $selectedIds = array_map('intval', (array) $request->input('opsi_ids', []));
                $soal->opsiJawabans()->update(['is_jawaban_benar' => false]);
                if (!empty($selectedIds)) {
                    $soal->opsiJawabans()->whereIn('id', $selectedIds)->update(['is_jawaban_benar' => true]);
                }
            } else {
                $opsiId = (int) $request->input('opsi_id');
                $targetOpsi = $soal->opsiJawabans->firstWhere('id', $opsiId);

                if (!$targetOpsi) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pilihan jawaban tidak ditemukan.',
                    ], 404);
                }

                $newState = !$targetOpsi->is_jawaban_benar;
                $targetOpsi->update(['is_jawaban_benar' => $newState]);
            }

            $activeIds = $soal->opsiJawabans()->where('is_jawaban_benar', true)->pluck('id')->values()->toArray();
            $activeLabels = $soal->opsiJawabans()->where('is_jawaban_benar', true)->pluck('label')->implode(', ');

            return response()->json([
                'success' => true,
                'tipe_soal' => $soal->tipe_soal,
                'soal_id' => $soal->id,
                'active_opsi_ids' => $activeIds,
                'has_key' => !empty($activeIds),
                'message' => !empty($activeLabels)
                    ? "Kunci Soal No. {$nomor} berhasil disimpan: {$activeLabels}"
                    : "Kunci Soal No. {$nomor} dikosongkan.",
            ]);
        }

        // 3. Menjodohkan
        if ($soal->tipe_soal === 'menjodohkan') {
            $pairs = (array) $request->input('pairs', []);
            $hasAny = false;
            foreach ($soal->opsiJawabans as $opsi) {
                if (array_key_exists($opsi->id, $pairs)) {
                    $val = trim((string) $pairs[$opsi->id]);
                    $opsi->update(['pasangan_matching' => $val]);
                    if ($val !== '') {
                        $hasAny = true;
                    }
                } elseif (filled($opsi->pasangan_matching)) {
                    $hasAny = true;
                }
            }

            return response()->json([
                'success' => true,
                'tipe_soal' => $soal->tipe_soal,
                'soal_id' => $soal->id,
                'has_key' => $hasAny,
                'message' => "Kunci pasangan menjodohkan Soal No. {$nomor} berhasil disimpan.",
            ]);
        }

        // 4. Isian Singkat
        if ($soal->tipe_soal === 'isian') {
            $kunci = trim((string) $request->input('kunci_isian', ''));
            $soal->update(['kunci_isian' => $kunci]);

            return response()->json([
                'success' => true,
                'tipe_soal' => $soal->tipe_soal,
                'soal_id' => $soal->id,
                'kunci_isian' => $kunci,
                'has_key' => $kunci !== '',
                'message' => "Kunci jawaban isian Soal No. {$nomor} berhasil disimpan.",
            ]);
        }

        // 5. Essay / Uraian
        if ($soal->tipe_soal === 'essay') {
            $rubrik = trim((string) $request->input('rubrik_essay', ''));
            $soal->update(['rubrik_essay' => $rubrik]);

            return response()->json([
                'success' => true,
                'tipe_soal' => $soal->tipe_soal,
                'soal_id' => $soal->id,
                'rubrik_essay' => $rubrik,
                'has_key' => $rubrik !== '',
                'message' => "Kunci / rubrik essay Soal No. {$nomor} berhasil disimpan.",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Tipe soal tidak dikenali.',
        ], 422);
    }
    /**
     * Download file CSV rekap nilai yang kompatibel langsung dengan Microsoft Excel.
     */
    public function exportCsv(HasilUjian $ujian)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        // Hak akses: Guru hanya dapat mengakses ujiannya
        if ($user->isGuru() && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda hanya dapat mengunduh rekap ujian yang Anda ampu.');
        }

        $pesertas = $ujian->pesertas()
            ->with(['siswa.kelas', 'user', 'ujianSesi', 'ditandaiCurangOleh'])
            ->join('siswas', 'ujian_pesertas.siswa_id', '=', 'siswas.id')
            ->select('ujian_pesertas.*')
            ->orderBy('siswas.nama', 'asc')
            ->get();

        $examSlug = Str::slug($ujian->nama_ujian, '_');
        $filename = "rekap_nilai_{$examSlug}_" . now()->format('Ymd_His') . ".csv";

        return response()->streamDownload(function () use ($pesertas) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'No',
                'NIS',
                'Nama Lengkap Siswa',
                'Kelas / Rombel',
                'Status Ujian',
                'Waktu Mulai',
                'Waktu Selesai',
                'Nilai Akhir',
                'Status Integritas',
                'Catatan Pengawas',
            ]);

            foreach ($pesertas as $index => $p) {
                $statusIntegritas = $p->is_curang
                    ? 'CURANG'
                    : ((($p->ujianSesi?->jumlah_pelanggaran ?? 0) > 0) ? "{$p->ujianSesi->jumlah_pelanggaran}x Pindah Tab" : 'Aman');

                fputcsv($handle, [
                    $index + 1,
                    $p->siswa?->nis ?: '-',
                    $p->siswa?->nama ?: ($p->user?->name ?: '-'),
                    $p->siswa?->kelas?->nama_kelas ?: '-',
                    $p->status,
                    $p->waktu_mulai ? $p->waktu_mulai->format('Y-m-d H:i:s') : '-',
                    $p->waktu_selesai ? $p->waktu_selesai->format('Y-m-d H:i:s') : '-',
                    $p->nilai !== null ? (float) $p->nilai : 0,
                    $statusIntegritas,
                    $p->catatan_curang ?: '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Tampilan cetak resmi A4 yang siap di-print atau di-save as PDF.
     */
    public function print(HasilUjian $ujian)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($user->isGuru() && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda hanya dapat mencetak rekap ujian yang Anda ampu.');
        }

        $pesertas = $ujian->pesertas()
            ->with(['siswa.kelas', 'user'])
            ->join('siswas', 'ujian_pesertas.siswa_id', '=', 'siswas.id')
            ->select('ujian_pesertas.*')
            ->orderBy('siswas.nama', 'asc')
            ->get();

        $ketua = \App\Models\Setting::getKetuaUjianFor($ujian->tipe_ujian);
        $meta = [
            'nama_sekolah' => \App\Models\Setting::get('nama_sekolah', 'SMKS ASSUNIYAH'),
            'kota' => \App\Models\Setting::get('kota_kabupaten', ''),
            'kepala_sekolah' => \App\Models\Setting::get('kepala_sekolah', ''),
            'nip_kepala_sekolah' => \App\Models\Setting::get('nip_kepala_sekolah', ''),
            'logo_url' => \App\Models\Setting::getLogoSekolahUrl(),
            'ketua_nama' => $ketua['nama'],
            'ketua_nip' => $ketua['nip'],
            'ketua_label' => $ketua['label'],
        ];

        return view('print.rekap-hasil-ujian', [
            'ujian' => $ujian,
            'pesertas' => $pesertas,
            'meta' => $meta,
        ]);
    }

    /**
     * Ambil daftar ujian dan data peserta/statistik untuk cetak atau export rekap nilai massal.
     *
     * @return array{items: \Illuminate\Support\Collection, queryParams: array<string, mixed>, user: \App\Models\User}
     */
    protected function resolveBulkRekapData(Request $request): array
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $query = HasilUjian::query()
            ->forUser($user)
            ->with(['mapel', 'bankSoal', 'guru', 'kelas']);

        $queryParams = [];
        $hasExplicitFilter = false;
        $selectedIds = [];

        if ($request->filled('batch')) {
            $batchKey = (string) $request->input('batch');
            $hasExplicitFilter = true;
            $selectedIds = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->session()->get("rekap_bulk_ids_{$batchKey}", []))
            )));
            $queryParams['batch'] = $batchKey;
        } elseif ($request->filled('ids')) {
            $hasExplicitFilter = true;
            $rawIds = is_array($request->input('ids'))
                ? $request->input('ids')
                : explode(',', (string) $request->input('ids'));
            $selectedIds = array_values(array_unique(array_filter(array_map('intval', $rawIds))));
            $queryParams['ids'] = implode(',', $selectedIds);
        } elseif ($request->boolean('all')) {
            $queryParams['all'] = 1;
        }

        if ($hasExplicitFilter) {
            if (empty($selectedIds)) {
                return [
                    'items' => collect(),
                    'queryParams' => $queryParams,
                    'user' => $user,
                ];
            }
            $query->whereIn('id', $selectedIds);
        }

        $ujians = $query->orderByDesc('created_at')->get();

        if ($ujians->isEmpty()) {
            return [
                'items' => collect(),
                'queryParams' => $queryParams,
                'user' => $user,
            ];
        }

        $pesertasByUjian = \App\Models\UjianPeserta::query()
            ->whereIn('ujian_pesertas.ujian_id', $ujians->pluck('id'))
            ->with(['siswa.kelas', 'user', 'ujianSesi'])
            ->join('siswas', 'ujian_pesertas.siswa_id', '=', 'siswas.id')
            ->select('ujian_pesertas.*')
            ->orderBy('siswas.nama', 'asc')
            ->get()
            ->groupBy('ujian_id');

        $items = $ujians->map(function (HasilUjian $ujian) use ($pesertasByUjian) {
            $pesertas = $pesertasByUjian->get($ujian->id, collect());
            $selesaiCollection = $pesertas->where('status', 'SELESAI');
            $scored = $selesaiCollection->filter(fn ($p) => $p->nilai !== null);

            $ketua = \App\Models\Setting::getKetuaUjianFor($ujian->tipe_ujian);

            return [
                'ujian' => $ujian,
                'pesertas' => $pesertas,
                'total_peserta' => $pesertas->count(),
                'selesai' => $selesaiCollection->count(),
                'rata_rata' => $scored->isNotEmpty() ? round((float) $scored->avg('nilai'), 2) : null,
                'nilai_terendah' => $scored->isNotEmpty() ? (float) $scored->min('nilai') : null,
                'nilai_tertinggi' => $scored->isNotEmpty() ? (float) $scored->max('nilai') : null,
                'ketua' => $ketua,
            ];
        });

        return [
            'items' => $items,
            'queryParams' => $queryParams,
            'user' => $user,
        ];
    }

    /**
     * Tampilan cetak resmi A4 rekap nilai massal (multi-ujian / pilih semua).
     */
    public function printBulk(Request $request)
    {
        $resolved = $this->resolveBulkRekapData($request);
        $items = $resolved['items'];
        $user = $resolved['user'];
        $queryParams = $resolved['queryParams'];

        $mode = (string) $request->input('mode', 'detail');
        if (!in_array($mode, ['detail', 'ringkasan', 'semua'], true)) {
            $mode = 'detail';
        }

        $firstTipe = $items->first()['ujian']->tipe_ujian ?? null;
        $ketuaUmum = \App\Models\Setting::getKetuaUjianFor($firstTipe);

        $meta = [
            'nama_sekolah' => \App\Models\Setting::get('nama_sekolah', 'SMKS ASSUNIYAH'),
            'kota' => \App\Models\Setting::get('kota_kabupaten', ''),
            'kepala_sekolah' => \App\Models\Setting::get('kepala_sekolah', ''),
            'nip_kepala_sekolah' => \App\Models\Setting::get('nip_kepala_sekolah', ''),
            'logo_url' => \App\Models\Setting::getLogoSekolahUrl(),
            'ketua_nama' => $ketuaUmum['nama'],
            'ketua_nip' => $ketuaUmum['nip'],
            'ketua_label' => $ketuaUmum['label'],
        ];

        $backUrl = $user->isGuru() ? url('/guru/hasil-ujians') : url('/admin/hasil-ujians');

        return view('print.rekap-hasil-ujian-bulk', [
            'items' => $items,
            'mode' => $mode,
            'meta' => $meta,
            'queryParams' => $queryParams,
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * Download CSV gabungan rekap nilai dari ujian terpilih (kompatibel Microsoft Excel).
     */
    public function exportCsvBulk(Request $request)
    {
        $resolved = $this->resolveBulkRekapData($request);
        $items = $resolved['items'];

        $filename = 'rekap_nilai_gabungan_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Exam ID',
                'Nama Ujian',
                'Mata Pelajaran',
                'Tipe Asesmen',
                'Tanggal',
                'No',
                'NIS',
                'Nama Lengkap Siswa',
                'Kelas / Rombel',
                'Status Ujian',
                'Waktu Mulai',
                'Waktu Selesai',
                'Nilai Akhir',
                'Status Integritas',
                'Catatan Pengawas',
            ]);

            foreach ($items as $item) {
                $ujian = $item['ujian'];
                foreach ($item['pesertas'] as $index => $p) {
                    $statusIntegritas = $p->is_curang
                        ? 'CURANG'
                        : ((($p->ujianSesi?->jumlah_pelanggaran ?? 0) > 0) ? "{$p->ujianSesi->jumlah_pelanggaran}x Pindah Tab" : 'Aman');

                    fputcsv($handle, [
                        $ujian->exam_id ?: '-',
                        $ujian->nama_ujian ?: '-',
                        $ujian->mapel?->nama_mapel ?: '-',
                        $ujian->getTipeLabel(),
                        $ujian->tanggal ? $ujian->tanggal->format('Y-m-d') : '-',
                        $index + 1,
                        $p->siswa?->nis ?: '-',
                        $p->siswa?->nama ?: ($p->user?->name ?: '-'),
                        $p->siswa?->kelas?->nama_kelas ?: '-',
                        $p->status,
                        $p->waktu_mulai ? $p->waktu_mulai->format('Y-m-d H:i:s') : '-',
                        $p->waktu_selesai ? $p->waktu_selesai->format('Y-m-d H:i:s') : '-',
                        $p->nilai !== null ? (float) $p->nilai : 0,
                        $statusIntegritas,
                        $p->catatan_curang ?: '-',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cetak Daftar Hadir Peserta Ujian per Ruangan (A4) - Sebelum Ujian Dimulai
     */
    public function cetakDaftarHadir(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $ruangId = $request->input('ruang_ujian_id');
        $ruang = $ruangId ? \App\Models\RuangUjian::with('pengawas')->find($ruangId) : null;

        $ujianId = $request->input('ujian_id');
        $ujian = $ujianId ? \App\Models\Ujian::with(['mapel', 'guru'])->find($ujianId) : null;

        $jadwalId = $request->input('jadwal_ruang_id');
        $jadwalRuang = $jadwalId ? \App\Models\JadwalRuang::with(['ruangUjian', 'ujian', 'ujians.mapel', 'pengawas'])->find($jadwalId) : null;

        if ($jadwalRuang) {
            $ruang = $ruang ?: $jadwalRuang->ruangUjian;
            $ujian = $ujian ?: $jadwalRuang->ujian;
            $siswas = $jadwalRuang->getSiswasForSession();
        } else {
            // Ambil siswa di ruangan tersebut (atau seluruh siswa jika ruangan belum difilter)
            $query = \App\Models\Siswa::query()
                ->with(['kelas', 'user', 'ruangUjian'])
                ->where('is_active', true);

            if ($ruang) {
                $query->where('ruang_ujian_id', $ruang->id);
            }

            $siswas = $query
                ->orderBy('kelas_id', 'asc')
                ->orderBy('nama', 'asc')
                ->get();
        }

        $tanggalObj = $jadwalRuang?->tanggal ?: ($ujian?->tanggal ?: now());
        $hariIndonesia = match($tanggalObj->dayOfWeek) {
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Senin',
        };

        $waktuMulai = $jadwalRuang?->waktu_mulai ? substr($jadwalRuang->waktu_mulai, 0, 5) : ($ujian?->waktu_mulai ? substr($ujian->waktu_mulai, 0, 5) : '07:30');
        $waktuSelesai = $jadwalRuang?->waktu_selesai ? substr($jadwalRuang->waktu_selesai, 0, 5) : ($ujian?->waktu_selesai ? substr($ujian->waktu_selesai, 0, 5) : '09:30');

        $bulan = (int) $tanggalObj->format('n');
        $tahun = (int) $tanggalObj->format('Y');
        $semester = ($bulan >= 7 && $bulan <= 12) ? 'Ganjil' : 'Genap';
        $tahunPelajaran = ($bulan >= 7) ? "{$tahun}/" . ($tahun + 1) : ($tahun - 1) . "/{$tahun}";

        $namaUjian = $request->input('nama_ujian');
        if (empty($namaUjian)) {
            if ($jadwalRuang) {
                $namaUjian = $jadwalRuang->label_tipe_ujian;
            } elseif ($ujian) {
                $namaUjian = $ujian->getTipeLabel($tanggalObj);
            } else {
                $namaUjian = "Sumatif Akhir Semester (SAS) {$semester}";
            }
        }

        if (!str_contains(strtolower($namaUjian), 'ganjil') && !str_contains(strtolower($namaUjian), 'genap')) {
            $namaUjian .= " {$semester}";
        }

        // Deteksi jenis asesmen untuk menentukan jabatan ketua (Ketua SAS / Ketua STS / Ketua Ulangan Harian)
        $tipeUjian = $jadwalRuang?->getAllUjians()->first()?->tipe_ujian ?: ($ujian?->tipe_ujian ?: null);
        if (!$tipeUjian) {
            if (str_contains($namaUjian, 'SAS')) {
                $tipeUjian = \App\Models\Ujian::TIPE_AKHIR_SEMESTER;
            } elseif (str_contains($namaUjian, 'STS')) {
                $tipeUjian = \App\Models\Ujian::TIPE_TENGAH_SEMESTER;
            } elseif (str_contains($namaUjian, 'UH') || str_contains($namaUjian, 'Harian')) {
                $tipeUjian = \App\Models\Ujian::TIPE_ASESMEN_HARIAN;
            }
        }

        $ketuaInfo = \App\Models\Setting::getKetuaUjianFor($tipeUjian);
        $labelKetua = $request->input('label_ketua', $ketuaInfo['label']);
        $namaKetua = $request->input('ketua', $request->input('nama_ketua_ujian', $ketuaInfo['nama']));
        $nipKetua = $request->input('nip_ketua', $ketuaInfo['nip']);

        $meta = [
            'kota' => $request->input('kota', \App\Models\Setting::get('kota_kabupaten', 'KAB. TULANG BAWANG BARAT')),
            'kode_kota' => $request->input('kode_kota', '13'),
            'sekolah' => $request->input('sekolah', \App\Models\Setting::get('nama_sekolah', 'SMKS ASSUNIYAH')),
            'kode_sekolah' => $request->input('kode_sekolah', '0106'),
            'id_server' => $request->input('id_server', ($ruang?->kode_ruang ? 'K12130106-' . strtoupper($ruang->kode_ruang) : 'K12130106-AJ9K')),
            'nama_ruang' => $request->input('nama_ruang', $ruang?->nama_ruang ?: 'RUANG 1'),
            'sesi' => $request->input('sesi', (string) ($jadwalRuang?->sesi_ke ?: '1')),
            'hari' => $request->input('hari', $hariIndonesia),
            'tanggal' => $request->input('tanggal', $tanggalObj->translatedFormat('d F Y')),
            'pukul' => $request->input('pukul', "{$waktuMulai}-{$waktuSelesai}"),
            'nama_ujian' => $namaUjian,
            'tahun_pelajaran' => $request->input('tahun_pelajaran', $tahunPelajaran),
            'label_ketua' => $labelKetua,
            'nama_ketua' => $namaKetua,
            'nip_ketua' => $nipKetua,
            'nama_proktor' => $request->input('proktor', $user->name),
            'nama_pengawas' => $request->input('pengawas', $jadwalRuang?->pengawas?->name ?: ($ruang?->pengawas?->name ?: 'ATHIQ NUR AZIZAH')),
        ];

        $daftarJadwal = $ruang
            ? $ruang->jadwalRuangs()->with(['ujian.mapel', 'ujians.mapel', 'pengawas'])->orderBy('tanggal')->orderBy('waktu_mulai')->get()
            : collect();

        return view('print.daftar-hadir-ruang', [
            'ruang' => $ruang,
            'ujian' => $ujian,
            'jadwalRuang' => $jadwalRuang,
            'siswas' => $siswas,
            'meta' => $meta,
            'daftarRuang' => \App\Models\RuangUjian::where('is_active', true)->orderBy('nama_ruang')->get(),
            'daftarJadwal' => $daftarJadwal,
        ]);
    }

    /**
     * Cetak Berita Acara Pelaksanaan (BAP) Ujian per Ruangan (A4) - Setelah Ujian Selesai
     */
    public function cetakBeritaAcara(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $bapId = $request->input('id');
        $bap = $bapId ? \App\Models\BeritaAcara::find($bapId) : null;

        $ruangId = $request->input('ruang_ujian_id', $bap?->ruang_ujian_id);
        $ruang = $ruangId ? \App\Models\RuangUjian::with('pengawas')->find($ruangId) : null;

        $ujianId = $request->input('ujian_id', $bap?->ujian_id);
        $ujian = $ujianId ? \App\Models\Ujian::with(['mapel', 'guru'])->find($ujianId) : null;

        $jadwalId = $request->input('jadwal_ruang_id', $bap?->jadwal_ruang_id);
        $jadwalRuang = $jadwalId ? \App\Models\JadwalRuang::with(['ruangUjian', 'ujian', 'ujians.mapel', 'pengawas'])->find($jadwalId) : null;

        if (! $bap && $jadwalRuang) {
            $bap = \App\Models\BeritaAcara::where('jadwal_ruang_id', $jadwalRuang->id)->latest()->first();
        }

        if ($jadwalRuang) {
            $ruang = $ruang ?: $jadwalRuang->ruangUjian;
            $ujian = $ujian ?: $jadwalRuang->ujian;
            $siswas = $jadwalRuang->getSiswasForSession();
        } else {
            // Ambil siswa untuk ruang ini
            $query = \App\Models\Siswa::query()
                ->with(['kelas', 'user', 'ruangUjian'])
                ->where('is_active', true);
            if ($ruang) {
                $query->where('ruang_ujian_id', $ruang->id);
            }
            $siswas = $query->get();
        }
        $totalSiswaRuang = $siswas->count();

        $tanggalObj = $bap?->tanggal ?: ($jadwalRuang?->tanggal ?: ($ujian?->tanggal ?: now()));
        $hariIndonesia = $bap?->hari ?: match($tanggalObj->dayOfWeek) {
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Senin',
        };

        $waktuMulai = $bap?->waktu_mulai ?: ($jadwalRuang?->waktu_mulai ? substr($jadwalRuang->waktu_mulai, 0, 5) : ($ujian?->waktu_mulai ? substr($ujian->waktu_mulai, 0, 5) : '07:30'));
        $waktuSelesai = $bap?->waktu_selesai ?: ($jadwalRuang?->waktu_selesai ? substr($jadwalRuang->waktu_selesai, 0, 5) : ($ujian?->waktu_selesai ? substr($ujian->waktu_selesai, 0, 5) : '09:30'));

        $sessionStats = (! $bap && $jadwalRuang) ? $jadwalRuang->computeAttendanceStats() : null;

        $seharusnya = (int) $request->input('jumlah_peserta_seharusnya', $bap?->jumlah_peserta_seharusnya ?? ($sessionStats['seharusnya'] ?? $totalSiswaRuang));
        $tidakHadir = (int) $request->input('jumlah_tidak_hadir', $bap?->jumlah_tidak_hadir ?? ($sessionStats['tidak_hadir'] ?? 0));
        $hadir = (int) $request->input('jumlah_hadir', $bap?->jumlah_hadir ?? ($sessionStats['hadir'] ?? max(0, $seharusnya - $tidakHadir)));

        $rawUsernamesTidakHadir = $request->input('usernames_tidak_hadir', $bap?->usernames_tidak_hadir ?? ($sessionStats['usernames_tidak_hadir'] ?? null));
        if (is_array($rawUsernamesTidakHadir)) {
            $usernamesStr = ! empty($rawUsernamesTidakHadir) ? implode(', ', $rawUsernamesTidakHadir) : '-';
        } elseif (is_string($rawUsernamesTidakHadir) && trim($rawUsernamesTidakHadir) !== '') {
            $usernamesStr = $rawUsernamesTidakHadir;
        } else {
            $usernamesStr = '-';
        }

        $bulan = (int) $tanggalObj->format('n');
        $tahun = (int) $tanggalObj->format('Y');
        $semester = ($bulan >= 7 && $bulan <= 12) ? 'Ganjil' : 'Genap';
        $tahunPelajaran = ($bulan >= 7) ? "{$tahun}/" . ($tahun + 1) : ($tahun - 1) . "/{$tahun}";

        $namaUjian = $request->input('nama_ujian');
        if (empty($namaUjian)) {
            if ($bap?->nama_ujian && !str_contains($bap->nama_ujian, ',')) {
                $namaUjian = $bap->nama_ujian;
            } elseif ($jadwalRuang) {
                $namaUjian = $jadwalRuang->label_tipe_ujian;
            } elseif ($ujian) {
                $namaUjian = $ujian->getTipeLabel($tanggalObj);
            } else {
                $namaUjian = "Sumatif Akhir Semester (SAS) {$semester}";
            }
        }

        if (!str_contains(strtolower($namaUjian), 'ganjil') && !str_contains(strtolower($namaUjian), 'genap')) {
            $namaUjian .= " {$semester}";
        }

        // Deteksi jenis asesmen untuk berita acara
        $tipeUjian = $jadwalRuang?->getAllUjians()->first()?->tipe_ujian ?: ($ujian?->tipe_ujian ?: null);
        if (!$tipeUjian) {
            if (str_contains($namaUjian, 'SAS')) {
                $tipeUjian = \App\Models\Ujian::TIPE_AKHIR_SEMESTER;
            } elseif (str_contains($namaUjian, 'STS')) {
                $tipeUjian = \App\Models\Ujian::TIPE_TENGAH_SEMESTER;
            } elseif (str_contains($namaUjian, 'UH') || str_contains($namaUjian, 'Harian')) {
                $tipeUjian = \App\Models\Ujian::TIPE_ASESMEN_HARIAN;
            }
        }
        $ketuaInfo = \App\Models\Setting::getKetuaUjianFor($tipeUjian);

        $nipPengawas = $request->input('nip_pengawas', $bap?->nip_pengawas ?: ($jadwalRuang?->pengawas?->nip ?: ($ruang?->pengawas?->nip ?: '')));
        if (in_array($nipPengawas, ['198705122010012004', '198001012005011001', '-'])) {
            $nipPengawas = '';
        }

        $rawTahunPelajaran = $request->input('tahun_pelajaran', $bap?->tahun_pelajaran);
        if (empty($rawTahunPelajaran) || !str_contains($rawTahunPelajaran, '/')) {
            $tahunPelajaranFinal = $tahunPelajaran;
        } else {
            $tahunPelajaranFinal = $rawTahunPelajaran;
        }

        $meta = [
            'hari' => $request->input('hari', $hariIndonesia),
            'tanggal' => $tanggalObj,
            'bulan' => $tanggalObj->translatedFormat('F'),
            'tahun' => $tanggalObj->format('Y'),
            'tahun_pelajaran' => $tahunPelajaranFinal,
            'nama_ujian' => $namaUjian,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'username_sekolah' => $request->input('username_sekolah', $bap?->username_sekolah ?: 'K12130106'),
            'nama_sekolah' => $request->input('nama_sekolah', $bap?->nama_sekolah ?: \App\Models\Setting::get('nama_sekolah', 'SMKS ASSUNIYAH')),
            'id_server' => $request->input('id_server', $bap?->id_server ?: ($ruang?->kode_ruang ? 'K12130106-' . strtoupper($ruang->kode_ruang) : 'K12130106-AJ9K')),
            'nama_ruang' => $request->input('nama_ruang', $bap?->ruang ?: ($ruang?->nama_ruang ?: 'RUANG 1')),
            'sesi' => $request->input('sesi', $bap?->sesi ?: (string) ($jadwalRuang?->sesi_ke ?: '1')),
            'jumlah_seharusnya' => $seharusnya,
            'jumlah_hadir' => $hadir,
            'jumlah_tidak_hadir' => $tidakHadir,
            'username_tidak_hadir' => $usernamesStr,
            'catatan' => $request->input('catatan', $bap?->catatan ?: 'Pelaksanaan ujian berlangsung tertib, aman, dan lancar tanpa kendala.'),
            'nama_pengawas' => $request->input('nama_pengawas', $bap?->nama_pengawas ?: ($jadwalRuang?->pengawas?->name ?: ($ruang?->pengawas?->name ?: 'ATHIQ NUR AZIZAH'))),
            'nip_pengawas' => $nipPengawas,
            'nama_ketua_ujian' => $request->input('nama_ketua_ujian', $bap?->nama_ketua_ujian ?: $ketuaInfo['nama']),
            'nip_ketua_ujian' => $request->input('nip_ketua_ujian', $bap?->nip_ketua_ujian ?: $ketuaInfo['nip']),
            'nama_kepala_sekolah' => $request->input('nama_kepala_sekolah', $bap?->nama_kepala_sekolah ?: \App\Models\Setting::get('kepala_sekolah', 'Mahsun, M.Pd.')),
            'nip_kepala_sekolah' => $request->input('nip_kepala_sekolah', $bap?->nip_kepala_sekolah ?: \App\Models\Setting::get('nip_kepala_sekolah', '197508102005011008')),
        ];

        $daftarJadwal = $ruang
            ? $ruang->jadwalRuangs()->with(['ujian.mapel', 'ujians.mapel', 'pengawas'])->orderBy('tanggal')->orderBy('waktu_mulai')->get()
            : collect();

        return view('print.berita-acara-ruang', [
            'bap' => $bap,
            'ruang' => $ruang,
            'ujian' => $ujian,
            'jadwalRuang' => $jadwalRuang,
            'meta' => $meta,
            'siswas' => $siswas,
            'daftarRuang' => \App\Models\RuangUjian::where('is_active', true)->orderBy('nama_ruang')->get(),
            'daftarJadwal' => $daftarJadwal,
        ]);
    }

    /**
     * Cetak Berita Acara & Daftar Hadir Pelaksanaan Ujian CBT (A4) - Rekap per Ujian
     */
    public function beritaAcara(\App\Models\Ujian $ujian)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $ujian->autoCloseExpiredSessions();
        $ujian->loadMissing(['mapel', 'guru', 'kelas', 'bankSoal']);

        $pesertas = $ujian->pesertas()
            ->with(['siswa.kelas', 'user', 'ujianSesi', 'ditandaiCurangOleh'])
            ->join('siswas', 'ujian_pesertas.siswa_id', '=', 'siswas.id')
            ->select('ujian_pesertas.*')
            ->orderBy('siswas.nama', 'asc')
            ->get();

        return view('print.berita-acara-ujian', [
            'ujian' => $ujian,
            'pesertas' => $pesertas,
        ]);
    }

    /**
     * Cetak Kartu Peserta Ujian CBT (per Kelas, Pilihan Siswa, atau Seluruh Siswa).
     */
    public function cetakKartuPeserta(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isGuru())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $hasAssignedKelas = $user->isGuru() && $user->kelases()->exists();

        $query = \App\Models\Siswa::query()
            ->with(['kelas', 'user', 'ruangUjian'])
            ->where('is_active', true);

        if ($request->filled('ruang_ujian_id')) {
            $query->where('ruang_ujian_id', (int) $request->input('ruang_ujian_id'));
        }

        if ($hasAssignedKelas) {
            $query->forUser($user);
        }

        $selectedKelas = null;
        if ($request->filled('kelas_id')) {
            $kelasId = (int) $request->input('kelas_id');
            $query->where('kelas_id', $kelasId);
            $selectedKelas = \App\Models\Kelas::find($kelasId);
        }

        if ($request->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->input('ids'))));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        $urutanMode = (string) $request->input('urutan', 'selang_seling');

        $siswas = $query
            ->orderBy('ruang_ujian_id', 'asc')
            ->orderBy('kelas_id', 'asc')
            ->orderBy('nama', 'asc')
            ->get();

        // Susun urutan meja dalam setiap ruangan secara berselang-seling antar kelas
        $siswas = $this->arrangeSiswasForMejaUjian($siswas, $urutanMode);

        // Aksi cepat dari halaman Cetak Kartu: Generate 6 angka acak atau Reset ke Default NIS
        if (in_array($request->input('reset_mode'), ['generator', 'nis'], true)) {
            $mode = $request->input('reset_mode');
            foreach ($siswas as $s) {
                $newPass = $mode === 'generator'
                    ? \App\Models\Siswa::generateSixDigitPin()
                    : ($s->nis ?: \App\Models\Siswa::generateSixDigitPin());
                $s->resetPassword($newPass);
            }

            return redirect()->route('kartu-peserta.print', $request->except('reset_mode'));
        }

        $daftarKelasQuery = \App\Models\Kelas::query();
        if ($hasAssignedKelas) {
            $daftarKelasQuery->forUser($user);
        }

        $daftarKelas = $daftarKelasQuery
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        return view('print.kartu-peserta', [
            'siswas' => $siswas,
            'selectedKelas' => $selectedKelas,
            'daftarKelas' => $daftarKelas,
            'daftarRuang' => \App\Models\RuangUjian::orderBy('nama_ruang')->get(),
        ]);
    }

    /**
     * Susun urutan siswa dalam ruangan agar meja berselang-seling antar kelas
     */
    protected function arrangeSiswasForMejaUjian($siswas, string $mode = 'selang_seling')
    {
        if ($siswas->isEmpty()) {
            return $siswas;
        }

        // Kelompokkan siswa per ruangan
        $byRuang = $siswas->groupBy(fn ($s) => (int) ($s->ruang_ujian_id ?? 0));
        $ordered = collect();

        foreach ($byRuang as $ruangId => $roomSiswas) {
            $sortedRoomSiswas = $mode === 'selang_seling'
                ? $this->interleaveSiswasByKelas($roomSiswas)
                : $roomSiswas->values();

            // Tetapkan nomor meja berurutan mulai dari 01 per ruangan
            foreach ($sortedRoomSiswas as $idx => $s) {
                $s->nomor_meja = sprintf('%02d', $idx + 1);
                $ordered->push($s);
            }
        }

        return $ordered;
    }

    /**
     * Interleave siswa dalam 1 ruangan agar kelas berselang-seling (tidak berdekatan)
     */
    protected function interleaveSiswasByKelas($siswasInRoom)
    {
        if ($siswasInRoom->count() <= 2) {
            return $siswasInRoom->values();
        }

        // Kelompokkan siswa berdasarkan kelas
        $byKelas = [];
        foreach ($siswasInRoom as $s) {
            $kId = $s->kelas_id ?? 0;
            $byKelas[$kId][] = $s;
        }

        // Jika hanya ada 1 kelas di ruangan ini, kembalikan terurut nama
        if (count($byKelas) <= 1) {
            return $siswasInRoom->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
        }

        // Urutkan kelas dari yang siswanya terbanyak
        uasort($byKelas, fn ($a, $b) => count($b) <=> count($a));

        // Ambil kelas terbesar sebagai basis bucket
        $classes = array_values($byKelas);
        $largestClass = array_shift($classes);
        usort($largestClass, fn ($a, $b) => strcasecmp($a->nama, $b->nama));

        $bucketCount = count($largestClass);
        $buckets = [];
        for ($i = 0; $i < $bucketCount; $i++) {
            $buckets[$i] = [$largestClass[$i]];
        }

        // Kumpulkan siswa dari kelas-kelas lainnya
        $otherStudents = [];
        foreach ($classes as $classMembers) {
            usort($classMembers, fn ($a, $b) => strcasecmp($a->nama, $b->nama));
            foreach ($classMembers as $m) {
                $otherStudents[] = $m;
            }
        }

        // Masukkan sisa siswa ke dalam bucket secara berputar (round-robin)
        $bucketIdx = 0;
        foreach ($otherStudents as $st) {
            $buckets[$bucketIdx][] = $st;
            $bucketIdx = ($bucketIdx + 1) % $bucketCount;
        }

        // Rangkai kembali seluruh bucket menjadi urutan meja berselang-seling
        $result = [];
        foreach ($buckets as $b) {
            foreach ($b as $item) {
                $result[] = $item;
            }
        }

        return collect($result);
    }
}


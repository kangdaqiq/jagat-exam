<?php

namespace App\Filament\Resources\BankSoals\Pages;

use App\Filament\Resources\BankSoals\BankSoalResource;
use App\Models\BankSoal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Soal;
use App\Services\AiQuestionService;
use App\Services\MediaCompressionService;
use Filament\Actions\Action;

use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class EditBankSoal extends Page
{
    use InteractsWithRecord;
    use WithFileUploads;

    protected static string $resource = BankSoalResource::class;

    protected string $view = 'filament.pages.kelola-bank-soal';

    protected static ?string $title = 'Studio Editor Soal';

    protected Width | string | null $maxContentWidth = Width::Full;

    // Active state
    public ?int $selectedSoalId = null;
    public string $search = '';

    // Soal Editor Properties
    public int $nomor_urut = 1;
    public string $tipe_soal = 'pilihan_ganda';
    public float $bobot_nilai = 2.0;
    public string $tingkat_kesulitan = 'MOTS'; // 'LOTS' | 'MOTS' | 'HOTS'
    public string $taksonomi_bloom = 'C3'; // 'C1' | 'C2' | 'C3' | 'C4' | 'C5' | 'C6'
    public ?string $pertanyaan = '';
    public string $media_type = 'none';
    public $media_file_upload = null;
    public ?string $existing_media_file = null;
    public int $audio_max_play = 0;
    public array $opsi_jawabans = [];
    public ?string $kunci_isian = '';
    public ?string $rubrik_essay = '';
    public ?string $pembahasan = '';

    // AI Generator Modal Properties
    public bool $showAiModal = false;
    public string $ai_mode = 'current'; // 'current' | 'batch'
    public string $ai_topik = '';
    public string $ai_tipe_soal = 'pilihan_ganda';
    public string $ai_kesulitan = 'MOTS'; // 'LOTS' | 'MOTS' | 'HOTS'
    public int $ai_jumlah = 5; // 1-50
    public string $ai_instruksi = '';
    public string $ai_api_key = '';
    public string $ai_model = 'gemini-3.1-flash-lite';
    public bool $ai_simpan_api_key = true;
    public bool $is_generating_ai = false;

    // Import dari Teks / Copas AI Chatbot Properties
    public bool $showImportTextModal = false;
    public string $raw_text_input = '';
    public string $import_mode = 'batch'; // 'batch' | 'current'
    public float $import_default_bobot = 2.0;
    public array $parsed_soals_preview = [];
    public string $parse_source = 'lokal'; // 'ai' | 'lokal' | 'mock'
    public bool $is_parsing_text = false;
    public bool $has_parsed = false;

    // AI Answer Audit Properties
    public bool $is_auditing_answers = false;
    public bool $showAuditModal = false;
    public array $auditResults = [];
    public array $auditSummary = [
        'total' => 0,
        'valid' => 0,
        'warning' => 0,
    ];


    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(BankSoalResource::canEdit($this->record), 403, 'Anda tidak memiliki akses untuk mengedit Bank Soal ini.');
        $this->record->loadMissing(['mapel', 'kelases']);

        // Jika bank soal belum memiliki soal sama sekali, buatkan Soal No. 1 otomatis
        if ($this->record->soals()->count() === 0) {
            $firstSoal = $this->record->soals()->create([
                'nomor_urut' => 1,
                'tipe_soal' => 'pilihan_ganda',
                'bobot_nilai' => 100.0,
                'pertanyaan' => '<p>Tuliskan butir soal di sini...</p>',
                'media_type' => 'none',
            ]);

            foreach (['A', 'B', 'C', 'D'] as $index => $label) {
                $firstSoal->opsiJawabans()->create([
                    'label' => $label,
                    'teks_opsi' => '',
                    'is_jawaban_benar' => false,
                    'nomor_urut' => $index + 1,
                ]);
            }
        } else {
            // Otomatis seimbangkan ke 100 poin jika belum pas 100
            $totalCurrent = (float) $this->record->soals()->sum('bobot_nilai');
            if (abs($totalCurrent - 100.0) > 0.5 || (float) $this->record->total_bobot !== 100.0) {
                $this->record->autoDistributeBobot();
                $this->record->refresh();
            }
        }

        $first = $this->record->soals()->orderBy('nomor_urut', 'asc')->first();
        if ($first) {
            $this->selectSoal($first->id, false);
        }
    }

    public function getSoalsProperty()
    {
        $query = $this->record->soals()->with('opsiJawabans')->orderBy('nomor_urut', 'asc');

        if (filled($this->search)) {
            $query->where('pertanyaan', 'like', '%' . $this->search . '%');
        }

        return $query->get();
    }

    public function selectSoal(int $id, bool $autoSaveCurrent = true): void
    {
        if ($autoSaveCurrent && $this->selectedSoalId && $this->selectedSoalId !== $id) {
            $this->simpanSoal(false, true);
        }

        $soal = $this->record->soals()->with('opsiJawabans')->find($id);
        if (! $soal) return;

        $this->selectedSoalId = $soal->id;
        $this->nomor_urut = $soal->nomor_urut;
        $this->tipe_soal = $soal->tipe_soal;
        $this->bobot_nilai = (float) $soal->bobot_nilai;
        $this->tingkat_kesulitan = $soal->tingkat_kesulitan ?? 'MOTS';
        $this->taksonomi_bloom = $soal->taksonomi_bloom ?? 'C3';
        $this->pertanyaan = $soal->pertanyaan ?? '';
        $this->media_type = $soal->media_type ?? 'none';
        $this->existing_media_file = $soal->media_file;
        $this->media_file_upload = null;
        $this->audio_max_play = $soal->audio_max_play ?? 0;
        $this->kunci_isian = $soal->kunci_isian ?? '';
        $this->rubrik_essay = $soal->rubrik_essay ?? '';
        $this->pembahasan = $soal->pembahasan ?? '';

        $this->opsi_jawabans = $soal->opsiJawabans->map(fn ($o) => [
            'id' => $o->id,
            'label' => $o->label,
            'teks_opsi' => $o->teks_opsi ?? '',
            'gambar_opsi' => $o->gambar_opsi,
            'is_jawaban_benar' => (bool) $o->is_jawaban_benar,
            'pasangan_matching' => $o->pasangan_matching ?? '',
        ])->toArray();

        // Default opsi jika kosong
        if (empty($this->opsi_jawabans) && in_array($this->tipe_soal, ['pilihan_ganda', 'pg_kompleks', 'benar_salah'])) {
            $this->resetDefaultOptions($this->tipe_soal);
        }

        $this->dispatch('soal-loaded',
            pertanyaan: $this->pertanyaan,
            pembahasan: $this->pembahasan,
        );
    }

    public function updatedTipeSoal(string $newType): void
    {
        if ($newType === 'benar_salah') {
            $this->opsi_jawabans = [
                ['label' => 'A', 'teks_opsi' => 'Benar', 'gambar_opsi' => null, 'is_jawaban_benar' => false, 'pasangan_matching' => ''],
                ['label' => 'B', 'teks_opsi' => 'Salah', 'gambar_opsi' => null, 'is_jawaban_benar' => false, 'pasangan_matching' => ''],
            ];
        } elseif ($newType === 'menjodohkan') {
            $this->opsi_jawabans = [
                ['label' => '1', 'teks_opsi' => '', 'gambar_opsi' => null, 'is_jawaban_benar' => false, 'pasangan_matching' => ''],
                ['label' => '2', 'teks_opsi' => '', 'gambar_opsi' => null, 'is_jawaban_benar' => false, 'pasangan_matching' => ''],
                ['label' => '3', 'teks_opsi' => '', 'gambar_opsi' => null, 'is_jawaban_benar' => false, 'pasangan_matching' => ''],
            ];
        } elseif (in_array($newType, ['pilihan_ganda', 'pg_kompleks']) && count($this->opsi_jawabans) < 2) {
            $this->resetDefaultOptions($newType);
        } elseif ($newType === 'pilihan_ganda') {
            // Jika pindah ke pilihan ganda, pastikan hanya 1 kunci yang aktif
            $found = false;
            foreach ($this->opsi_jawabans as $i => $opt) {
                if (!empty($opt['is_jawaban_benar'])) {
                    $this->opsi_jawabans[$i]['is_jawaban_benar'] = ! $found;
                    $found = true;
                }
            }
        }
    }

    protected function resetDefaultOptions(string $type): void
    {
        $this->opsi_jawabans = [];
        foreach (['A', 'B', 'C', 'D'] as $label) {
            $this->opsi_jawabans[] = [
                'label' => $label,
                'teks_opsi' => '',
                'gambar_opsi' => null,
                'is_jawaban_benar' => false,
                'pasangan_matching' => '',
            ];
        }
    }

    public function tambahOpsi(): void
    {
        $count = count($this->opsi_jawabans);
        $this->opsi_jawabans[] = [
            'label' => chr(65 + $count),
            'teks_opsi' => '',
            'gambar_opsi' => null,
            'is_jawaban_benar' => false,
            'pasangan_matching' => '',
        ];
    }

    public function hapusOpsi(int $index): void
    {
        unset($this->opsi_jawabans[$index]);
        $this->opsi_jawabans = array_values($this->opsi_jawabans);

        // Relabel otomatis A, B, C, D...
        if ($this->tipe_soal !== 'menjodohkan') {
            foreach ($this->opsi_jawabans as $i => $opt) {
                $this->opsi_jawabans[$i]['label'] = chr(65 + $i);
            }
        }
    }

    public function pilihKunciJawaban(int $index): void
    {
        if ($this->tipe_soal === 'pg_kompleks') {
            // Multi-choice: toggle checkbox ini saja
            $this->opsi_jawabans[$index]['is_jawaban_benar'] = !($this->opsi_jawabans[$index]['is_jawaban_benar'] ?? false);
        } else {
            // Single-choice (Pilihan Ganda & Benar/Salah):
            // Centang yang ini, dan uncheck semua yang lain
            foreach ($this->opsi_jawabans as $i => $opt) {
                $this->opsi_jawabans[$i]['is_jawaban_benar'] = ($i === $index);
            }
        }

        // Simpan langsung perubahan kunci ke database agar instan tersimpan
        if ($this->selectedSoalId) {
            $soal = $this->record->soals()->find($this->selectedSoalId);
            if ($soal) {
                foreach ($this->opsi_jawabans as $opt) {
                    if (!empty($opt['id'])) {
                        $soal->opsiJawabans()->where('id', $opt['id'])->update([
                            'is_jawaban_benar' => !empty($opt['is_jawaban_benar']),
                        ]);
                    }
                }

                // Jika soal memiliki peringatan AI dan kunci yang dipilih sekarang sesuai dengan saran AI, otomatis hilangkan peringatan
                if (!empty($soal->ai_warning['saran_kunci'])) {
                    $saran = strtoupper(trim($soal->ai_warning['saran_kunci']));
                    $currentLabel = strtoupper(trim($this->opsi_jawabans[$index]['label'] ?? ''));
                    if ($currentLabel === $saran) {
                        $soal->update(['ai_warning' => null]);
                    }
                }
            }
        }
    }

    public function simpanSoal(bool $advanceToNext = false, bool $silent = false): void
    {
        if (! $this->selectedSoalId) return;

        $soal = $this->record->soals()->find($this->selectedSoalId);
        if (! $soal) return;

        // Upload media file jika ada (otomatis dikompresi)
        $mediaPath = $this->existing_media_file;
        if ($this->media_file_upload) {
            $mediaPath = app(MediaCompressionService::class)->compressAndStore(
                $this->media_file_upload,
                'soal-media',
                $this->media_type !== 'none' ? $this->media_type : null
            );
            $this->existing_media_file = $mediaPath;
            $this->media_file_upload = null;
        }

        $soal->update([
            'nomor_urut' => $this->nomor_urut,
            'tipe_soal' => $this->tipe_soal,
            'bobot_nilai' => $this->bobot_nilai,
            'tingkat_kesulitan' => $this->tingkat_kesulitan,
            'taksonomi_bloom' => $this->taksonomi_bloom,
            'pertanyaan' => $this->pertanyaan,
            'media_type' => $this->media_type,
            'media_file' => $mediaPath,
            'audio_max_play' => $this->audio_max_play,
            'kunci_isian' => $this->kunci_isian,
            'rubrik_essay' => $this->rubrik_essay,
            'pembahasan' => $this->pembahasan,
        ]);

        // Simpan Opsi Jawaban
        if (in_array($this->tipe_soal, ['pilihan_ganda', 'pg_kompleks', 'benar_salah', 'menjodohkan'])) {
            $soal->opsiJawabans()->delete();
            $order = 1;
            foreach ($this->opsi_jawabans as $opt) {
                $soal->opsiJawabans()->create([
                    'label' => $opt['label'] ?? chr(64 + $order),
                    'teks_opsi' => $opt['teks_opsi'] ?? '',
                    'gambar_opsi' => $opt['gambar_opsi'] ?? null,
                    'is_jawaban_benar' => !empty($opt['is_jawaban_benar']),
                    'pasangan_matching' => $opt['pasangan_matching'] ?? null,
                    'nomor_urut' => $order++,
                ]);
            }
        }

        if (! $silent) {
            Notification::make()
                ->title("Soal No. {$soal->nomor_urut} berhasil disimpan")
                ->success()
                ->send();
        }

        if ($advanceToNext) {
            $next = $this->record->soals()
                ->where('nomor_urut', '>', $soal->nomor_urut)
                ->orderBy('nomor_urut', 'asc')
                ->first();

            if ($next) {
                $this->selectSoal($next->id, false);
            } else {
                $this->tambahSoal();
            }
        }
    }

    public function simpanSemua(): void
    {
        if ($this->selectedSoalId) {
            $this->simpanSoal(false, true);
        }

        $this->record->refresh();
        $totalSoal = $this->record->soals()->count();

        Notification::make()
            ->title("Semua perubahan soal ({$totalSoal} butir) berhasil disimpan")
            ->success()
            ->send();
    }

    public function tambahSoal(): void
    {
        if ($this->selectedSoalId) {
            $this->simpanSoal(false, true);
        }

        $nextNomor = ((int) $this->record->soals()->max('nomor_urut')) + 1;
        $newSoal = $this->record->soals()->create([
            'nomor_urut' => $nextNomor,
            'tipe_soal' => 'pilihan_ganda',
            'bobot_nilai' => 2.0,
            'pertanyaan' => '<p></p>',
            'media_type' => 'none',
        ]);

        foreach (['A', 'B', 'C', 'D'] as $index => $label) {
            $newSoal->opsiJawabans()->create([
                'label' => $label,
                'teks_opsi' => '',
                'is_jawaban_benar' => false,
                'nomor_urut' => $index + 1,
            ]);
        }

        $this->record->autoDistributeBobot();
        $this->record->refresh();
        $this->selectSoal($newSoal->id, false);

        Notification::make()
            ->title("Soal No. {$nextNomor} ditambahkan (Bobot otomatis disesuaikan ke 100 poin)")
            ->success()
            ->send();
    }

    public function duplikatSoal(?int $id = null): void
    {
        if ($this->selectedSoalId) {
            $this->simpanSoal(false, true);
        }

        $targetId = $id ?? $this->selectedSoalId;
        $soal = $this->record->soals()->with('opsiJawabans')->find($targetId);
        if (! $soal) return;

        $nextNomor = ((int) $this->record->soals()->max('nomor_urut')) + 1;
        $replica = $soal->replicate(['id', 'created_at', 'updated_at']);
        $replica->nomor_urut = $nextNomor;
        $replica->save();

        foreach ($soal->opsiJawabans as $opt) {
            $replica->opsiJawabans()->create($opt->only([
                'label', 'teks_opsi', 'gambar_opsi', 'is_jawaban_benar', 'pasangan_matching', 'nomor_urut',
            ]));
        }

        $this->record->autoDistributeBobot();
        $this->record->refresh();
        $this->selectSoal($replica->id, false);

        Notification::make()
            ->title("Soal diduplikasi menjadi No. {$nextNomor} (Bobot otomatis 100 poin)")
            ->success()
            ->send();
    }

    public function hapusSoal(?int $id = null): void
    {
        $targetId = $id ?? $this->selectedSoalId;
        $soal = $this->record->soals()->find($targetId);
        if (! $soal) return;

        $nomorHapus = $soal->nomor_urut;
        $soal->opsiJawabans()->delete();
        $soal->delete();

        // Rapikan kembali nomor urut 1, 2, 3...
        $remaining = $this->record->soals()->orderBy('nomor_urut', 'asc')->get();
        $num = 1;
        foreach ($remaining as $r) {
            $r->update(['nomor_urut' => $num++]);
        }

        $this->record->autoDistributeBobot();
        $this->record->refresh();

        $next = $this->record->soals()->where('nomor_urut', '>=', $nomorHapus)->orderBy('nomor_urut', 'asc')->first()
            ?? $this->record->soals()->orderBy('nomor_urut', 'desc')->first();

        if ($next) {
            $this->selectSoal($next->id, false);
        } else {
            $this->tambahSoal();
        }

        Notification::make()
            ->title("Soal No. {$nomorHapus} telah dihapus")
            ->warning()
            ->send();
    }

    public function updatedMediaFileUpload(): void
    {
        if (! $this->media_file_upload) return;

        try {
            $mediaPath = app(MediaCompressionService::class)->compressAndStore(
                $this->media_file_upload,
                'soal-media',
                $this->media_type !== 'none' ? $this->media_type : null
            );

            $this->existing_media_file = $mediaPath;
            $this->media_file_upload = null;

            if ($this->selectedSoalId) {
                $this->record->soals()->where('id', $this->selectedSoalId)->update([
                    'media_file' => $mediaPath,
                    'media_type' => $this->media_type,
                ]);
            }

            Notification::make()
                ->title('File media berhasil dikompresi & disimpan')
                ->body('Media telah dioptimalkan agar siswa dapat memuat soal dengan cepat.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal mengompresi media')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function hapusMediaFile(): void
    {
        $this->existing_media_file = null;
        $this->media_file_upload = null;

        if ($this->selectedSoalId) {
            $this->record->soals()->where('id', $this->selectedSoalId)->update([
                'media_file' => null,
            ]);
        }
    }

    /**
     * API Key AI bersifat terpusat (GEMINI_API_KEY di .env, dikelola Admin).
     * Hanya Admin yang boleh mengisi/mengganti key; Guru selalu memakai key terpusat.
     * Mengembalikan key yang diketik Admin, atau null agar service memakai key terpusat.
     */
    protected function resolveApiKeyInput(): ?string
    {
        if (!(auth()->user()?->isAdmin() ?? false)) {
            $this->ai_api_key = '';

            return null;
        }

        $key = trim($this->ai_api_key);

        return $key !== '' ? $key : null;
    }
    public function openAiModal(string $mode = 'current'): void
    {
        $this->ai_mode = $mode;
        $this->ai_tipe_soal = $this->tipe_soal;
        if (empty($this->ai_model)) {
            $this->ai_model = config('ai.gemini.model', 'gemini-3.1-flash-lite');
        }
        if (empty($this->ai_topik)) {
            $this->ai_topik = $this->record->judul ?? '';
        }
        $this->showAiModal = true;
    }

    public function closeAiModal(): void
    {
        $this->showAiModal = false;
    }

    /**
     * Hapus butir soal dummy bawaan (No. 1 kosong) jika ada,
     * sebelum batch AI generate atau batch text parser menambahkan soal baru.
     */
    protected function cleanupInitialDummySoal(): void
    {
        if ($this->record->soals()->count() === 1) {
            $first = $this->record->soals()->first();
            if ($first) {
                $cleanText = trim(strip_tags((string) $first->pertanyaan));
                $isPlaceholder = in_array($cleanText, [
                    '',
                    'Tuliskan butir soal di sini...',
                    'Tuliskan butir soal di sini',
                    '&nbsp;',
                ]);
                $hasNoCorrectKey = ! $first->opsiJawabans()->where('is_jawaban_benar', true)->exists();

                if ($isPlaceholder && $hasNoCorrectKey) {
                    $first->opsiJawabans()->delete();
                    $first->delete();
                    $this->selectedSoalId = null;
                }
            }
        }
    }

    public function generateWithAi(?AiQuestionService $aiService = null): void
    {
        $aiService = $aiService ?? app(AiQuestionService::class);

        $this->validate([

            'ai_topik' => 'required|min:3',
            'ai_jumlah' => 'required|integer|min:1|max:50',
        ], [
            'ai_topik.required' => 'Topik atau materi soal wajib diisi.',
            'ai_topik.min' => 'Topik soal minimal 3 karakter.',
            'ai_jumlah.max' => 'Batas maksimal generate soal masal adalah 50 butir.',
        ]);

        $this->is_generating_ai = true;

        try {
            $apiKey = $this->resolveApiKeyInput();
            if (filled($apiKey) && $this->ai_simpan_api_key) {
                $aiService->saveApiKeyToEnv($apiKey, 'gemini');
                config(['ai.gemini.api_key' => $apiKey]);
            }

            $jumlahToGenerate = $this->ai_mode === 'current' ? 1 : $this->ai_jumlah;

            $generatedItems = $aiService->generateSoals([
                'topik' => $this->ai_topik,
                'mapel' => $this->record->mapel?->nama_mapel ?? 'Mata Pelajaran',
                'tingkat' => $this->record->tingkat ? "Kelas {$this->record->tingkat}" : 'Semua Tingkat',
                'tipe_soal' => $this->ai_tipe_soal,
                'kesulitan' => $this->ai_kesulitan,
                'jumlah' => $jumlahToGenerate,
                'instruksi_tambahan' => $this->ai_instruksi,
                'api_key' => $apiKey ?: null,
                'provider' => 'gemini',
                'model' => $this->ai_model ?: 'gemini-3.1-flash-lite',
            ]);

            if (empty($generatedItems)) {
                throw new \Exception('AI tidak menghasilkan butir soal.');
            }

            if ($this->ai_mode === 'current') {
                // Terapkan ke butir soal yang sedang aktif di editor
                $first = $generatedItems[0];
                $this->tipe_soal = $first['tipe_soal'];
                $this->bobot_nilai = $first['bobot_nilai'];
                $this->pertanyaan = $first['pertanyaan'];
                $this->opsi_jawabans = $first['opsi_jawabans'];
                $this->kunci_isian = $first['kunci_isian'];
                $this->rubrik_essay = $first['rubrik_essay'];
                $this->pembahasan = $first['pembahasan'];

                // Simpan langsung perubahan ke database untuk soal aktif
                $this->simpanSoal(false);

                // Sinkronkan editor tampilan
                $this->dispatch('soal-loaded',
                    pertanyaan: $this->pertanyaan,
                    pembahasan: $this->pembahasan,
                );

                Notification::make()
                    ->title("Soal No. {$this->nomor_urut} berhasil digenerate oleh AI!")
                    ->success()
                    ->send();
            } else {
                // Batch mode: Bersihkan soal dummy bawaan No. 1 jika masih kosong
                $this->cleanupInitialDummySoal();

                // Tambahkan butir-butir soal baru ke database
                $startNomor = ((int) $this->record->soals()->max('nomor_urut')) + 1;
                $firstNewId = null;

                foreach ($generatedItems as $item) {
                    $newSoal = $this->record->soals()->create([
                        'nomor_urut' => $startNomor++,
                        'tipe_soal' => $item['tipe_soal'],
                        'bobot_nilai' => $item['bobot_nilai'],
                        'tingkat_kesulitan' => $item['tingkat_kesulitan'] ?? $this->ai_kesulitan,
                        'taksonomi_bloom' => $item['taksonomi_bloom'] ?? (match($this->ai_kesulitan) { 'HOTS' => 'C4', 'LOTS' => 'C2', default => 'C3' }),
                        'pertanyaan' => $item['pertanyaan'],
                        'media_type' => 'none',
                        'kunci_isian' => $item['kunci_isian'] ?? '',
                        'rubrik_essay' => $item['rubrik_essay'] ?? '',
                        'pembahasan' => $item['pembahasan'] ?? '',
                    ]);

                    if (!$firstNewId) $firstNewId = $newSoal->id;

                    if (!empty($item['opsi_jawabans'])) {
                        foreach ($item['opsi_jawabans'] as $order => $opt) {
                            $newSoal->opsiJawabans()->create([
                                'label' => $opt['label'] ?? chr(65 + $order),
                                'teks_opsi' => $opt['teks_opsi'] ?? '',
                                'gambar_opsi' => null,
                                'is_jawaban_benar' => !empty($opt['is_jawaban_benar']),
                                'pasangan_matching' => $opt['pasangan_matching'] ?? null,
                                'nomor_urut' => $order + 1,
                            ]);
                        }
                    }
                }

                if ($firstNewId) {
                    $this->record->autoDistributeBobot();
                    $this->record->refresh();
                    $this->selectSoal($firstNewId, false);
                }

                Notification::make()
                    ->title(count($generatedItems) . " butir soal baru berhasil digenerate (Bobot otomatis 100 poin)!")
                    ->success()
                    ->send();
            }

            $this->showAiModal = false;
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Generate Soal dengan AI')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        } finally {
            $this->is_generating_ai = false;
        }
    }

    public function generatePembahasanWithAi(?AiQuestionService $aiService = null): void
    {
        $aiService = $aiService ?? app(AiQuestionService::class);

        if (empty(trim(strip_tags($this->pertanyaan)))) {

            Notification::make()->title('Teks pokok soal masih kosong.')->warning()->send();
            return;
        }

        try {
            $apiKey = $this->resolveApiKeyInput();
            $pembahasan = $aiService->generatePembahasan(
                $this->pertanyaan,
                $this->opsi_jawabans,
                filled($apiKey) ? $apiKey : null,
                'gemini',
                $this->ai_model ?: 'gemini-3.1-flash-lite'
            );

            $this->pembahasan = $pembahasan;

            Notification::make()
                ->title('Pembahasan berhasil dibuat oleh AI!')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Membuat Pembahasan AI')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openImportTextModal(string $mode = 'batch'): void
    {
        $this->import_mode = $mode;
        $this->showImportTextModal = true;
        $this->has_parsed = false;
        $this->parsed_soals_preview = [];
        if (empty($this->ai_model)) {
            $this->ai_model = config('ai.gemini.model', 'gemini-3.1-flash-lite');
        }
    }

    public function closeImportTextModal(): void
    {
        $this->showImportTextModal = false;
    }

    public function resetImportTextPreview(): void
    {
        $this->has_parsed = false;
        $this->parsed_soals_preview = [];
    }

    public function loadSampleText(): void
    {
        $this->raw_text_input = "1. Jika diketahui f(x) = 2x^2 + 5x - 3, berapakah nilai f(2)?\n" .
            "A. 11\n" .
            "B. 15\n" .
            "C. 18\n" .
            "D. 21\n" .
            "Kunci: B\n" .
            "Pembahasan: Substitusikan x = 2 ke fungsi: f(2) = 2(2)^2 + 5(2) - 3 = 8 + 10 - 3 = 15.\n\n" .
            "2. Organel sel yang berfungsi sebagai tempat berlangsungnya respirasi aerob dan penghasil utama energi (ATP) adalah...\n" .
            "A. Ribosom\n" .
            "B. Lisosom\n" .
            "C. Mitokondria\n" .
            "D. Badan Golgi\n" .
            "Kunci: C\n" .
            "Pembahasan: Mitokondria adalah penghasil energi seluler (ATP) melalui siklus Krebs dan rantai transpor elektron.";
    }

    public function hapusParsedItem(int $index): void
    {
        unset($this->parsed_soals_preview[$index]);
        $this->parsed_soals_preview = array_values($this->parsed_soals_preview);
        if (empty($this->parsed_soals_preview)) {
            $this->has_parsed = false;
        }
    }

    public function parseTextWithAi(?AiQuestionService $aiService = null): void
    {
        $aiService = $aiService ?? app(AiQuestionService::class);

        $this->validate([
            'raw_text_input' => 'required|string|min:10',
            'import_default_bobot' => 'required|numeric|min:0.1',
        ], [
            'raw_text_input.required' => 'Silakan tempelkan (paste) teks soal dari chatbot terlebih dahulu.',
            'raw_text_input.min' => 'Teks soal terlalu pendek (minimal 10 karakter).',
            'import_default_bobot.required' => 'Bobot default wajib diisi.',
            'import_default_bobot.min' => 'Bobot minimal adalah 0.1 poin.',
        ]);

        $this->is_parsing_text = true;

        try {
            $apiKey = $this->resolveApiKeyInput();
            if (filled($apiKey) && $this->ai_simpan_api_key) {
                $aiService->saveApiKeyToEnv($apiKey, 'gemini');
                config(['ai.gemini.api_key' => $apiKey]);
            }

            $results = $aiService->parseRawTextToSoals($this->raw_text_input, [
                'bobot_nilai' => $this->import_default_bobot,
                'api_key' => $apiKey ?: null,
                'provider' => 'gemini',
                'model' => $this->ai_model ?: 'gemini-3.1-flash-lite',
            ]);

            if (empty($results)) {
                throw new \Exception('Tidak dapat mendeteksi atau membedah butir soal dari teks yang diberikan.');
            }

            $this->parsed_soals_preview = $results;
            $this->parse_source = $aiService->lastParseSource ?? 'lokal';
            $this->has_parsed = true;

            Notification::make()
                ->title(count($results) . ' butir soal berhasil dibedah oleh AI!')
                ->body('Silakan tinjau butir soal sebelum disimpan ke Bank Soal.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Membedah Teks Soal')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        } finally {
            $this->is_parsing_text = false;
        }
    }

    public function simpanParsedSoals(): void
    {
        if (empty($this->parsed_soals_preview)) {
            Notification::make()
                ->title('Tidak ada butir soal untuk disimpan.')
                ->warning()
                ->send();
            return;
        }

        if ($this->import_mode === 'current') {
            // Terapkan butir pertama ke soal yang sedang aktif
            $item = $this->parsed_soals_preview[0];
            $this->tipe_soal = $item['tipe_soal'];
            $this->bobot_nilai = (float) ($item['bobot_nilai'] ?? $this->import_default_bobot);
            $this->tingkat_kesulitan = $item['tingkat_kesulitan'] ?? 'MOTS';
            $this->taksonomi_bloom = $item['taksonomi_bloom'] ?? 'C3';
            $this->pertanyaan = $item['pertanyaan'];
            $this->opsi_jawabans = $item['opsi_jawabans'] ?? [];
            $this->kunci_isian = $item['kunci_isian'] ?? '';
            $this->rubrik_essay = $item['rubrik_essay'] ?? '';
            $this->pembahasan = $item['pembahasan'] ?? '';

            $this->simpanSoal(false);

            $this->dispatch('soal-loaded',
                pertanyaan: $this->pertanyaan,
                pembahasan: $this->pembahasan,
            );

            Notification::make()
                ->title("Soal No. {$this->nomor_urut} berhasil diperbarui dari teks!")
                ->success()
                ->send();
        } else {
            // Batch mode: Bersihkan soal dummy bawaan No. 1 jika masih kosong
            $this->cleanupInitialDummySoal();

            // Tambahkan butir-butir baru ke bank soal dalam 1 transaksi DB & bulk insert opsi
            $startNomor = ((int) $this->record->soals()->max('nomor_urut')) + 1;
            $firstNewId = null;
            $now = now();
            $opsiRows = [];

            \Illuminate\Support\Facades\DB::transaction(function () use (&$startNomor, &$firstNewId, &$opsiRows, $now) {
                foreach ($this->parsed_soals_preview as $item) {
                    $newSoal = $this->record->soals()->create([
                        'nomor_urut' => $startNomor++,
                        'tipe_soal' => $item['tipe_soal'],
                        'bobot_nilai' => (float) ($item['bobot_nilai'] ?? $this->import_default_bobot),
                        'tingkat_kesulitan' => $item['tingkat_kesulitan'] ?? 'MOTS',
                        'taksonomi_bloom' => $item['taksonomi_bloom'] ?? 'C3',
                        'pertanyaan' => $item['pertanyaan'],
                        'media_type' => 'none',
                        'kunci_isian' => $item['kunci_isian'] ?? '',
                        'rubrik_essay' => $item['rubrik_essay'] ?? '',
                        'pembahasan' => $item['pembahasan'] ?? '',
                    ]);

                    if (!$firstNewId) {
                        $firstNewId = $newSoal->id;
                    }

                    if (!empty($item['opsi_jawabans'])) {
                        foreach ($item['opsi_jawabans'] as $order => $opt) {
                            $opsiRows[] = [
                                'soal_id' => $newSoal->id,
                                'label' => $opt['label'] ?? chr(65 + $order),
                                'teks_opsi' => $opt['teks_opsi'] ?? '',
                                'gambar_opsi' => null,
                                'is_jawaban_benar' => !empty($opt['is_jawaban_benar']),
                                'pasangan_matching' => $opt['pasangan_matching'] ?? null,
                                'nomor_urut' => $order + 1,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }

                if (!empty($opsiRows)) {
                    \App\Models\OpsiJawaban::insert($opsiRows);
                }

                if ($this->import_default_bobot == 2.0) {
                    // Otomatis sesuaikan bobot seluruh bank soal ke skala 100 poin (rasio 75:25)
                    $this->record->autoDistributeBobot();
                    $this->record->refresh();
                }
            });

            if ($firstNewId) {
                $this->selectSoal($firstNewId, false);
            }

            Notification::make()
                ->title(count($this->parsed_soals_preview) . " butir soal baru berhasil ditambahkan!")
                ->success()
                ->send();
        }

        $this->showImportTextModal = false;
        $this->has_parsed = false;
        $this->parsed_soals_preview = [];
        $this->raw_text_input = '';
    }

    public function openAuditModal(): void
    {
        $this->showAuditModal = true;
    }

    public function closeAuditModal(): void
    {
        $this->showAuditModal = false;
    }

    /**
     * Audit seluruh kunci jawaban butir soal secara masal menggunakan AI
     */
    public function auditAllKunciJawaban(): void
    {
        $this->is_auditing_answers = true;

        try {
            $soals = $this->record->soals()->with('opsiJawabans')->orderBy('nomor_urut', 'asc')->get();
            if ($soals->isEmpty()) {
                Notification::make()
                    ->title('Belum Ada Butir Soal')
                    ->body('Tambahkan butir soal terlebih dahulu untuk diperiksa kuncinya.')
                    ->warning()
                    ->send();
                $this->is_auditing_answers = false;
                return;
            }

            // Simpan perubahan form saat ini dulu jika ada
            if ($this->selectedSoalId) {
                $this->simpanSoal(false, true);
            }

            $soalsData = [];
            foreach ($soals as $s) {
                $opsiList = [];
                $kunciGuru = [];
                foreach ($s->opsiJawabans as $o) {
                    $opsiList[] = [
                        'id' => $o->id,
                        'label' => $o->label,
                        'teks' => strip_tags($o->teks_opsi ?? ''),
                        'is_benar' => (bool) $o->is_jawaban_benar,
                    ];
                    if ($o->is_jawaban_benar) {
                        $kunciGuru[] = $o->label ?: "Opsi #{$o->nomor_urut}";
                    }
                }

                $kunciSaatIniStr = implode(', ', $kunciGuru);
                if (empty($kunciSaatIniStr) && in_array($s->tipe_soal, ['isian', 'essay'])) {
                    $kunciSaatIniStr = $s->kunci_isian ?: '-';
                }

                $soalsData[] = [
                    'id' => $s->id,
                    'nomor_urut' => $s->nomor_urut,
                    'tipe_soal' => $s->tipe_soal,
                    'pertanyaan' => strip_tags($s->pertanyaan ?? ''),
                    'opsi' => $opsiList,
                    'kunci_saat_ini' => $kunciSaatIniStr ?: '-',
                    'kunci_isian' => $s->kunci_isian,
                ];
            }

            $aiService = app(\App\Services\AiQuestionService::class);
            $results = $aiService->auditKunciJawaban($soalsData, [
                'apiKey' => $this->ai_api_key ?: null,
                'model' => $this->ai_model ?: config('ai.gemini.model', 'gemini-3.1-flash-lite'),
                'mapel' => $this->record->mapel?->nama_mapel,
                'kelas' => $this->record->nama_kelas,
            ]);

            $validCount = 0;
            $warningCount = 0;
            $resultsById = collect($results)->keyBy('id');

            foreach ($soals as $soal) {
                $eval = $resultsById->get($soal->id);
                if ($eval) {
                    if (!$eval['is_correct'] || $eval['status'] === 'warning') {
                        $warningCount++;
                        $soal->update([
                            'ai_warning' => [
                                'status' => 'warning',
                                'kunci_saat_ini' => $eval['kunci_saat_ini'] ?: '-',
                                'saran_kunci' => $eval['saran_kunci'] ?: null,
                                'alasan' => $eval['alasan'] ?: 'Kunci jawaban terindikasi kurang tepat menurut analisis AI.',
                                'checked_at' => now()->toDateTimeString(),
                            ],
                        ]);
                    } else {
                        $validCount++;
                        if ($soal->ai_warning) {
                            $soal->update(['ai_warning' => null]);
                        }
                    }
                }
            }

            $this->auditSummary = [
                'total' => count($soals),
                'valid' => $validCount,
                'warning' => $warningCount,
            ];
            $this->auditResults = $results;
            $this->showAuditModal = true;

            // Refresh soal aktif
            if ($this->selectedSoalId) {
                $this->selectSoal($this->selectedSoalId, false);
            }

            if ($warningCount === 0) {
                Notification::make()
                    ->title('Seluruh Kunci Jawaban Valid! 🎉')
                    ->body("AI telah memeriksa {$validCount} butir soal dan seluruh kunci jawaban sudah tepat.")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title("Audit Selesai: {$warningCount} Butir Perlu Ditinjau ⚠️")
                    ->body("Tanda peringatan telah disematkan pada butir soal terkait. Kunci asli Anda tidak diganti otomatis.")
                    ->warning()
                    ->send();
            }

        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Melakukan Audit Kunci Jawaban')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->is_auditing_answers = false;
        }
    }

    /**
     * Audit kunci jawaban untuk 1 butir soal tertentu
     */
    public function auditSingleSoal(?int $soalId = null): void
    {
        $id = $soalId ?: $this->selectedSoalId;
        if (!$id) return;

        $soal = $this->record->soals()->with('opsiJawabans')->find($id);
        if (!$soal) return;

        $this->simpanSoal(false, true);
        $soal->refresh();

        $opsiList = [];
        $kunciGuru = [];
        foreach ($soal->opsiJawabans as $o) {
            $opsiList[] = [
                'id' => $o->id,
                'label' => $o->label,
                'teks' => strip_tags($o->teks_opsi ?? ''),
                'is_benar' => (bool) $o->is_jawaban_benar,
            ];
            if ($o->is_jawaban_benar) {
                $kunciGuru[] = $o->label ?: "Opsi #{$o->nomor_urut}";
            }
        }

        $soalData = [[
            'id' => $soal->id,
            'nomor_urut' => $soal->nomor_urut,
            'tipe_soal' => $soal->tipe_soal,
            'pertanyaan' => strip_tags($soal->pertanyaan ?? ''),
            'opsi' => $opsiList,
            'kunci_saat_ini' => implode(', ', $kunciGuru) ?: ($soal->kunci_isian ?: '-'),
            'kunci_isian' => $soal->kunci_isian,
        ]];

        try {
            $aiService = app(\App\Services\AiQuestionService::class);
            $results = $aiService->auditKunciJawaban($soalData, [
                'apiKey' => $this->ai_api_key ?: null,
                'model' => $this->ai_model ?: config('ai.gemini.model', 'gemini-3.1-flash-lite'),
                'mapel' => $this->record->mapel?->nama_mapel,
                'kelas' => $this->record->nama_kelas,
            ]);

            $eval = $results[0] ?? null;
            if ($eval) {
                if (!$eval['is_correct'] || $eval['status'] === 'warning') {
                    $soal->update([
                        'ai_warning' => [
                            'status' => 'warning',
                            'kunci_saat_ini' => $eval['kunci_saat_ini'] ?: '-',
                            'saran_kunci' => $eval['saran_kunci'] ?: null,
                            'alasan' => $eval['alasan'] ?: 'Kunci jawaban terindikasi kurang tepat menurut analisis AI.',
                            'checked_at' => now()->toDateTimeString(),
                        ],
                    ]);

                    $this->selectSoal($id, false);

                    Notification::make()
                        ->title("Peringatan AI Soal No. {$soal->nomor_urut} ⚠️")
                        ->body("Kunci saat ini ({$eval['kunci_saat_ini']}) diragukan. Saran AI: " . ($eval['saran_kunci'] ?: 'Tinjau kembali') . ". Kunci asli tidak diganti otomatis.")
                        ->warning()
                        ->send();
                } else {
                    $soal->update(['ai_warning' => null]);
                    $this->selectSoal($id, false);

                    Notification::make()
                        ->title("Kunci Soal No. {$soal->nomor_urut} Valid! ✅")
                        ->body("AI memverifikasi bahwa kunci jawaban sudah tepat sesuai konsep materi.")
                        ->success()
                        ->send();
                }
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Mengecek Kunci Soal')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Terapkan kunci jawaban yang disarankan oleh AI (1-klik konfirmasi guru)
     */
    public function terapkanSaranAi(int $soalId): void
    {
        $soal = $this->record->soals()->with('opsiJawabans')->find($soalId);
        if (!$soal || empty($soal->ai_warning['saran_kunci'])) {
            return;
        }

        $saran = trim($soal->ai_warning['saran_kunci']);

        if (in_array($soal->tipe_soal, ['pilihan_ganda', 'benar_salah'])) {
            foreach ($soal->opsiJawabans as $opsi) {
                $isMatch = (strtoupper(trim($opsi->label)) === strtoupper($saran));
                $opsi->update(['is_jawaban_benar' => $isMatch]);
            }
        } elseif ($soal->tipe_soal === 'pg_kompleks') {
            $saranLabels = array_map('trim', explode(',', strtoupper($saran)));
            foreach ($soal->opsiJawabans as $opsi) {
                $isMatch = in_array(strtoupper(trim($opsi->label)), $saranLabels);
                $opsi->update(['is_jawaban_benar' => $isMatch]);
            }
        } elseif (in_array($soal->tipe_soal, ['isian', 'essay'])) {
            $soal->update(['kunci_isian' => $saran]);
        }

        // Hapus peringatan AI setelah kunci disesuaikan
        $soal->update(['ai_warning' => null]);

        if ($this->selectedSoalId === $soalId) {
            $this->selectSoal($soalId, false);
        }

        Notification::make()
            ->title("Kunci Jawaban Soal No. {$soal->nomor_urut} Berhasil Disesuaikan")
            ->body("Kunci jawaban telah diubah menjadi: Opsi {$saran}. Tanda peringatan telah dihilangkan.")
            ->success()
            ->send();
    }

    /**
     * Abaikan saran AI dan bersihkan peringatan (pertahankan kunci asli guru)
     */
    public function abaikanPeringatanAi(int $soalId): void
    {
        $soal = $this->record->soals()->find($soalId);
        if (!$soal) return;

        $soal->update(['ai_warning' => null]);

        if ($this->selectedSoalId === $soalId) {
            $this->selectSoal($soalId, false);
        }

        Notification::make()
            ->title("Peringatan AI Diabaikan")
            ->body("Kunci jawaban asli guru pada Soal No. {$soal->nomor_urut} tetap dipertahankan.")
            ->info()
            ->send();
    }

    /**
     * Bersihkan seluruh peringatan AI pada paket bank soal ini
     */
    public function bersihkanSemuaPeringatanAi(): void
    {
        $this->record->soals()->update(['ai_warning' => null]);

        if ($this->selectedSoalId) {
            $this->selectSoal($this->selectedSoalId, false);
        }

        $this->showAuditModal = false;

        Notification::make()
            ->title('Seluruh Peringatan AI Berhasil Dibersihkan')
            ->body('Semua tanda peringatan kunci jawaban telah dihapus.')
            ->success()
            ->send();
    }


    protected function getHeaderActions(): array
    {
        return [
            Action::make('aturKesulitanMasal')
                ->label('Atur Kesulitan (MOTS/HOTS)')
                ->icon(Heroicon::OutlinedScale)
                ->color('info')
                ->tooltip('Ubah tingkat kesulitan soal secara masal atau sinkronkan ulang Taksonomi Bloom.')
                ->modalHeading('Atur Tingkat Kesulitan Soal Masal')
                ->modalDescription('Pilih metode pengaturan tingkat kesulitan untuk butir soal pada paket ujian ini.')
                ->form([
                    Select::make('mode_atur')
                        ->label('Metode Pengaturan')
                        ->options([
                            'deteksi_ai' => '⚡ Deteksi Ulang Otomatis (Berdasarkan KKO & Skenario Kasus)',
                            'semua_mots' => 'Ubah Semua Soal Menjadi MOTS (C3)',
                            'semua_hots' => 'Ubah Semua Soal Menjadi HOTS (C4)',
                            'semua_lots' => 'Ubah Semua Soal Menjadi LOTS (C2)',
                        ])
                        ->default('deteksi_ai')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $mode = $data['mode_atur'] ?? 'deteksi_ai';
                    $soals = $this->record->soals()->orderBy('nomor_urut')->get();

                    if ($mode === 'semua_mots') {
                        foreach ($soals as $s) {
                            $s->update(['tingkat_kesulitan' => 'MOTS', 'taksonomi_bloom' => 'C3']);
                        }
                    } elseif ($mode === 'semua_hots') {
                        foreach ($soals as $s) {
                            $s->update(['tingkat_kesulitan' => 'HOTS', 'taksonomi_bloom' => 'C4']);
                        }
                    } elseif ($mode === 'semua_lots') {
                        foreach ($soals as $s) {
                            $s->update(['tingkat_kesulitan' => 'LOTS', 'taksonomi_bloom' => 'C2']);
                        }
                    } else { // deteksi_ai
                        foreach ($soals as $s) {
                            $bloom = AiQuestionService::inferBloomTaxonomy((string) $s->pertanyaan);
                            $s->update([
                                'tingkat_kesulitan' => $bloom['tingkat_kesulitan'],
                                'taksonomi_bloom' => $bloom['taksonomi_bloom'],
                            ]);
                        }
                    }

                    $this->record->autoDistributeBobot();
                    $this->record->refresh();
                    if ($this->selectedSoalId) {
                        $this->selectSoal($this->selectedSoalId);
                    }

                    Notification::make()
                        ->title('Tingkat kesulitan dan pembagian bobot 100 poin berhasil diperbarui!')
                        ->success()
                        ->send();
                }),

            Action::make('sesuaikanBobot')
                ->label('Bagi Rata Bobot (100 Poin)')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('success')
                ->tooltip('Bobot soal otomatis dibagi sama rata ke total 100 poin (misal 10 soal = masing-masing 10 poin, 40 soal = 2.5 poin).')
                ->requiresConfirmation()
                ->modalHeading('Hitung Ulang & Bagi Rata Bobot Soal (100 Poin)?')
                ->modalDescription('Sistem akan membagi rata total 100 poin ke seluruh butir soal secara seimbang dan rapi (untuk soal campuran: 75% objektif dan 25% essay). Klik konfirmasi untuk memproses.')
                ->action(function () {
                    $this->record->autoDistributeBobot();
                    $this->record->refresh();
                    if ($this->selectedSoalId) {
                        $this->selectSoal($this->selectedSoalId);
                    }
                    Notification::make()->title('Bobot seluruh butir soal berhasil dibagi sama rata ke total 100 poin!')->success()->send();
                }),

            Action::make('pengaturanPaket')
                ->label('Pengaturan Paket')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->modalHeading('Pengaturan Paket Bank Soal')
                ->modalWidth(Width::FourExtraLarge)
                ->form([
                    Grid::make(3)->schema([
                        TextInput::make('judul')
                            ->label('Judul Bank Soal')
                            ->required()
                            ->columnSpan(2),

                        TextInput::make('kode_bank')
                            ->label('Kode Soal (Bank Soal)')
                            ->disabled()
                            ->dehydrated(),

                        Select::make('mapel_id')
                            ->label('Mata Pelajaran')
                            ->options(function () {
                                $user = auth()->user();
                                $query = Mapel::query();
                                if ($user && $user->isGuru()) {
                                    $guruMapelIds = $user->mapels()->pluck('mapels.id')->toArray();
                                    if (!empty($guruMapelIds)) {
                                        $query->whereIn('id', $guruMapelIds);
                                    }
                                }
                                return $query->pluck('nama_mapel', 'id');
                            })
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('tingkat')
                            ->label('Tingkat')
                            ->options([
                                'Semua' => 'Semua Tingkat',
                                '10' => 'Kelas X (10)',
                                '11' => 'Kelas XI (11)',
                                '12' => 'Kelas XII (12)',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, $set, $get) {
                                if (!empty($state) && $state !== 'Semua') {
                                    $current = (array) ($get('kelases') ?? []);
                                    if (!empty($current)) {
                                        $validIds = Kelas::where('tingkat', $state)
                                            ->pluck('id')
                                            ->map(fn ($id) => (string) $id)
                                            ->toArray();
                                        $set('kelases', array_values(array_intersect(
                                            array_map('strval', $current),
                                            $validIds
                                        )));
                                    }
                                }
                            }),

                        TextInput::make('total_bobot')
                            ->label('Target Bobot')
                            ->numeric()
                            ->suffix('poin'),

                        Select::make('kelases')
                            ->label('Target Rombel')
                            ->placeholder('Pilih satu atau beberapa rombel / kelas sasaran...')
                            ->helperText('Rombongan belajar sasaran yang berhak menggunakan paket bank soal ini.')
                            ->options(function ($get) {
                                $tingkat = $get('tingkat');
                                $user = auth()->user();
                                $query = Kelas::query();

                                if ($user && $user->isGuru()) {
                                    $guruKelasIds = $user->kelases()->pluck('kelas.id')->toArray();
                                    if (!empty($guruKelasIds)) {
                                        $query->whereIn('id', $guruKelasIds);
                                    }
                                }

                                if (!empty($tingkat) && $tingkat !== 'Semua') {
                                    $query->where('tingkat', $tingkat);
                                }

                                return $query->orderBy('tingkat')->orderBy('nama_kelas')->pluck('nama_kelas', 'id');
                            })
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpan(3),
                    ]),

                    Grid::make(2)->schema([
                        Toggle::make('acak_soal')
                            ->label('Acak Urutan Soal')
                            ->helperText('Urutan nomor butir soal diacak untuk tiap siswa.')
                            ->default(true),

                        Toggle::make('acak_opsi')
                            ->label('Acak Opsi Pilihan Ganda')
                            ->helperText('Posisi pilihan jawaban (A, B, C, D, E) diacak untuk tiap siswa.')
                            ->default(true),
                    ]),

                    Textarea::make('deskripsi')
                        ->label('Petunjuk Pengerjaan Ujian')
                        ->rows(3),
                ])
                ->fillForm(fn () => [
                    'judul' => $this->record->judul,
                    'kode_bank' => $this->record->kode_bank,
                    'mapel_id' => $this->record->mapel_id,
                    'tingkat' => $this->record->tingkat,
                    'kelases' => $this->record->kelases()->pluck('kelas.id')->map(fn ($id) => (string) $id)->toArray(),
                    'total_bobot' => $this->record->total_bobot,
                    'deskripsi' => $this->record->deskripsi,
                    'acak_soal' => $this->record->acak_soal ?? true,
                    'acak_opsi' => $this->record->acak_opsi ?? true,
                ])
                ->action(function (array $data): void {
                    $kelases = $data['kelases'] ?? [];
                    unset($data['kelases']);

                    $this->record->update($data);
                    $this->record->kelases()->sync($kelases);
                    $this->record->loadMissing(['mapel', 'kelases']);

                    Notification::make()->title('Informasi paket & target rombel berhasil diperbarui')->success()->send();
                }),

            Action::make('kembali')
                ->label('Daftar Bank Soal')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(BankSoalResource::getUrl('index')),
        ];
    }
}

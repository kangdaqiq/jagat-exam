<x-filament-panels::page>
    @vite(['resources/css/app.css'])

    <div
        x-data="studioSoalManager()"
        @keydown.window.ctrl.enter.prevent="$wire.simpanSemua()"
        class="w-full flex flex-col gap-4 -mt-2"
    >
        {{-- ================================================================= --}}
        {{-- TOP SUBHEADER: Info Paket Bank Soal & Status Total                 --}}
        {{-- ================================================================= --}}
        <div class="bg-white dark:bg-[#1a2231] border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-theme-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="rounded-lg bg-primary-100 dark:bg-primary-950/60 text-primary-600 dark:text-primary-400 flex items-center justify-center font-bold text-lg shrink-0" style="width: 2.5rem; height: 2.5rem; min-width: 2.5rem;">
                    <svg width="20" height="20" style="width: 20px; height: 20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base font-bold text-gray-900 dark:text-white leading-tight">
                            {{ $record->judul }}
                        </h2>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-950/50 dark:text-blue-300">
                            {{ $record->kode_bank }}
                        </span>
                        @if($record->mapel)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                {{ $record->mapel->nama_mapel }}
                            </span>
                        @endif
                        @if($record->tingkat)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                Kelas {{ $record->tingkat }}
                            </span>
                        @endif
                        @if($record->kelases && $record->kelases->isNotEmpty())
                            @foreach($record->kelases as $kelas)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300" title="Target Rombel">
                                    {{ $kelas->nama_kelas }}
                                </span>
                            @endforeach
                        @endif
                    </div>
                    <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total {{ $this->soals->count() }} butir soal &bull; Akumulasi Bobot: <span class="font-bold text-primary-600 dark:text-primary-400">{{ (float) $this->soals->sum('bobot_nilai') }} Poin</span>
                            @if($record->total_bobot > 0)
                                <span class="text-gray-400">/ Target {{ (float) $record->total_bobot }} Poin</span>
                            @endif
                        </p>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60">
                            <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Bobot Otomatis 100 Poin Aktif
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a
                    href="{{ route('bank-soal.preview-guru', ['bankSoal' => $record->id]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 rounded-lg hover:bg-rose-100 transition shadow-sm"
                    title="Buka pratinjau 1 halaman penuh seluruh soal & kunci jawaban (Bold Merah) untuk mengecek hasil final"
                >
                    <svg width="15" height="15" class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Preview Guru (Full) ↗</span>
                </a>

                <a
                    href="{{ route('exam.run', ['bankSoal' => $record->id, 'preview' => 1]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 rounded-lg hover:bg-emerald-100 transition shadow-sm"
                    title="Buka pratinjau lembar ujian siswa di tab baru"
                >
                    <svg width="15" height="15" class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Pratinjau Siswa ↗</span>
                </a>

                <button
                    type="button"
                    wire:click="openImportTextModal('batch')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg text-white shadow-sm transition hover:opacity-95"
                    style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff;"
                    title="Tambah / Import soal dari hasil copas teks AI Chatbot (ChatGPT, Claude, DeepSeek, dsb)"
                >
                    <svg width="15" height="15" class="w-4 h-4 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span>Copas Teks AI</span>
                </button>

                <button
                    type="button"
                    wire:click="openAiModal('current')"

                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg text-white shadow-sm transition hover:opacity-95"
                    style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #ffffff;"
                    title="Buat soal otomatis dengan AI Agent (Google Gemini)"
                >
                    <svg width="15" height="15" class="w-4 h-4 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Generate Soal AI</span>
                </button>

                {{-- Tombol Cek Kunci Jawaban Masal dengan AI --}}
                <button
                    type="button"
                    wire:click="auditAllKunciJawaban"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg text-white shadow-sm transition hover:opacity-95 cursor-pointer"
                    style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff;"
                    title="Periksa akurasi seluruh kunci jawaban lewat AI (Jawaban tidak langsung diubah, hanya diberi tanda peringatan jika ada yang kurang tepat)"
                >
                    <svg wire:loading.remove wire:target="auditAllKunciJawaban" width="15" height="15" class="w-4 h-4 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg wire:loading wire:target="auditAllKunciJawaban" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="auditAllKunciJawaban">Cek Kunci AI (Masal)</span>
                    <span wire:loading wire:target="auditAllKunciJawaban">Memeriksa Kunci...</span>
                </button>

                @php
                    $totalWarningsInBank = $this->soals->filter(fn($s) => !empty($s->ai_warning) && ($s->ai_warning['status'] ?? '') === 'warning')->count();
                @endphp
                @if($totalWarningsInBank > 0)
                    <button
                        type="button"
                        wire:click="openAuditModal"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800 shadow-sm transition animate-pulse cursor-pointer"
                        title="Lihat hasil rangkuman {{ $totalWarningsInBank }} butir soal yang kuncinya diragukan oleh AI"
                    >
                        <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>{{ $totalWarningsInBank }} Kunci Perlu Ditinjau</span>
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="mountAction('pengaturanPaket')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/60 shadow-sm transition"
                >
                    <svg width="16" height="16" class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Pengaturan Paket
                </button>
            </div>

        </div>

        {{-- ================================================================= --}}
        {{-- MAIN 2-PANE STUDIO LAYOUT                                         --}}
        {{-- ================================================================= --}}
        <div class="flex flex-col lg:flex-row gap-5 items-start w-full">

            {{-- ------------------------------------------------------------- --}}
            {{-- PANE KIRI: Sidebar Daftar Butir Soal                          --}}
            {{-- ------------------------------------------------------------- --}}
            <aside class="w-full lg:w-80 xl:w-96 shrink-0 flex flex-col bg-white dark:bg-[#1a2231] rounded-2xl border border-gray-200 dark:border-gray-800 shadow-theme-xs overflow-hidden sticky top-4">
                {{-- Header Sidebar: Tombol Tambah Soal & Search --}}
                <div class="p-3 border-b border-gray-200 dark:border-gray-800 space-y-2.5 bg-gray-50/70 dark:bg-gray-900/80">
                    <div class="grid grid-cols-6 gap-1.5">
                        <button
                            type="button"
                            wire:click="tambahSoal"
                            wire:loading.attr="disabled"
                            class="col-span-2 inline-flex items-center justify-center gap-1 px-2 py-2 rounded-lg text-xs font-semibold text-white shadow-sm transition hover:opacity-95"
                            style="background-color: #465fff; color: #ffffff;"
                            title="Tambah 1 butir soal manual"
                        >
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>+ Tambah</span>
                        </button>

                        <button
                            type="button"
                            wire:click="openImportTextModal('batch')"
                            class="col-span-2 inline-flex items-center justify-center gap-1 px-2 py-2 rounded-lg text-xs font-semibold text-white shadow-sm transition hover:opacity-95"
                            style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff;"
                            title="Import & bedah soal dari copas teks AI chatbot (ChatGPT, dll)"
                        >
                            <svg width="13" height="13" class="w-3.5 h-3.5 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Copas Teks</span>
                        </button>

                        <button
                            type="button"
                            wire:click="openAiModal('batch')"
                            class="col-span-2 inline-flex items-center justify-center gap-1 px-2 py-2 rounded-lg text-xs font-semibold text-white shadow-sm transition hover:opacity-95"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #ffffff;"
                            title="Generate beberapa butir soal sekaligus dengan AI Agent"
                        >
                            <svg width="13" height="13" class="w-3.5 h-3.5 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>AI Batch</span>
                        </button>
                    </div>


                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <svg width="16" height="16" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Cari teks butir soal..."
                            class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500"
                        />
                    </div>

                    @if($totalWarningsInBank > 0)
                        <button
                            type="button"
                            wire:click="openAuditModal"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 text-xs font-bold rounded-lg text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-300 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800 transition cursor-pointer"
                            title="Buka daftar soal yang kuncinya diragukan"
                        >
                            <span class="flex items-center gap-1.5">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                </span>
                                <span>{{ $totalWarningsInBank }} Kunci Perlu Ditinjau</span>
                            </span>
                            <span class="text-[10px] text-amber-700 dark:text-amber-300 underline font-semibold">Tinjau &raquo;</span>
                        </button>
                    @endif
                </div>

                {{-- List Butir Soal Scrollable --}}
                <div class="overflow-y-auto max-h-[calc(100vh-320px)] divide-y divide-gray-100 dark:divide-gray-800/80 p-2 space-y-1.5">
                    @forelse($this->soals as $item)
                        @php
                            $isActive = ($item->id === $selectedSoalId);
                            $cleanText = trim(strip_tags($item->pertanyaan ?? ''));
                            if (empty($cleanText)) {
                                $cleanText = '(Belum ada teks pertanyaan)';
                            }

                            // Kunci jawaban badge logic
                            $kunciInfo = null;
                            if (in_array($item->tipe_soal, ['pilihan_ganda', 'benar_salah'])) {
                                $kunciOpsi = $item->opsiJawabans->firstWhere('is_jawaban_benar', true);
                                if ($kunciOpsi) {
                                    $kunciInfo = ['valid' => true, 'text' => 'Kunci: ' . $kunciOpsi->label];
                                } else {
                                    $kunciInfo = ['valid' => false, 'text' => 'Belum ada kunci'];
                                }
                            } elseif ($item->tipe_soal === 'pg_kompleks') {
                                $kunciCount = $item->opsiJawabans->where('is_jawaban_benar', true)->count();
                                if ($kunciCount > 0) {
                                    $kunciInfo = ['valid' => true, 'text' => $kunciCount . ' Kunci dipilih'];
                                } else {
                                    $kunciInfo = ['valid' => false, 'text' => 'Belum ada kunci'];
                                }
                            } elseif ($item->tipe_soal === 'menjodohkan') {
                                $pasangCount = $item->opsiJawabans->count();
                                $kunciInfo = ['valid' => $pasangCount > 0, 'text' => $pasangCount . ' Pasangan'];
                            } elseif ($item->tipe_soal === 'isian') {
                                if (filled($item->kunci_isian)) {
                                    $kunciInfo = ['valid' => true, 'text' => 'Kunci isian diisi'];
                                } else {
                                    $kunciInfo = ['valid' => false, 'text' => 'Kunci kosong'];
                                }
                            } elseif ($item->tipe_soal === 'essay') {
                                if (filled($item->rubrik_essay)) {
                                    $kunciInfo = ['valid' => true, 'text' => 'Rubrik tersedia'];
                                } else {
                                    $kunciInfo = ['valid' => false, 'text' => 'Draft rubrik'];
                                }
                            }

                            // Tipe Soal Label
                            $tipeLabel = match($item->tipe_soal) {
                                'pilihan_ganda' => 'Pilihan Ganda',
                                'pg_kompleks' => 'PG Kompleks',
                                'benar_salah' => 'Benar / Salah',
                                'menjodohkan' => 'Menjodohkan',
                                'isian' => 'Isian Singkat',
                                'essay' => 'Essay / Uraian',
                                default => 'Pilihan Ganda',
                            };
                        @endphp

                        <div
                            wire:key="soal-nav-{{ $item->id }}"
                            wire:click="selectSoal({{ $item->id }})"
                            @if($isActive) style="border-color: #465fff; background-color: rgba(70, 95, 255, 0.08);" @endif
                            class="cursor-pointer rounded-lg p-2.5 transition relative text-left {{
                                $isActive
                                    ? 'bg-primary-50/80 dark:bg-primary-950/40 border-2 border-primary-500 shadow-sm'
                                    : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/60'
                            }}"
                        >
                            {{-- Baris 1: Nomor, Tipe, Bobot --}}
                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-extrabold text-sm {{ $isActive ? 'text-primary-700 dark:text-primary-400' : 'text-gray-800 dark:text-gray-200' }}">
                                        {{ sprintf('%02d.', $item->nomor_urut) }}
                                    </span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold {{
                                        $isActive
                                            ? 'bg-primary-600 text-white'
                                            : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'
                                    }}">
                                        {{ $tipeLabel }}
                                    </span>
                                    @php
                                        $ksl = strtoupper($item->tingkat_kesulitan ?? 'MOTS');
                                        $kslBadge = match($ksl) {
                                            'HOTS' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                                            'LOTS' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                            default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider {{ $kslBadge }}">
                                        {{ $ksl }}
                                    </span>

                                    @if($item->ai_warning && ($item->ai_warning['status'] ?? '') === 'warning')
                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-700 animate-pulse" title="Peringatan AI: Kunci {{ $item->ai_warning['kunci_saat_ini'] ?? '' }} diragukan (Saran AI: Opsi {{ $item->ai_warning['saran_kunci'] ?? '?' }})">
                                            ⚠️ Cek Kunci
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">
                                    {{ (float) $item->bobot_nilai }} Poin
                                </span>
                            </div>

                            {{-- Baris 2: Cuplikan Teks Soal --}}
                            <p class="text-xs text-gray-600 dark:text-gray-300 line-clamp-2 leading-relaxed mb-2 font-normal">
                                {{ Str::limit($cleanText, 70) }}
                            </p>

                            {{-- Baris 3: Status Kunci & Media --}}
                            <div class="flex items-center justify-between text-[10px]">
                                @if($kunciInfo)
                                    @if($kunciInfo['valid'])
                                        <span class="inline-flex items-center gap-1 font-medium text-emerald-700 dark:text-emerald-400">
                                            <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                            {{ $kunciInfo['text'] }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 font-medium text-amber-600 dark:text-amber-400">
                                            <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                            {{ $kunciInfo['text'] }}
                                        </span>
                                    @endif
                                @endif

                                @if($item->media_type && $item->media_type !== 'none')
                                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 font-semibold uppercase text-[9px]">
                                        {{ $item->media_type }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-gray-500 dark:text-gray-400">
                            Tidak ada butir soal ditemukan.
                        </div>
                    @endforelse
                </div>

                {{-- Footer Sidebar: Quick Actions & Counter --}}
                <div class="p-3 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/90 flex flex-col gap-2">
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            wire:click="duplikatSoal"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            title="Duplikat butir soal yang sedang aktif"
                        >
                            <svg width="14" height="14" class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>Duplikasi</span>
                        </button>

                        <button
                            type="button"
                            wire:click="hapusSoal"
                            wire:confirm="Yakin ingin menghapus Soal No. {{ $nomor_urut }} ini?"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-xs font-medium text-danger-600 dark:text-danger-400 bg-white dark:bg-gray-800 border border-danger-200 dark:border-danger-900/60 rounded-lg hover:bg-danger-50 dark:hover:bg-danger-950/40 transition"
                            title="Hapus butir soal ini"
                        >
                            <svg width="14" height="14" class="w-3.5 h-3.5 text-danger-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400 px-1 pt-1 border-t border-gray-200/60 dark:border-gray-800">
                        <span>Soal Aktif: No. {{ $nomor_urut }}</span>
                        <span>Total: {{ $this->soals->count() }} Butir</span>
                    </div>
                </div>
            </aside>

            {{-- ------------------------------------------------------------- --}}
            {{-- PANE TENGAH / KANAN: Editor Butir Soal Utama                  --}}
            {{-- ------------------------------------------------------------- --}}
            <main class="flex-1 min-w-0 flex flex-col gap-4 w-full">

                {{-- Header Soal Aktif: Nomor, Tipe Soal, Bobot --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex items-baseline gap-1">
                            <span class="text-xs uppercase tracking-wider text-gray-500 font-semibold">Soal</span>
                            <span class="text-2xl font-black text-gray-900 dark:text-white leading-none">
                                No. {{ $nomor_urut }}
                            </span>
                        </div>

                        {{-- Select Tipe Soal --}}
                        <div class="relative">
                            <select
                                wire:model.live="tipe_soal"
                                class="text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 py-1.5 pl-3 pr-8 shadow-sm focus:outline-none focus:ring-1 focus:ring-primary-500"
                            >
                                <option value="pilihan_ganda">Pilihan Ganda (Single Choice)</option>
                                <option value="pg_kompleks">Pilihan Ganda Kompleks (Multi Choice)</option>
                                <option value="benar_salah">Benar / Salah</option>
                                <option value="menjodohkan">Menjodohkan (Matching)</option>
                                <option value="isian">Isian Singkat</option>
                                <option value="essay">Uraian / Essay</option>
                            </select>
                        </div>
                    </div>

                    {{-- Tingkat Kesulitan, Bloom & Bobot Nilai --}}
                    <div class="flex items-center gap-2 flex-wrap">
                        {{-- Select Taksonomi Bloom & Kesulitan --}}
                        <div class="flex items-center gap-1.5">
                            <select
                                wire:model.live="tingkat_kesulitan"
                                class="text-xs font-extrabold rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-1.5 px-2 focus:ring-1 focus:ring-primary-500 {{ $tingkat_kesulitan === 'HOTS' ? 'text-rose-600' : ($tingkat_kesulitan === 'LOTS' ? 'text-emerald-600' : 'text-amber-600') }}"
                                title="Tingkat Kesulitan Kognitif"
                            >
                                <option value="LOTS">🟢 LOTS (C1-C2)</option>
                                <option value="MOTS">🟡 MOTS (C3)</option>
                                <option value="HOTS">🔴 HOTS (C4-C6)</option>
                            </select>

                            <select
                                wire:model.live="taksonomi_bloom"
                                class="text-xs font-bold rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 py-1.5 px-2 focus:ring-1 focus:ring-primary-500"
                                title="Taksonomi Bloom"
                            >
                                <option value="C1">C1 - Mengingat</option>
                                <option value="C2">C2 - Memahami</option>
                                <option value="C3">C3 - Menerapkan</option>
                                <option value="C4">C4 - Menganalisis</option>
                                <option value="C5">C5 - Mengevaluasi</option>
                                <option value="C6">C6 - Mengkreasi</option>
                            </select>
                        </div>

                        {{-- Bobot Nilai --}}
                        <div class="flex items-center">
                            <input
                                type="number"
                                step="0.5"
                                min="0.5"
                                wire:model.live.debounce.300ms="bobot_nilai"
                                title="Bobot Skor Butir Soal"
                                class="w-16 text-xs font-bold text-center rounded-l-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 py-1.5 focus:outline-none focus:ring-1 focus:ring-primary-500"
                            />
                            <span class="inline-flex items-center px-2 py-1.5 rounded-r-lg border border-l-0 border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-700 text-xs text-gray-600 dark:text-gray-300 font-medium">
                                Poin
                            </span>
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- BANNER PERINGATAN KUNCI JAWABAN KURANG TEPAT (DARI AI)    --}}
                {{-- ========================================================= --}}
                @php
                    $currentSoalObj = $selectedSoalId ? $this->record->soals()->with('opsiJawabans')->find($selectedSoalId) : null;
                    $activeWarning = $currentSoalObj?->ai_warning;
                @endphp

                @if($activeWarning && ($activeWarning['status'] ?? '') === 'warning')
                    <div class="rounded-xl border-2 border-amber-400 bg-amber-50/90 dark:bg-amber-950/40 p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="p-2.5 bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 rounded-xl shrink-0 mt-0.5 border border-amber-300 dark:border-amber-700">
                                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="inline-flex items-center gap-1 text-xs font-black uppercase tracking-wider text-amber-900 dark:text-amber-100 bg-amber-200/80 dark:bg-amber-900/70 px-2.5 py-0.5 rounded-full border border-amber-300 dark:border-amber-700">
                                        Peringatan AI: Kunci Jawaban Kurang Tepat
                                    </span>
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                        Kunci Guru: <span class="px-2 py-0.5 rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-gray-900 dark:text-white font-extrabold">{{ $activeWarning['kunci_saat_ini'] ?? '-' }}</span>
                                    </span>
                                    @if(!empty($activeWarning['saran_kunci']))
                                        <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                            Saran AI: <span class="px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/80 border border-emerald-300 dark:border-emerald-700 font-extrabold text-emerald-900 dark:text-emerald-200">Opsi {{ $activeWarning['saran_kunci'] }}</span>
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-amber-900 dark:text-amber-200/90 leading-relaxed font-medium">
                                    {{ $activeWarning['alasan'] ?? 'Analisis AI menunjukkan kunci jawaban saat ini kurang tepat atau terdapat opsi lain yang lebih akurat.' }}
                                </p>
                                <p class="text-[11px] text-amber-700/80 dark:text-amber-400/80 italic">
                                    Catatan: Kunci asli Anda tidak diganti otomatis. Anda dapat memutuskan untuk menerapkan saran AI atau mengabaikan peringatan ini.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-end md:self-center">
                            @if(!empty($activeWarning['saran_kunci']))
                                <button
                                    type="button"
                                    wire:click="terapkanSaranAi({{ $currentSoalObj->id }})"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition cursor-pointer"
                                    title="Ganti kunci ke saran AI dan hilangkan peringatan"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Terapkan Opsi {{ $activeWarning['saran_kunci'] }}</span>
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="abaikanPeringatanAi({{ $currentSoalObj->id }})"
                                class="inline-flex items-center gap-1 px-3 py-2 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-700 rounded-lg shadow-xs transition cursor-pointer"
                                title="Abaikan saran AI dan hilangkan peringatan (pertahankan kunci jawaban saat ini)"
                            >
                                <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Abaikan</span>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- ========================================================= --}}
                {{-- CARD 1: TEKS STIMULUS & POKOK SOAL (STEM)                 --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gray-50/60 dark:bg-gray-800/40">
                        <div class="flex items-center gap-2">
                            <svg width="16" height="16" class="w-4 h-4 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                Teks Stimulus & Pokok Soal (Stem) <span class="text-danger-500">*</span>
                            </span>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            Ketik <code class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 font-mono text-[11px]">$rumus$</code> untuk rumus matematika langsung
                        </span>
                    </div>

                    {{-- WYSIWYG Editor dengan Render Rumus KaTeX Langsung & Teks Arab --}}
                    <div
                        x-data="soalWysiwygEditor({
                            initialContent: @js($pertanyaan),
                            onUpdate: (html) => { $wire.set('pertanyaan', html, false); }
                        })"
                        class="p-4 space-y-3"
                    >
                        {{-- Toolbar --}}
                        <div class="flex flex-wrap items-center gap-1 p-2 rounded-lg bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700/80">
                            {{-- Basic Text Formatting --}}
                            <div class="flex items-center gap-0.5 pr-2 border-r border-gray-300 dark:border-gray-700">
                                <button type="button" @click="format('bold')" class="editor-btn" title="Bold (Ctrl+B)">
                                    <span class="font-extrabold text-xs">B</span>
                                </button>
                                <button type="button" @click="format('italic')" class="editor-btn" title="Italic (Ctrl+I)">
                                    <span class="italic text-xs font-serif">I</span>
                                </button>
                                <button type="button" @click="format('underline')" class="editor-btn" title="Underline (Ctrl+U)">
                                    <span class="underline text-xs">U</span>
                                </button>
                                <button type="button" @click="format('strikeThrough')" class="editor-btn" title="Strikethrough">
                                    <span class="line-through text-xs">S</span>
                                </button>
                                <button type="button" @click="format('subscript')" class="editor-btn" title="Subscript (x₂)">
                                    <span class="text-xs">x₂</span>
                                </button>
                                <button type="button" @click="format('superscript')" class="editor-btn" title="Superscript (x²)">
                                    <span class="text-xs">x²</span>
                                </button>
                            </div>

                            {{-- Text Alignment & Arab RTL --}}
                            <div class="flex items-center gap-0.5 px-2 border-r border-gray-300 dark:border-gray-700">
                                <button type="button" @click="format('justifyLeft')" class="editor-btn" title="Rata Kiri">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16" />
                                    </svg>
                                </button>
                                <button type="button" @click="format('justifyCenter')" class="editor-btn" title="Rata Tengah">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M4 18h16" />
                                    </svg>
                                </button>
                                <button type="button" @click="format('justifyRight')" class="editor-btn" title="Rata Kanan (Cocok untuk Teks Arab)">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M10 12h10M4 18h16" />
                                    </svg>
                                </button>
                                <button type="button" @click="format('justifyFull')" class="editor-btn" title="Rata Kiri-Kanan (Justify)">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                    </svg>
                                </button>
                            </div>

                            {{-- Headings & Lists --}}
                            <div class="flex items-center gap-0.5 px-2 border-r border-gray-300 dark:border-gray-700">
                                <button type="button" @click="formatBlock('h2')" class="editor-btn" title="Heading 2">
                                    <span class="text-xs font-bold">H2</span>
                                </button>
                                <button type="button" @click="formatBlock('h3')" class="editor-btn" title="Heading 3">
                                    <span class="text-xs font-bold">H3</span>
                                </button>
                                <button type="button" @click="format('insertUnorderedList')" class="editor-btn" title="Bullet List">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16M2 6h.01M2 12h.01M2 18h.01" />
                                    </svg>
                                </button>
                                <button type="button" @click="format('insertOrderedList')" class="editor-btn" title="Numbered List">
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 6h13M7 12h13M7 18h13M3 6h.01M3 12h.01M3 18h.01" />
                                    </svg>
                                </button>
                            </div>

                            {{-- Formula Helper Button --}}
                            <div class="flex items-center gap-1 pl-2">
                                <button
                                    type="button"
                                    @click="toggleMathModal()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-primary-100 hover:bg-primary-200 text-primary-800 dark:bg-primary-950/60 dark:text-primary-300 transition"
                                    title="Sisipkan Rumus Matematika (KaTeX/LaTeX)"
                                >
                                    <span class="text-sm font-serif">∑</span>
                                    <span>Rumus LaTeX</span>
                                </button>

                                <button
                                    type="button"
                                    @click="format('removeFormat')"
                                    class="editor-btn text-gray-500"
                                    title="Hapus Format Teks"
                                >
                                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Editable Content Area --}}
                        <div
                            wire:ignore
                            x-ref="editor"
                            contenteditable="true"
                            @input="handleInput()"
                            @blur="syncContent()"
                            class="min-h-[180px] max-h-[500px] overflow-y-auto p-4 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500/50 leading-relaxed font-sans text-sm"
                            placeholder="Tuliskan butir soal di sini..."
                        >{!! $pertanyaan !!}</div>

                        {{-- Modal Dialog Sisipkan Rumus --}}
                        <div
                            x-show="showMathModal"
                            x-cloak
                            @click.away="showMathModal = false"
                            class="p-4 rounded-xl border border-primary-200 dark:border-primary-800 bg-primary-50/50 dark:bg-primary-950/30 space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                    Sisipkan Rumus Matematika (LaTeX)
                                </h4>
                                <button type="button" @click="showMathModal = false" class="text-gray-400 hover:text-gray-600">
                                    &times;
                                </button>
                            </div>

                            {{-- Tombol Preset Cepat --}}
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="insertPreset('x = \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a}')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100">
                                    Rumus ABC
                                </button>
                                <button type="button" @click="insertPreset('\\frac{a}{b}')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">
                                    Pecahan (a/b)
                                </button>
                                <button type="button" @click="insertPreset('\\sqrt{x}')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">
                                    Akar (√x)
                                </button>
                                <button type="button" @click="insertPreset('x^{2}')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">
                                    Pangkat (x²)
                                </button>
                                <button type="button" @click="insertPreset('x_{1}')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">
                                    Indeks (x₁)
                                </button>
                                <button type="button" @click="appendSymbol('\\pm')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">±</button>
                                <button type="button" @click="appendSymbol('\\times')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">×</button>
                                <button type="button" @click="appendSymbol('\\div')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">÷</button>
                                <button type="button" @click="appendSymbol('\\pi')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">π</button>
                                <button type="button" @click="appendSymbol('\\le')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">≤</button>
                                <button type="button" @click="appendSymbol('\\ge')" class="px-2 py-0.5 text-xs rounded bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 font-mono">≥</button>
                            </div>

                            <div class="space-y-1">
                                <label class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">Kode LaTeX:</label>
                                <input
                                    type="text"
                                    x-model="latexInput"
                                    @input="updateMathPreview()"
                                    placeholder="Contoh: \frac{1}{2} atau x^2 + 4 = 0"
                                    class="w-full text-xs font-mono px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-1 focus:ring-primary-500"
                                />
                            </div>

                            {{-- Preview Rumus --}}
                            <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-center min-h-[45px] flex items-center justify-center">
                                <div x-ref="mathPreview" class="text-sm"></div>
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showMathModal = false" class="px-3 py-1 text-xs rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800">
                                    Batal
                                </button>
                                <button type="button" @click="insertFormulaToEditor()" class="px-3 py-1 text-xs font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-700 shadow-sm">
                                    Sisipkan Rumus ke Teks
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Lampiran Media (Gambar / Audio) --}}
                    <div class="p-4 border-t border-gray-200 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/20 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                                <svg width="16" height="16" class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                Lampiran Media Stimulus Soal
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-start">
                            <div>
                                <label class="text-[11px] font-medium text-gray-600 dark:text-gray-400 block mb-1">Jenis Media</label>
                                <select
                                    wire:model.live="media_type"
                                    class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-1.5 px-2.5"
                                >
                                    <option value="none">Tidak Ada</option>
                                    <option value="image">Gambar / Diagram</option>
                                    <option value="audio">Audio (Listening)</option>
                                    <option value="video">Video</option>
                                </select>
                            </div>

                            @if($media_type !== 'none')
                                <div class="sm:col-span-2 space-y-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-medium text-gray-600 dark:text-gray-400 block">
                                            Upload File Media ({{ ucfirst($media_type) }})
                                        </label>
                                        <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium inline-flex items-center gap-1">
                                            <svg width="12" height="12" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                            Kompresi Otomatis Aktif
                                        </span>
                                    </div>

                                    <div x-data="{
                                        isUploading: false,
                                        isCompressingClient: false,
                                        isProcessingServer: false,
                                        uploadSuccess: false,
                                        progress: 0,
                                        fileName: '',
                                        fileSizeStr: '',
                                        uploadError: null,

                                        handleFileSelect(e) {
                                            const file = e.target.files[0];
                                            if (!file) return;

                                            this.uploadError = null;
                                            this.uploadSuccess = false;
                                            this.fileName = file.name;
                                            const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
                                            this.fileSizeStr = sizeMB + ' MB';

                                            if (file.type.startsWith('image/')) {
                                                this.isCompressingClient = true;
                                                const reader = new FileReader();
                                                reader.onload = (loadEvt) => {
                                                    const img = new Image();
                                                    img.onload = () => {
                                                        const maxDim = 1280;
                                                        let w = img.width;
                                                        let h = img.height;
                                                        if (w > maxDim || h > maxDim) {
                                                            const r = Math.min(maxDim / w, maxDim / h);
                                                            w = Math.round(w * r);
                                                            h = Math.round(h * r);
                                                        }
                                                        const canvas = document.createElement('canvas');
                                                        canvas.width = w;
                                                        canvas.height = h;
                                                        const ctx = canvas.getContext('2d');
                                                        ctx.drawImage(img, 0, 0, w, h);
                                                        canvas.toBlob((blob) => {
                                                            this.isCompressingClient = false;
                                                            const compressedFile = new File([blob], file.name.replace(/\.[^.]+$/, '.webp'), {
                                                                type: 'image/webp',
                                                                lastModified: Date.now()
                                                            });
                                                            this.startUpload(compressedFile);
                                                        }, 'image/webp', 0.82);
                                                    };
                                                    img.src = loadEvt.target.result;
                                                };
                                                reader.readAsDataURL(file);
                                            } else {
                                                this.startUpload(file);
                                            }
                                        },

                                        startUpload(file) {
                                            this.isUploading = true;
                                            this.progress = 0;
                                            this.isProcessingServer = false;
                                            this.uploadError = null;

                                            @this.upload(
                                                'media_file_upload',
                                                file,
                                                () => {
                                                    this.isUploading = false;
                                                    this.isProcessingServer = true;
                                                    this.progress = 100;
                                                },
                                                (err) => {
                                                    this.isUploading = false;
                                                    this.isProcessingServer = false;
                                                    this.uploadError = err || 'Gagal mengunggah file. Pastikan ukuran file di bawah 60MB.';
                                                },
                                                (event) => {
                                                    this.progress = event.detail.progress;
                                                }
                                            );
                                        }
                                    }">
                                        {{-- Tombol Unggah File Custom Berwarna & Rapi --}}
                                        <div class="flex items-center gap-3 flex-wrap">
                                            <button
                                                type="button"
                                                @click="$refs.fileInput.click()"
                                                style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #ffffff;"
                                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold shadow-sm hover:opacity-95 active:scale-95 transition cursor-pointer select-none"
                                            >
                                                @if($media_type === 'video')
                                                    <svg width="15" height="15" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                    <span>Pilih File Video</span>
                                                @elseif($media_type === 'audio')
                                                    <svg width="15" height="15" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
                                                    </svg>
                                                    <span>Pilih File Audio</span>
                                                @else
                                                    <svg width="15" height="15" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    <span>Pilih File Gambar</span>
                                                @endif
                                            </button>

                                            <span
                                                x-text="fileName ? (fileName + ' (' + fileSizeStr + ')') : 'Belum ada file baru dipilih'"
                                                class="text-xs font-medium truncate max-w-xs"
                                                :class="fileName ? 'text-indigo-600 dark:text-indigo-400 font-semibold' : 'text-gray-500 dark:text-gray-400'"
                                            ></span>

                                            {{-- Input file asli disembunyikan --}}
                                            <input
                                                type="file"
                                                x-ref="fileInput"
                                                @change="handleFileSelect($event)"
                                                accept="{{ $media_type === 'image' ? 'image/*' : ($media_type === 'audio' ? 'audio/*' : ($media_type === 'video' ? 'video/*' : '*')) }}"
                                                class="hidden"
                                            />
                                        </div>

                                        {{-- 1. Status Kompresi Resolusi Gambar di Peramban --}}
                                        <div x-show="isCompressingClient" x-cloak class="p-2.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 flex items-center gap-2 text-xs text-indigo-700 dark:text-indigo-300 font-medium mt-2">
                                            <svg class="animate-spin w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                            <span>Mengompresi resolusi gambar sebelum diunggah...</span>
                                        </div>

                                        {{-- 2. PROGRESS BAR AKTIF SAAT UPLOAD SEDANG BERJALAN --}}
                                        <div x-show="isUploading" x-cloak class="p-3 rounded-xl bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-800 shadow-sm space-y-2 mt-2">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                                    <svg class="animate-spin w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                                    Mengunggah: <span class="text-indigo-600 font-semibold truncate max-w-[200px]" x-text="fileName"></span> (<span x-text="fileSizeStr"></span>)
                                                </span>
                                                <span class="font-extrabold text-indigo-600 text-xs" x-text="progress + '%'"></span>
                                            </div>
                                            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden">
                                                <div
                                                    class="h-2.5 rounded-full transition-all duration-150"
                                                    style="background: linear-gradient(90deg, #4f46e5 0%, #06b6d4 100%);"
                                                    :style="'width: ' + progress + '%'"
                                                ></div>
                                            </div>
                                            <p class="text-[11px] text-gray-500">Mohon tunggu, proses transfer data sedang berlangsung...</p>
                                        </div>

                                        {{-- 3. Status Pemrosesan & Kompresi di Server --}}
                                        <div
                                            wire:loading
                                            wire:target="media_file_upload"
                                            class="p-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 flex items-center gap-3 text-xs text-indigo-800 dark:text-indigo-200 mt-2"
                                        >
                                            <div class="shrink-0 relative flex items-center justify-center">
                                                <svg class="animate-spin w-5 h-5 text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                            </div>
                                            <div>
                                                <span class="font-bold block">Sedang Mengompresi & Memproses di Server...</span>
                                                <span class="text-[11px] opacity-80 block">Media dioptimalkan (FastStart / WebP) agar siswa dapat memuat soal secara instan.</span>
                                            </div>
                                        </div>

                                        {{-- 4. Status Error jika Gagal --}}
                                        <div x-show="uploadError" x-cloak class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs text-rose-700 dark:text-rose-300 flex items-center gap-2 mt-2">
                                            <svg width="16" height="16" class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            <span x-text="uploadError"></span>
                                        </div>
                                    </div>

                                    @if($existing_media_file)
                                        <div class="flex items-center gap-3 p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                            @if($media_type === 'image')
                                                <img src="{{ Storage::url($existing_media_file) }}" alt="Media Soal" class="max-h-24 max-w-xs rounded object-contain border border-gray-200 dark:border-gray-700" />
                                            @elseif($media_type === 'audio')
                                                <audio controls src="{{ Storage::url($existing_media_file) }}" class="h-8 max-w-xs"></audio>
                                            @elseif($media_type === 'video')
                                                <video controls preload="metadata" src="{{ Storage::url($existing_media_file) }}" class="max-h-24 max-w-xs rounded border border-gray-200 dark:border-gray-700"></video>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="hapusMediaFile"
                                                class="text-xs text-danger-600 hover:text-danger-700 font-medium inline-flex items-center gap-1"
                                            >
                                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                Hapus Media
                                            </button>
                                        </div>
                                    @endif

                                    @if($media_type === 'audio')
                                        <div class="flex items-center gap-2 pt-1">
                                            <label class="text-[11px] text-gray-500">Maks. Diputar Siswa (0 = tanpa batas):</label>
                                            <input
                                                type="number"
                                                min="0"
                                                max="10"
                                                wire:model.live="audio_max_play"
                                                class="w-16 text-xs text-center rounded border border-gray-300 dark:border-gray-700 py-1"
                                            />
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- CARD 2: PILIHAN JAWABAN & KUNCI JAWABAN (DYNAMIC)         --}}
                {{-- ========================================================= --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gray-50/60 dark:bg-gray-800/40">
                        <div class="flex items-center gap-2">
                            <svg width="16" height="16" class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                @if(in_array($tipe_soal, ['pilihan_ganda', 'benar_salah']))
                                    Pilihan Jawaban (Kunci Tunggal / Single Choice)
                                @elseif($tipe_soal === 'pg_kompleks')
                                    Pilihan Jawaban (Kunci Jamak / Multi Choice)
                                @elseif($tipe_soal === 'menjodohkan')
                                    Pasangan Menjodohkan
                                @elseif($tipe_soal === 'isian')
                                    Kunci Jawaban Isian Singkat
                                @elseif($tipe_soal === 'essay')
                                    Rubrik Penilaian & Pedoman Skor Essay
                                @endif
                            </span>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            @if(in_array($tipe_soal, ['pilihan_ganda', 'benar_salah']))
                                Centang checkbox untuk memilih 1 jawaban benar
                            @elseif($tipe_soal === 'pg_kompleks')
                                Centang semua opsi yang merupakan jawaban benar
                            @endif
                        </span>
                    </div>

                    <div class="p-4 space-y-3">
                        {{-- KASUS 1: PILIHAN GANDA & BENAR SALAH & PG KOMPLEKS --}}
                        @if(in_array($tipe_soal, ['pilihan_ganda', 'pg_kompleks', 'benar_salah']))
                            @php
                                $isSingleChoice = in_array($tipe_soal, ['pilihan_ganda', 'benar_salah']);
                                $initialActiveIndex = null;
                                $initialMultiIndices = [];
                                foreach ($opsi_jawabans as $idx => $opt) {
                                    if (!empty($opt['is_jawaban_benar'])) {
                                        if ($initialActiveIndex === null) {
                                            $initialActiveIndex = $idx;
                                        }
                                        $initialMultiIndices[] = $idx;
                                    }
                                }
                            @endphp

                            <div
                                wire:key="options-container-{{ $selectedSoalId }}"
                                x-data="{
                                    isSingle: {{ $isSingleChoice ? 'true' : 'false' }},
                                    activeKey: {{ json_encode($initialActiveIndex) }},
                                    multiKeys: {{ json_encode($initialMultiIndices) }},
                                    pilih(idx) {
                                        if (this.isSingle) {
                                            this.activeKey = idx;
                                        } else {
                                            if (this.multiKeys.includes(idx)) {
                                                this.multiKeys = this.multiKeys.filter(i => i !== idx);
                                            } else {
                                                this.multiKeys.push(idx);
                                            }
                                        }
                                        $wire.pilihKunciJawaban(idx);
                                    },
                                    isKey(idx) {
                                        return this.isSingle ? (this.activeKey === idx) : this.multiKeys.includes(idx);
                                    }
                                }"
                                x-init="
                                    window.addEventListener('soal-loaded', () => {
                                        $nextTick(() => {
                                            if ($wire) {
                                                const ops = $wire.get('opsi_jawabans') || [];
                                                if (isSingle) {
                                                    const foundIdx = ops.findIndex(o => o.is_jawaban_benar);
                                                    activeKey = (foundIdx !== -1) ? foundIdx : null;
                                                } else {
                                                    multiKeys = ops.map((o, i) => o.is_jawaban_benar ? i : null).filter(i => i !== null);
                                                }
                                            }
                                        });
                                    });
                                "
                                class="space-y-2.5"
                            >
                                @foreach($opsi_jawabans as $index => $opsi)
                                    @php
                                        $isBenar = !empty($opsi['is_jawaban_benar']);
                                        $isSaranAi = false;
                                        if ($activeWarning && !empty($activeWarning['saran_kunci'])) {
                                            $saranClean = strtoupper(trim($activeWarning['saran_kunci']));
                                            $labelClean = strtoupper(trim($opsi['label']));
                                            $isSaranAi = ($labelClean === $saranClean || in_array($labelClean, array_map('trim', explode(',', $saranClean))));
                                        }
                                    @endphp
                                    <div
                                        wire:key="opt-row-{{ $selectedSoalId }}-{{ $index }}"
                                        :class="isKey({{ $index }})
                                            ? 'border-2 border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/25 shadow-sm'
                                            : ({{ $isSaranAi ? 'true' : 'false' }}
                                                ? 'border-2 border-amber-400 bg-amber-50/50 dark:bg-amber-950/20 shadow-xs'
                                                : 'border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-gray-300 dark:hover:border-gray-700')"
                                        class="p-3 rounded-xl border transition-all duration-150 flex flex-col gap-2"
                                    >
                                        <div class="flex items-center gap-3">
                                            {{-- Tombol Pemilih Kunci Jawaban (Icon Radio/Checkbox + Label Opsi) --}}
                                            <div class="shrink-0 flex items-center gap-2">
                                                {{-- Indicator Checkbox/Radio --}}
                                                <button
                                                    type="button"
                                                    @click="pilih({{ $index }})"
                                                    class="p-1 rounded-md hover:bg-emerald-100/60 dark:hover:bg-emerald-950/40 transition cursor-pointer flex items-center justify-center"
                                                    title="{{ $isSingleChoice ? 'Klik untuk memilih kunci jawaban' : 'Centang / hilangkan centang sebagai jawaban benar' }}"
                                                >
                                                    <template x-if="isKey({{ $index }})">
                                                        <div class="w-5 h-5 {{ $isSingleChoice ? 'rounded-full' : 'rounded' }} bg-emerald-600 flex items-center justify-center text-white shadow-xs">
                                                            <svg class="w-3.5 h-3.5 stroke-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                        </div>
                                                    </template>
                                                    <template x-if="!isKey({{ $index }})">
                                                        <div class="w-5 h-5 {{ $isSingleChoice ? 'rounded-full' : 'rounded' }} border-2 border-gray-300 dark:border-gray-600 hover:border-emerald-500 bg-white dark:bg-gray-800 transition"></div>
                                                    </template>
                                                </button>

                                                {{-- Badge Label (A, B, C...) --}}
                                                <button
                                                    type="button"
                                                    @click="pilih({{ $index }})"
                                                    :class="isKey({{ $index }})
                                                        ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-500/50'
                                                        : ({{ $isSaranAi ? 'true' : 'false' }}
                                                            ? 'bg-amber-500 text-white hover:bg-amber-600 ring-2 ring-amber-400/50'
                                                            : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-emerald-100 hover:text-emerald-800 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-300 border border-gray-200 dark:border-gray-700')"
                                                    class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm shrink-0 cursor-pointer transition-all active:scale-95"
                                                    title="Klik Opsi {{ $opsi['label'] }} untuk jadikan kunci jawaban"
                                                >
                                                    {{ $opsi['label'] }}
                                                </button>
                                            </div>

                                            @if($isSaranAi)
                                                <span
                                                    x-show="!isKey({{ $index }})"
                                                    @click="pilih({{ $index }})"
                                                    class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-400 animate-pulse shrink-0 cursor-pointer hover:bg-amber-200"
                                                    title="AI menyarankan opsi ini sebagai kunci. Klik untuk menerapkan."
                                                >
                                                    Saran AI ⚠️
                                                </span>
                                            @endif

                                            {{-- Input Teks Opsi & Render Rumus KaTeX Otomatis --}}
                                            <div
                                                x-data="opsiMathField(@js($opsi['teks_opsi'] ?? ''), {{ $index }})"
                                                class="flex-1 min-w-0"
                                            >
                                                {{-- 1. Mode Render KaTeX: Tampil otomatis jika teks memuat rumus LaTeX ($ atau \) --}}
                                                <div
                                                    x-show="!editing && hasMath()"
                                                    @click="editing = true; $nextTick(() => { $refs.inputEl.focus(); })"
                                                    class="w-full min-h-[38px] rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 py-1.5 px-3 cursor-text hover:border-primary-500 dark:hover:border-primary-400 transition flex items-center justify-between group shadow-2xs"
                                                    title="Rumus ter-render. Klik untuk mengedit kode LaTeX / teks opsi."
                                                >
                                                    <div x-ref="mathDisplay" class="text-sm font-medium text-gray-900 dark:text-gray-100 overflow-x-auto py-0.5"></div>
                                                    <span class="text-[10px] font-semibold text-primary-600 dark:text-primary-400 opacity-60 group-hover:opacity-100 transition flex items-center gap-1 shrink-0 ml-2 bg-primary-50 dark:bg-primary-950/60 px-1.5 py-0.5 rounded border border-primary-200 dark:border-primary-800">
                                                        <svg width="11" height="11" class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                        </svg>
                                                        Edit
                                                    </span>
                                                </div>

                                                {{-- 2. Mode Input Teks: Tampil saat sedang mengedit atau jika opsi berupa teks biasa --}}
                                                <div x-show="editing || !hasMath()">
                                                    <div class="relative flex items-center">
                                                        <input
                                                            x-ref="inputEl"
                                                            type="text"
                                                            x-model="text"
                                                            wire:model.blur="opsi_jawabans.{{ $index }}.teks_opsi"
                                                            @input="if ($wire) { $wire.set('opsi_jawabans.{{ $index }}.teks_opsi', text, false); }"
                                                            @blur="editing = false; $nextTick(() => renderMath($refs.mathDisplay))"
                                                            @keydown.enter.prevent="editing = false; $nextTick(() => renderMath($refs.mathDisplay))"
                                                            placeholder="Tuliskan teks opsi jawaban (ketik $rumus$ untuk matematika)..."
                                                            class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 py-2 px-3 pr-8 focus:outline-none focus:ring-1 focus:ring-primary-500 font-sans"
                                                        />
                                                        <template x-if="hasMath()">
                                                            <button
                                                                type="button"
                                                                @click="editing = false; $nextTick(() => renderMath($refs.mathDisplay))"
                                                                class="absolute right-2 text-gray-400 hover:text-primary-600 p-1"
                                                                title="Tampilkan Hasil Render Rumus"
                                                            >
                                                                <span class="text-xs font-serif font-bold text-primary-600">∑</span>
                                                            </button>
                                                        </template>
                                                    </div>

                                                    {{-- Live Preview saat sedang mengetik / mengedit rumus --}}
                                                    <div
                                                        x-show="hasMath()"
                                                        class="mt-1.5 px-2.5 py-1 rounded bg-primary-50/70 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800/60 flex items-center gap-2"
                                                    >
                                                        <span class="text-[10px] font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider shrink-0 flex items-center gap-1">
                                                            <span class="font-serif font-black text-xs">∑</span> Pratinjau Rumus:
                                                        </span>
                                                        <div x-ref="livePreview" class="text-sm font-medium text-gray-900 dark:text-white" x-html="formatMath(text)"></div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Tombol Hapus Opsi (hanya jika opsi > 2 dan bukan Benar/Salah) --}}
                                            @if($tipe_soal !== 'benar_salah' && count($opsi_jawabans) > 2)
                                                <button
                                                    type="button"
                                                    wire:click="hapusOpsi({{ $index }})"
                                                    class="text-gray-400 hover:text-danger-600 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition shrink-0 cursor-pointer"
                                                    title="Hapus opsi ini"
                                                >
                                                    <svg width="16" height="16" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>

                                        {{-- Badge Kunci Jawaban Benar --}}
                                        <div
                                            x-show="isKey({{ $index }})"
                                            x-cloak
                                            class="flex items-center justify-between pl-11 pt-1 text-xs text-emerald-700 dark:text-emerald-400 font-semibold border-t border-emerald-200/60 dark:border-emerald-900/40"
                                        >
                                            <span class="inline-flex items-center gap-1 font-bold">
                                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                                </svg>
                                                KUNCI JAWABAN BENAR
                                            </span>
                                            <span class="text-[11px] font-normal text-emerald-800 dark:text-emerald-300">
                                                Poin Penuh: {{ (float) $bobot_nilai }} Poin
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if($tipe_soal !== 'benar_salah')
                                <div class="pt-2">
                                    <button
                                        type="button"
                                        wire:click="tambahOpsi"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-primary-700 dark:text-primary-300 bg-primary-50 dark:bg-primary-950/60 border border-primary-200 dark:border-primary-800 hover:bg-primary-100 transition"
                                    >
                                        <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>+ Tambah Opsi Jawaban ({{ chr(65 + count($opsi_jawabans)) }})</span>
                                    </button>
                                </div>
                            @endif

                        {{-- KASUS 2: MENJODOHKAN --}}
                        @elseif($tipe_soal === 'menjodohkan')
                            <div class="space-y-2">
                                <p class="text-xs text-gray-500 mb-2">Tuliskan premis di kolom kiri dan pasangan jawaban benarnya di kolom kanan:</p>
                                @foreach($opsi_jawabans as $index => $opsi)
                                    <div wire:key="match-{{ $index }}" class="flex items-center gap-2 p-2 rounded-lg border border-gray-200 dark:border-gray-800">
                                        <span class="w-6 text-center font-bold text-xs text-gray-500">{{ $index + 1 }}.</span>
                                        <input
                                            type="text"
                                            wire:model.blur="opsi_jawabans.{{ $index }}.teks_opsi"
                                            placeholder="Premis / Pernyataan Kiri..."
                                            class="flex-1 text-xs rounded-lg border border-gray-300 dark:border-gray-700 py-1.5 px-2.5"
                                        />
                                        <span class="text-gray-400 font-bold">&harr;</span>
                                        <input
                                            type="text"
                                            wire:model.blur="opsi_jawabans.{{ $index }}.pasangan_matching"
                                            placeholder="Pasangan Jawaban Kanan..."
                                            class="flex-1 text-xs rounded-lg border border-gray-300 dark:border-gray-700 py-1.5 px-2.5"
                                        />
                                        <button type="button" wire:click="hapusOpsi({{ $index }})" class="text-gray-400 hover:text-danger-600 p-1">
                                            &times;
                                        </button>
                                    </div>
                                @endforeach
                                <button type="button" wire:click="tambahOpsi" class="text-xs font-semibold text-primary-600 hover:underline pt-1">
                                    + Tambah Pasangan Menjodohkan
                                </button>
                            </div>

                        {{-- KASUS 3: ISIAN SINGKAT --}}
                        @elseif($tipe_soal === 'isian')
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Kunci Jawaban Teks / Angka (Case-Insensitive):
                                </label>
                                <input
                                    type="text"
                                    wire:model.blur="kunci_isian"
                                    placeholder="Contoh: Fotosintesis atau 25 atau H2O"
                                    class="w-full text-xs font-bold rounded-lg border border-gray-300 dark:border-gray-700 py-2 px-3 focus:ring-1 focus:ring-primary-500"
                                />
                                <p class="text-[11px] text-gray-500">
                                    Sistem akan mencocokkan jawaban siswa secara otomatis mengabaikan huruf besar/kecil.
                                </p>
                            </div>

                        {{-- KASUS 4: ESSAY / URAIAN --}}
                        @elseif($tipe_soal === 'essay')
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Rubrik Penilaian & Pedoman Penskoran Guru:
                                </label>
                                <textarea
                                    wire:model.blur="rubrik_essay"
                                    rows="4"
                                    placeholder="Tuliskan kata kunci wajib, kriteria penilaian, atau batas toleransi jawaban untuk mempermudah guru saat koreksi manual..."
                                    class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 py-2 px-3 focus:ring-1 focus:ring-primary-500"
                                ></textarea>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- CARD 3: PEMBAHASAN SOAL & KUNCI JAWABAN (COLLAPSIBLE)     --}}
                {{-- ========================================================= --}}
                <div
                    x-data="{ open: false }"
                    class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="w-full p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gray-50/60 dark:bg-gray-800/40 text-left"
                    >
                        <div class="flex items-center gap-2">
                            <svg width="16" height="16" class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <span class="text-sm font-bold text-gray-900 dark:text-white block">
                                    Pembahasan Soal & Kunci Jawaban
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    Ditampilkan kepada siswa pada sesi pembahasan pasca-ujian dan untuk arsip kurikulum
                                </span>
                            </div>
                        </div>
                        <svg width="16" height="16" class="w-4 h-4 text-gray-400 transition transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-cloak class="p-4 space-y-3">
                        <div class="flex items-center justify-between pb-1 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                Tuliskan manual atau generate langkah penyelesaian otomatis:
                            </span>
                            <button
                                type="button"
                                wire:click="generatePembahasanWithAi"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-md text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/60 border border-purple-200 dark:border-purple-800 hover:bg-purple-100 dark:hover:bg-purple-900/40 transition"
                                title="Buatkan teks pembahasan otomatis berdasarkan pokok soal & opsi jawaban saat ini"
                            >
                                <svg width="14" height="14" class="w-3.5 h-3.5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span wire:loading.remove wire:target="generatePembahasanWithAi">🤖 Buat Pembahasan AI</span>
                                <span wire:loading wire:target="generatePembahasanWithAi">Sedang Menghasilkan...</span>
                            </button>
                        </div>

                        <textarea
                            wire:model.live.debounce.300ms="pembahasan"

                            rows="4"
                            placeholder="Tuliskan ulasan materi atau langkah penyelesaian soal ini (ketik $rumus$ jika ada formula matematika)..."
                            class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 py-2 px-3 focus:outline-none focus:ring-1 focus:ring-primary-500"
                        ></textarea>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- STICKY BOTTOM BAR: ACTIONS & SAVE                         --}}
                {{-- ========================================================= --}}
                <div class="sticky bottom-0 z-20 bg-white/95 dark:bg-gray-900/95 backdrop-blur border border-gray-200 dark:border-gray-800 p-3.5 rounded-xl shadow-lg flex flex-wrap items-center justify-between gap-3 mt-2">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="selectSoal({{ $selectedSoalId }}, false)"
                            class="px-3 py-2 text-xs font-medium text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            Reset Form
                        </button>
                        <button
                            type="button"
                            wire:click="duplikatSoal"
                            class="px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition flex items-center gap-1.5"
                        >
                            <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>Duplikat Soal</span>
                        </button>

                        <button
                            type="button"
                            wire:click="auditSingleSoal({{ $selectedSoalId }})"
                            wire:loading.attr="disabled"
                            class="px-3 py-2 text-xs font-semibold text-sky-800 dark:text-sky-200 bg-sky-50 dark:bg-sky-950/60 border border-sky-300 dark:border-sky-800 rounded-lg hover:bg-sky-100 dark:hover:bg-sky-900/40 transition flex items-center gap-1.5 cursor-pointer"
                            title="Audit akurasi kunci jawaban butir soal ini saja menggunakan AI"
                        >
                            <svg wire:loading.remove wire:target="auditSingleSoal" width="14" height="14" class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <svg wire:loading wire:target="auditSingleSoal" class="animate-spin w-3.5 h-3.5 text-sky-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="auditSingleSoal">Cek Kunci Soal Ini (AI)</span>
                            <span wire:loading wire:target="auditSingleSoal">Mengecek Kunci...</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="simpanSoal(false)"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 text-xs font-semibold text-gray-800 dark:text-gray-100 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-700 rounded-lg transition"
                        >
                            <span wire:loading.remove wire:target="simpanSoal(false)">Simpan Perubahan</span>
                            <span wire:loading wire:target="simpanSoal(false)">Menyimpan...</span>
                        </button>

                        <button
                            type="button"
                            wire:click="simpanSemua"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-2 text-xs font-bold text-white shadow-md transition hover:opacity-95 rounded-lg"
                            style="background-color: #465fff; color: #ffffff;"
                            title="Simpan semua perubahan soal (Ctrl + Enter)"
                        >
                            <svg width="16" height="16" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <span wire:loading.remove wire:target="simpanSemua">
                                Simpan Semua
                            </span>
                            <span wire:loading wire:target="simpanSemua">Menyimpan...</span>
                            <kbd class="hidden sm:inline-block ml-1 px-1.5 py-0.5 text-[10px] font-mono bg-primary-700 text-primary-100 rounded border border-primary-500">
                                Ctrl+Enter
                            </kbd>
                        </button>
                    </div>
                </div>

            </main>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- JAVASCRIPT: WYSIWYG EDITOR DENGAN RENDER KATEX LIVE & SINKRONISASI     --}}
    {{-- ===================================================================== --}}
    <script>
        function studioSoalManager() {
            return {
                init() {}
            };
        }

        function opsiMathField(initialText, index) {
            return {
                text: initialText || '',
                editing: false,

                init() {
                    const render = () => {
                        this.renderMath(this.$refs.mathDisplay);
                        if (this.$refs.livePreview) {
                            this.$refs.livePreview.innerHTML = this.formatMath(this.text);
                        }
                    };

                    this.$nextTick(() => {
                        if (window.katex) {
                            render();
                        } else {
                            let count = 0;
                            const timer = setInterval(() => {
                                count++;
                                if (window.katex) {
                                    clearInterval(timer);
                                    render();
                                } else if (count > 30) {
                                    clearInterval(timer);
                                }
                            }, 100);
                        }
                    });

                    this.$watch('text', (val) => {
                        this.renderMath(this.$refs.mathDisplay);
                        if (this.$refs.livePreview) {
                            this.$refs.livePreview.innerHTML = this.formatMath(val);
                        }
                    });

                    // Sync if Livewire updates opsi_jawabans array
                    if (this.$wire) {
                        this.$watch(() => this.$wire.get('opsi_jawabans.' + index + '.teks_opsi'), (val) => {
                            if (val !== undefined && val !== this.text) {
                                this.text = val || '';
                                render();
                            }
                        });
                    }

                    window.addEventListener('soal-loaded', () => {
                        this.$nextTick(() => {
                            if (this.$wire) {
                                const livewireVal = this.$wire.get('opsi_jawabans.' + index + '.teks_opsi');
                                if (livewireVal !== undefined) {
                                    this.text = livewireVal || '';
                                }
                            }
                            render();
                        });
                    });
                },

                hasMath() {
                    if (!this.text) return false;
                    return this.text.includes('$') || this.text.includes('\\');
                },

                renderMath(targetEl) {
                    if (!targetEl) return;
                    const content = this.text ? this.text.trim() : '';
                    if (!content) {
                        targetEl.innerHTML = '<span class="text-gray-400 italic text-xs">Kosong (klik untuk mengisi)...</span>';
                        return;
                    }
                    if (this.hasMath()) {
                        targetEl.innerHTML = this.formatMath(content);
                    } else {
                        targetEl.textContent = content;
                    }
                },

                formatMath(str) {
                    if (!str) return '';
                    if (!window.katex) return str;

                    let textToParse = str;
                    if (textToParse.trim().startsWith('\\') && !textToParse.includes('$')) {
                        textToParse = '$' + textToParse.trim() + '$';
                    }

                    return textToParse.replace(/\$\$([^\$]+?)\$\$/g, (m, latex) => {
                        try {
                            return window.katex.renderToString(latex.trim(), { displayMode: true, throwOnError: false });
                        } catch(e) { return m; }
                    }).replace(/\$([^\$\n]+?)\$/g, (m, latex) => {
                        try {
                            return window.katex.renderToString(latex.trim(), { displayMode: false, throwOnError: false });
                        } catch(e) { return m; }
                    });
                }
            };
        }

        function soalWysiwygEditor(config) {
            return {
                content: config.initialContent || '',
                onUpdate: config.onUpdate,
                showMathModal: false,
                latexInput: '',

                init() {
                    const el = this.$refs.editor;
                    if (!el) return;

                    // Konten awal: utamakan dari config, lalu dari innerHTML yang sudah dirender server
                    const text = this.content || el.innerHTML || '';
                    if (text && text.trim().length > 0) {
                        this.loadContent(text);
                    }

                    // Dengarkan event Livewire saat berganti soal
                    window.addEventListener('soal-loaded', (e) => {
                        let text = null;
                        if (Array.isArray(e.detail) && e.detail.length > 0) {
                            text = e.detail[0]?.pertanyaan ?? (typeof e.detail[0] === 'string' ? e.detail[0] : null);
                        } else if (e.detail && typeof e.detail === 'object') {
                            text = e.detail.pertanyaan ?? null;
                        } else if (typeof e.detail === 'string') {
                            text = e.detail;
                        }

                        if (text !== null && text !== undefined) {
                            this.loadContent(text);
                        }
                    });

                    // Event delegasi klik pada rumus matematika untuk mengedit
                    el.addEventListener('click', (e) => {
                        const mathNode = e.target.closest('.tiptap-inline-math');
                        if (mathNode) {
                            e.preventDefault();
                            e.stopPropagation();
                            const currentLatex = mathNode.getAttribute('data-latex') || '';
                            const newLatex = prompt('Edit Rumus Matematika (LaTeX):', currentLatex);
                            if (newLatex !== null) {
                                mathNode.setAttribute('data-latex', newLatex.trim());
                                if (window.katex) {
                                    try {
                                        window.katex.render(newLatex.trim(), mathNode, { displayMode: false, throwOnError: false });
                                    } catch(err) {
                                        mathNode.textContent = '$' + newLatex + '$';
                                    }
                                }
                                this.syncContent();
                            }
                        }
                    });
                },

                loadContent(text) {
                    const el = this.$refs.editor;
                    if (!el) return;
                    this.content = text || '';
                    el.innerHTML = this.parseFormulasToHtml(this.content);
                    this.renderMathInElement(el);
                },

                handleInput() {
                    const el = this.$refs.editor;
                    if (!el) return;

                    // Deteksi jika user baru saja mengetik tanda $ penutup untuk $rumus$
                    this.autoConvertTypedMath(el);
                    this.syncContent();
                },

                autoConvertTypedMath(el) {
                    const selection = window.getSelection();
                    if (!selection || selection.rangeCount === 0) return;
                    const range = selection.getRangeAt(0);
                    const node = range.startContainer;

                    if (node && node.nodeType === Node.TEXT_NODE) {
                        const text = node.textContent;
                        const match = /\$([^\$\n]+)\$$/.exec(text.substring(0, range.startOffset));
                        if (match) {
                            const latex = match[1].trim();
                            const fullMatch = match[0];
                            const matchStart = range.startOffset - fullMatch.length;

                            // Pecah text node dan gantikan dengan node matematika ter-render
                            const beforeText = text.substring(0, matchStart);
                            const afterText = text.substring(range.startOffset);

                            node.textContent = beforeText;

                            const mathSpan = document.createElement('span');
                            mathSpan.className = 'tiptap-inline-math';
                            mathSpan.setAttribute('contenteditable', 'false');
                            mathSpan.setAttribute('data-latex', latex);
                            mathSpan.title = 'Klik untuk mengedit rumus (LaTeX)';

                            if (window.katex) {
                                try {
                                    window.katex.render(latex, mathSpan, { displayMode: false, throwOnError: false });
                                } catch(e) {
                                    mathSpan.textContent = '$' + latex + '$';
                                }
                            } else {
                                mathSpan.textContent = '$' + latex + '$';
                            }

                            const spaceNode = document.createTextNode('\u00A0' + afterText);

                            const parent = node.parentNode;
                            parent.insertBefore(mathSpan, node.nextSibling);
                            parent.insertBefore(spaceNode, mathSpan.nextSibling);

                            // Pindahkan cursor setelah rumus
                            const newRange = document.createRange();
                            newRange.setStart(spaceNode, 1);
                            newRange.collapse(true);
                            selection.removeAllRanges();
                            selection.addRange(newRange);
                        }
                    }
                },

                parseFormulasToHtml(text) {
                    if (!text) return '<p><br></p>';
                    return text.replace(/\$([^\$\n]+?)\$/g, (match, latex) => {
                        const cleanLatex = latex.trim();
                        let rendered = '$' + cleanLatex + '$';
                        if (window.katex) {
                            try {
                                rendered = window.katex.renderToString(cleanLatex, { displayMode: false, throwOnError: false });
                            } catch (e) {
                                rendered = '$' + cleanLatex + '$';
                            }
                        }
                        return `<span class="tiptap-inline-math" contenteditable="false" data-latex="${cleanLatex}" title="Klik untuk mengedit rumus">${rendered}</span>`;
                    });
                },

                serializeHtmlToFormulas(html) {
                    if (!html) return '';
                    const temp = document.createElement('div');
                    temp.innerHTML = html;

                    // Kembalikan semua span.tiptap-inline-math menjadi $latex$ untuk disimpan ke database
                    temp.querySelectorAll('.tiptap-inline-math').forEach(node => {
                        const latex = node.getAttribute('data-latex') || '';
                        node.replaceWith(document.createTextNode(`$${latex}$`));
                    });

                    return temp.innerHTML;
                },

                renderMathInElement(container) {
                    if (!container) return;
                    const doRender = () => {
                        if (!window.katex) return false;
                        container.querySelectorAll('.tiptap-inline-math').forEach(node => {
                            const latex = node.getAttribute('data-latex');
                            if (latex) {
                                try {
                                    window.katex.render(latex, node, { displayMode: false, throwOnError: false });
                                } catch(e) {}
                            }
                        });
                        return true;
                    };

                    if (!doRender()) {
                        let count = 0;
                        const timer = setInterval(() => {
                            count++;
                            if (doRender() || count > 30) clearInterval(timer);
                        }, 100);
                    }
                },

                syncContent() {
                    const el = this.$refs.editor;
                    if (!el) return;
                    const cleanHtml = this.serializeHtmlToFormulas(el.innerHTML);
                    this.content = cleanHtml;
                    if (typeof this.onUpdate === 'function') {
                        this.onUpdate(cleanHtml);
                    }
                },

                format(cmd, val = null) {
                    document.execCommand(cmd, false, val);
                    this.$refs.editor.focus();
                    this.syncContent();
                },

                formatBlock(tag) {
                    document.execCommand('formatBlock', false, `<${tag}>`);
                    this.$refs.editor.focus();
                    this.syncContent();
                },

                toggleMathModal() {
                    this.showMathModal = !this.showMathModal;
                    this.latexInput = '';
                    if (this.showMathModal) {
                        this.$nextTick(() => {
                            this.updateMathPreview();
                        });
                    }
                },

                insertPreset(latex) {
                    this.latexInput = latex;
                    this.updateMathPreview();
                },

                appendSymbol(sym) {
                    this.latexInput = (this.latexInput + ' ' + sym).trim();
                    this.updateMathPreview();
                },

                updateMathPreview() {
                    const preview = this.$refs.mathPreview;
                    if (!preview) return;
                    const f = (this.latexInput || '').trim();
                    if (!f) {
                        preview.innerHTML = '<span class="text-xs text-gray-400">Pratinjau rumus akan tampil di sini...</span>';
                        return;
                    }
                    if (window.katex) {
                        try {
                            preview.innerHTML = window.katex.renderToString(f, { displayMode: true, throwOnError: false });
                        } catch(e) {
                            preview.textContent = e.message;
                        }
                    } else {
                        preview.textContent = '$' + f + '$';
                    }
                },

                insertFormulaToEditor() {
                    const latex = (this.latexInput || '').trim();
                    if (!latex) return;

                    const el = this.$refs.editor;
                    el.focus();

                    const mathSpan = document.createElement('span');
                    mathSpan.className = 'tiptap-inline-math';
                    mathSpan.setAttribute('contenteditable', 'false');
                    mathSpan.setAttribute('data-latex', latex);
                    mathSpan.title = 'Klik untuk mengedit rumus (LaTeX)';

                    if (window.katex) {
                        try {
                            window.katex.render(latex, mathSpan, { displayMode: false, throwOnError: false });
                        } catch(e) {
                            mathSpan.textContent = '$' + latex + '$';
                        }
                    } else {
                        mathSpan.textContent = '$' + latex + '$';
                    }

                    const spaceNode = document.createTextNode('\u00A0');

                    const selection = window.getSelection();
                    if (selection && selection.rangeCount > 0) {
                        const range = selection.getRangeAt(0);
                        range.deleteContents();
                        range.insertNode(spaceNode);
                        range.insertNode(mathSpan);
                        range.setStartAfter(spaceNode);
                        range.collapse(true);
                        selection.removeAllRanges();
                        selection.addRange(range);
                    } else {
                        el.appendChild(mathSpan);
                        el.appendChild(spaceNode);
                    }

                    this.syncContent();
                    this.showMathModal = false;
                }
            };
        }
    </script>

    <style>
        /* Force SVG dimensions across all browsers */
        svg {
            display: inline-block;
            vertical-align: middle;
            flex-shrink: 0;
            max-width: 100%;
        }
        svg.w-5, svg.h-5, svg[class*="w-5"] {
            width: 20px !important;
            height: 20px !important;
            min-width: 20px !important;
            max-width: 20px !important;
        }
        svg.w-4, svg.h-4, svg[class*="w-4"] {
            width: 16px !important;
            height: 16px !important;
            min-width: 16px !important;
            max-width: 16px !important;
        }
        svg.w-3\.5, svg.h-3\.5, svg[class*="w-3.5"] {
            width: 14px !important;
            height: 14px !important;
            min-width: 14px !important;
            max-width: 14px !important;
        }
        .editor-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            color: #4b5563;
            transition: all 0.15s;
        }
        .editor-btn:hover {
            background-color: #e5e7eb;
            color: #111827;
        }
        .dark .editor-btn {
            color: #9ca3af;
        }
        .dark .editor-btn:hover {
            background-color: #374151;
            color: #f9fafb;
        }
        [contenteditable]:empty:before {
            content: attr(placeholder);
            color: #9ca3af;
            cursor: text;
        }
    </style>
    {{-- ===================================================================== --}}
    {{-- MODAL DIALOG: AI AGENT GENERATOR SOAL OTOMATIS                       --}}
    {{-- ===================================================================== --}}
    @if($showAiModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4"
            x-transition.opacity
            @keydown.escape.window="$wire.closeAiModal()"
        >
            <div
                class="relative w-full max-w-2xl bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden"
            >
                {{-- Modal Header --}}
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between"
                     style="background: linear-gradient(135deg, rgba(79, 70, 229, 0.08) 0%, rgba(147, 51, 234, 0.08) 100%);">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-sm"
                             style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #ffffff;">
                            <svg width="22" height="22" class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                AI Agent Generator Soal
                                <span class="px-2 py-0.5 text-[10px] uppercase font-extrabold tracking-wider rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                                    Google Gemini
                                </span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Buat butir soal ujian berkualitas tinggi, rumus LaTeX & teks Arab secara instan
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closeAiModal"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1 rounded-lg"
                    >
                        <svg width="20" height="20" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 space-y-4 max-h-[calc(85vh-140px)] overflow-y-auto">
                    {{-- 1. Mode Generate Toggle --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 uppercase tracking-wider">
                            Pilih Mode Pembuatan:
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer p-3 rounded-xl border transition flex items-start gap-2.5 {{ $ai_mode === 'current' ? 'border-primary-500 bg-primary-50/60 dark:bg-primary-950/30 ring-1 ring-primary-500' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800/40 hover:bg-gray-50' }}">
                                <input type="radio" wire:model.live="ai_mode" value="current" class="mt-0.5 text-primary-600 focus:ring-primary-500" />
                                <div>
                                    <span class="block text-xs font-bold text-gray-900 dark:text-white">
                                        Isi Soal Ini (No. {{ $nomor_urut }})
                                    </span>
                                    <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        Generate 1 butir soal dan langsung masukkan ke form editor yang sedang terbuka.
                                    </span>
                                </div>
                            </label>

                            <label class="cursor-pointer p-3 rounded-xl border transition flex items-start gap-2.5 {{ $ai_mode === 'batch' ? 'border-indigo-500 bg-indigo-50/60 dark:bg-indigo-950/30 ring-1 ring-indigo-500' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800/40 hover:bg-gray-50' }}">
                                <input type="radio" wire:model.live="ai_mode" value="batch" class="mt-0.5 text-indigo-600 focus:ring-indigo-500" />
                                <div>
                                    <span class="block text-xs font-bold text-gray-900 dark:text-white">
                                        Batch / Sekaligus Banyak Soal
                                    </span>
                                    <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        Generate beberapa soal sekaligus (1 - 50 butir) dan langsung tambahkan ke list bank soal.
                                    </span>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Pilihan Model AI Gemini (Lini Gemini 3.5 & 3.1) --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                Model AI Google Gemini
                            </label>
                            <span class="text-[11px] text-gray-400">
                                Ganti model jika salah satu sedang sibuk
                            </span>
                        </div>
                        <select
                            wire:model="ai_model"
                            class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-2 px-3 font-medium text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        >
                            <option value="gemini-3.1-flash-lite">⚡ Gemini 3.1 Flash-Lite (Tercepat ~1.5 Detik &amp; Bebas Antrean - Rekomendasi Utama)</option>
                            <option value="gemini-3-flash-preview">🚀 Gemini 3.0 Flash (Sangat Cepat ~4 Detik &amp; Akurasi Tinggi)</option>
                            <option value="gemini-3.5-flash-lite">🌱 Gemini 3.5 Flash-Lite (Stabil ~5 Detik &amp; Bebas Antrean)</option>
                            <option value="gemini-flash-lite-latest">🔄 Gemini Flash-Lite Latest (Versi Stabil Otomatis)</option>
                            <option value="gemini-3.8-flash">🔥 Gemini 3.8 Flash (Otomatis Failover jika Sibuk)</option>
                            <option value="gemini-3.7-flash">⚡ Gemini 3.7 Flash (Otomatis Failover jika Sibuk)</option>
                            <option value="gemini-3.6-flash">⚡ Gemini 3.6 Flash (Otomatis Failover jika Sibuk)</option>
                            <option value="gemini-3.5-flash">🚀 Gemini 3.5 Flash</option>
                        </select>
                    </div>

                    {{-- 2. Topik / Materi Soal --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Topik / Materi / Kompetensi Dasar (KD) <span class="text-danger-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="ai_topik"
                            placeholder="Contoh: Persamaan Kuadrat & Rumus ABC, Struktur Sel Membran, Tajwid Nun Mati, Past Tense..."
                            class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-2 px-3 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        />
                        @error('ai_topik')
                            <span class="text-[11px] text-danger-600 dark:text-danger-400 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- 3. Tipe Soal & Tingkat Kesulitan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Tipe Butir Soal
                            </label>
                            <select
                                wire:model="ai_tipe_soal"
                                class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-2 px-3 focus:ring-1 focus:ring-primary-500"
                            >
                                <option value="pilihan_ganda">Pilihan Ganda (Single Choice)</option>
                                <option value="pg_kompleks">Pilihan Ganda Kompleks (Multi Choice)</option>
                                <option value="benar_salah">Benar / Salah</option>
                                <option value="menjodohkan">Menjodohkan (Matching)</option>
                                <option value="isian">Isian Singkat</option>
                                <option value="essay">Essay / Uraian</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Tingkat Kognitif / Kesulitan
                            </label>
                            <div class="grid grid-cols-3 gap-1.5" x-data="{ ksl: @entangle('ai_kesulitan').live }">
                                {{-- LOTS --}}
                                <button
                                    type="button"
                                    @click="ksl = 'LOTS'; $wire.set('ai_kesulitan', 'LOTS')"
                                    style="{{ $ai_kesulitan === 'LOTS' ? 'background-color: #059669; color: #ffffff; border-color: #059669;' : 'background-color: #ffffff; color: #374151; border-color: #e5e7eb;' }}"
                                    :style="ksl === 'LOTS' ? 'background-color: #059669 !important; color: #ffffff !important; border-color: #059669 !important;' : 'background-color: #ffffff !important; color: #374151 !important; border-color: #e5e7eb !important;'"
                                    class="text-center py-2 px-1 rounded-lg border text-xs font-bold transition shadow-xs flex flex-col items-center justify-center cursor-pointer select-none"
                                    :class="ksl === 'LOTS' ? 'ring-2 ring-emerald-400/50 shadow-sm' : 'hover:bg-emerald-50 hover:border-emerald-300'"
                                >
                                    <span class="flex items-center gap-1 font-extrabold text-xs">🟢 LOTS</span>
                                    <span class="block text-[10px] font-normal" :style="ksl === 'LOTS' ? 'color: #d1fae5 !important;' : 'color: #6b7280 !important;'">Mudah (C1-C2)</span>
                                </button>

                                {{-- MOTS --}}
                                <button
                                    type="button"
                                    @click="ksl = 'MOTS'; $wire.set('ai_kesulitan', 'MOTS')"
                                    style="{{ $ai_kesulitan === 'MOTS' ? 'background-color: #d97706; color: #ffffff; border-color: #d97706;' : 'background-color: #ffffff; color: #374151; border-color: #e5e7eb;' }}"
                                    :style="ksl === 'MOTS' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #d97706 !important;' : 'background-color: #ffffff !important; color: #374151 !important; border-color: #e5e7eb !important;'"
                                    class="text-center py-2 px-1 rounded-lg border text-xs font-bold transition shadow-xs flex flex-col items-center justify-center cursor-pointer select-none"
                                    :class="ksl === 'MOTS' ? 'ring-2 ring-amber-400/50 shadow-sm' : 'hover:bg-amber-50 hover:border-amber-300'"
                                >
                                    <span class="flex items-center gap-1 font-extrabold text-xs">🟡 MOTS</span>
                                    <span class="block text-[10px] font-normal" :style="ksl === 'MOTS' ? 'color: #fef3c7 !important;' : 'color: #6b7280 !important;'">Sedang (C3)</span>
                                </button>

                                {{-- HOTS --}}
                                <button
                                    type="button"
                                    @click="ksl = 'HOTS'; $wire.set('ai_kesulitan', 'HOTS')"
                                    style="{{ $ai_kesulitan === 'HOTS' ? 'background-color: #e11d48; color: #ffffff; border-color: #e11d48;' : 'background-color: #ffffff; color: #374151; border-color: #e5e7eb;' }}"
                                    :style="ksl === 'HOTS' ? 'background-color: #e11d48 !important; color: #ffffff !important; border-color: #e11d48 !important;' : 'background-color: #ffffff !important; color: #374151 !important; border-color: #e5e7eb !important;'"
                                    class="text-center py-2 px-1 rounded-lg border text-xs font-bold transition shadow-xs flex flex-col items-center justify-center cursor-pointer select-none"
                                    :class="ksl === 'HOTS' ? 'ring-2 ring-rose-400/50 shadow-sm' : 'hover:bg-rose-50 hover:border-rose-300'"
                                >
                                    <span class="flex items-center gap-1 font-extrabold text-xs">🔴 HOTS</span>
                                    <span class="block text-[10px] font-normal" :style="ksl === 'HOTS' ? 'color: #ffe4e6 !important;' : 'color: #6b7280 !important;'">Sulit (C4-C6)</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Jumlah Soal (Hanya jika mode batch) --}}
                    @if($ai_mode === 'batch')
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                    Jumlah Soal yang Digenerate (Maksimal 50 Butir):
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        min="1"
                                        max="50"
                                        wire:model.live.debounce.300ms="ai_jumlah"
                                        class="w-16 text-center text-xs font-bold text-primary-600 dark:text-primary-400 border border-gray-300 dark:border-gray-700 rounded-lg py-1 px-1 bg-white dark:bg-gray-800 focus:ring-1 focus:ring-primary-500"
                                    />
                                    <span class="text-xs font-medium text-gray-500">Butir</span>
                                </div>
                            </div>
                            <input
                                type="range"
                                min="1"
                                max="50"
                                wire:model.live="ai_jumlah"
                                class="w-full accent-primary-600 cursor-pointer"
                            />
                            {{-- Preset Tombol Cepat --}}
                            <div class="flex items-center flex-wrap gap-1.5 mt-2">
                                <span class="text-[11px] text-gray-400 mr-1">Pilihan cepat:</span>
                                @foreach([5, 10, 15, 20, 30, 40, 50] as $preset)
                                    <button
                                        type="button"
                                        wire:click="$set('ai_jumlah', {{ $preset }})"
                                        style="{{ (int)$ai_jumlah === $preset ? 'background-color: #4f46e5; color: #ffffff; border-color: #4f46e5;' : '' }}"
                                        class="px-2 py-0.5 text-[11px] font-semibold rounded border transition cursor-pointer {{ (int)$ai_jumlah === $preset ? 'shadow-xs' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-50' }}"
                                    >
                                        {{ $preset }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 5. Instruksi Khusus (Opsional) --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Instruksi Tambahan (Opsional)
                        </label>
                        <input
                            type="text"
                            wire:model="ai_instruksi"
                            placeholder="Misal: Sertakan rumus akar & pecahan, gunakan studi kasus kehidupan sehari-hari..."
                            class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-2 px-3 focus:ring-1 focus:ring-primary-500"
                        />
                    </div>

                    {{-- 6. Konfigurasi API Key Google Gemini (Terpusat & Failover Cadangan) --}}
                    @php
                        $geminiKeysCount = count(app(\App\Services\AiQuestionService::class)->getGeminiApiKeys());
                        $isAdminUser = auth()->user()?->isAdmin() ?? false;
                    @endphp
                    <div x-data="{ showKeyConfig: {{ empty(config('ai.gemini.api_key')) && $isAdminUser ? 'true' : 'false' }} }" class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $geminiKeysCount > 0 || filled($ai_api_key) ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse' }}"></span>
                                <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Status API Key AI (Terpusat):
                                    @if($geminiKeysCount > 0 || filled($ai_api_key))
                                        <span class="text-emerald-600 font-bold">Siap Digunakan ({{ max($geminiKeysCount, 1) }} Key Aktif / Cadangan)</span>
                                    @else
                                        <span class="text-amber-600 font-bold">Belum Diatur Admin</span>
                                    @endif
                                </span>
                            </div>
                            @if($isAdminUser)
                                <button type="button" @click="showKeyConfig = !showKeyConfig" class="text-[11px] text-primary-600 dark:text-primary-400 hover:underline">
                                    <span x-text="showKeyConfig ? 'Sembunyikan Pengaturan' : 'Kelola Key & Cadangan'"></span>
                                </button>
                            @else
                                <span class="text-[11px] text-gray-400">Dikelola Admin</span>
                            @endif
                        </div>

                        @if($isAdminUser)
                            <div x-show="showKeyConfig" x-cloak class="mt-3 space-y-2 pt-2 border-t border-gray-200 dark:border-gray-700">
                                <div class="flex items-center justify-between">
                                    <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400">
                                        Google Gemini API Key (Bisa multiple / cadangan jika kena limit):
                                    </label>
                                    <span class="text-[10px] text-gray-400">Pisahkan dengan koma atau baris baru</span>
                                </div>
                                <textarea
                                    wire:model="ai_api_key"
                                    rows="2"
                                    placeholder="Masukkan 1 atau lebih API Key: AIzaSyKeyUtama, AIzaSyKeyCadangan1, AIzaSyKeyCadangan2..."
                                    class="w-full text-xs font-mono rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 py-1.5 px-3 focus:ring-1 focus:ring-primary-500"
                                ></textarea>
                                <div class="flex items-center justify-between text-[11px]">
                                    <label class="flex items-center gap-1.5 cursor-pointer text-gray-600 dark:text-gray-400">
                                        <input type="checkbox" wire:model="ai_simpan_api_key" class="rounded text-primary-600" />
                                        <span>Simpan ke file .env secara terpusat (Key utama & GEMINI_API_KEYS cadangan)</span>
                                    </label>
                                    <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:underline font-medium">
                                        Dapatkan API Key Gratis &nearr;
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="p-4 bg-gray-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <button
                        type="button"
                        wire:click="closeAiModal"
                        class="px-4 py-2 text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        wire:click="generateWithAi"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white rounded-lg shadow-md transition hover:opacity-95"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #ffffff;"
                    >
                        <svg wire:loading.remove wire:target="generateWithAi" width="16" height="16" class="w-4 h-4 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <svg wire:loading wire:target="generateWithAi" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="generateWithAi">
                            {{ $ai_mode === 'current' ? 'Generate & Isi Soal Ini' : 'Generate ' . $ai_jumlah . ' Butir Soal' }}
                        </span>
                        <span wire:loading wire:target="generateWithAi">
                            Sedang Memproses AI Agent...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL DIALOG: IMPORT / TAMBAH SOAL DARI TEKS (AI CHATBOT)             --}}
    {{-- ===================================================================== --}}
    @if($showImportTextModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4"
            x-transition.opacity
            @keydown.escape.window="$wire.closeImportTextModal()"
        >
            <div
                class="relative w-full max-w-3xl bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden"
            >
                {{-- Modal Header --}}
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between"
                     style="background: linear-gradient(135deg, rgba(5, 150, 105, 0.08) 0%, rgba(13, 148, 136, 0.08) 100%);">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-sm"
                             style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff;">
                            <svg width="22" height="22" class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                Tambah Soal dari Teks (AI Chatbot)
                                <span class="px-2 py-0.5 text-[10px] uppercase font-extrabold tracking-wider rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    AI Smart Parser
                                </span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Copas teks soal dari ChatGPT, Claude, DeepSeek, atau dokumen teks — AI akan otomatis membedah nomor, pertanyaan, opsi, kunci, dan rumus!
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closeImportTextModal"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1 rounded-lg"
                    >
                        <svg width="20" height="20" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 space-y-4 max-h-[calc(85vh-140px)] overflow-y-auto">
                    @if(!$has_parsed)
                        {{-- STEP 1: FORM INPUT TEKS MENTAH --}}
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 uppercase tracking-wider">
                                Pilih Mode Penyimpanan:
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer p-3 rounded-xl border transition flex items-start gap-2.5 {{ $import_mode === 'batch' ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/30 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800/40 hover:bg-gray-50' }}">
                                    <input type="radio" wire:model.live="import_mode" value="batch" class="mt-0.5 text-emerald-600 focus:ring-emerald-500" />
                                    <div>
                                        <span class="block text-xs font-bold text-gray-900 dark:text-white">
                                            Tambah sebagai Soal Baru (Batch)
                                        </span>
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            Menambahkan seluruh butir soal yang ditemukan ke daftar Bank Soal.
                                        </span>
                                    </div>
                                </label>

                                <label class="cursor-pointer p-3 rounded-xl border transition flex items-start gap-2.5 {{ $import_mode === 'current' ? 'border-primary-500 bg-primary-50/60 dark:bg-primary-950/30 ring-1 ring-primary-500' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800/40 hover:bg-gray-50' }}">
                                    <input type="radio" wire:model.live="import_mode" value="current" class="mt-0.5 text-primary-600 focus:ring-primary-500" />
                                    <div>
                                        <span class="block text-xs font-bold text-gray-900 dark:text-white">
                                            Timpa Soal Aktif (No. {{ $nomor_urut }})
                                        </span>
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            Gunakan butir soal pertama untuk mengisi formulir soal yang sedang diedit.
                                        </span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- Textarea Copas Teks --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    Tempelkan Teks Soal di Sini: <span class="text-danger-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    wire:click="loadSampleText"
                                    class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1"
                                >
                                    <span>Contoh Format Chatbot</span>
                                </button>
                            </div>

                            <textarea
                                wire:model="raw_text_input"
                                rows="8"
                                placeholder="Contoh format teks hasil copas ChatGPT:&#10;&#10;1. Berapakah nilai 2 + 2?&#10;A. 3&#10;B. 4&#10;C. 5&#10;D. 6&#10;Kunci: B&#10;Pembahasan: 2 + 2 = 4.&#10;&#10;2. Organel sel penghasil energi...&#10;A. Lisosom&#10;B. Ribosom&#10;C. Mitokondria&#10;D. Vakuola&#10;Kunci: C"
                                class="w-full text-xs font-mono rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 p-3.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-gray-900 dark:text-gray-100 placeholder-gray-400"
                            ></textarea>
                            @error('raw_text_input')
                                <p class="text-xs text-danger-500 mt-1">{{ $message }}</p>
                            @enderror
                            <div class="mt-1 flex items-center justify-between text-[11px] text-gray-500">
                                <span>Format fleksibel: Mendukung Pilihan Ganda (A-E), Benar/Salah, Essay, Kunci &amp; Pembahasan, serta rumus KaTeX ($).</span>
                            </div>
                        </div>

                        {{-- Pengaturan Bobot & Model AI --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    Bobot Nilai Default per Butir
                                </label>
                                <div class="flex items-center">
                                    <input
                                        type="number"
                                        step="0.5"
                                        min="0.1"
                                        wire:model="import_default_bobot"
                                        class="w-full text-xs font-bold rounded-l-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 py-2 px-3 focus:ring-1 focus:ring-emerald-500"
                                    />
                                    <span class="inline-flex items-center px-3 py-2 rounded-r-lg border border-l-0 border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-700 text-xs text-gray-600 dark:text-gray-300 font-medium">
                                        Poin
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    Model AI Parser
                                </label>
                                <select
                                    wire:model="ai_model"
                                    class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 py-2 px-3 font-medium text-gray-900 dark:text-gray-100 focus:ring-1 focus:ring-emerald-500"
                                >
                                    <option value="gemini-3.1-flash-lite">⚡ Gemini 3.1 Flash-Lite (Tercepat ~1.5 Detik &amp; Bebas Antrean - Rekomendasi Utama)</option>
                                    <option value="gemini-3-flash-preview">🚀 Gemini 3.0 Flash (Sangat Cepat ~4 Detik &amp; Akurasi Tinggi)</option>
                                    <option value="gemini-3.5-flash-lite">🌱 Gemini 3.5 Flash-Lite (Stabil ~5 Detik &amp; Bebas Antrean)</option>
                                    <option value="gemini-flash-lite-latest">🔄 Gemini Flash-Lite Latest (Versi Stabil Otomatis)</option>
                                    <option value="gemini-3.8-flash">🔥 Gemini 3.8 Flash (Otomatis Failover jika Sibuk)</option>
                                    <option value="gemini-3.7-flash">⚡ Gemini 3.7 Flash (Otomatis Failover jika Sibuk)</option>
                                    <option value="gemini-3.6-flash">⚡ Gemini 3.6 Flash (Otomatis Failover jika Sibuk)</option>
                                    <option value="gemini-3.5-flash">🚀 Gemini 3.5 Flash</option>
                                </select>
                            </div>
                        </div>

                        {{-- API Key Accordion (Terpusat & Failover Cadangan) --}}
                        @php
                            $geminiKeysCount = count(app(\App\Services\AiQuestionService::class)->getGeminiApiKeys());
                            $isAdminUser = auth()->user()?->isAdmin() ?? false;
                        @endphp
                        <div x-data="{ showKeyConfig: {{ empty(config('ai.gemini.api_key')) && $isAdminUser ? 'true' : 'false' }} }" class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $geminiKeysCount > 0 || filled($ai_api_key) ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse' }}"></span>
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        Status API Key AI (Terpusat):
                                        @if($geminiKeysCount > 0 || filled($ai_api_key))
                                            <span class="text-emerald-600 font-bold">Siap Digunakan ({{ max($geminiKeysCount, 1) }} Key Terpasang)</span>
                                        @else
                                            <span class="text-amber-600 font-bold">Belum Diatur Admin (Fallback Parser Lokal)</span>
                                        @endif
                                    </span>
                                </div>
                                @if($isAdminUser)
                                    <button type="button" @click="showKeyConfig = !showKeyConfig" class="text-[11px] text-emerald-600 dark:text-emerald-400 hover:underline">
                                        <span x-text="showKeyConfig ? 'Sembunyikan' : 'Kelola Key & Cadangan'"></span>
                                    </button>
                                @else
                                    <span class="text-[11px] text-gray-400">Dikelola Admin</span>
                                @endif
                            </div>

                            @if($isAdminUser)
                                <div x-show="showKeyConfig" x-cloak class="mt-2.5 space-y-2 pt-2 border-t border-gray-200 dark:border-gray-700">
                                    <textarea
                                        wire:model="ai_api_key"
                                        rows="2"
                                        placeholder="Masukkan 1 atau beberapa Google Gemini API Key (pisahkan koma/spasi/baris baru untuk cadangan)..."
                                        class="w-full text-xs font-mono rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 py-1.5 px-3 focus:ring-1 focus:ring-emerald-500"
                                    ></textarea>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <label class="flex items-center gap-1.5 cursor-pointer text-gray-600 dark:text-gray-400">
                                            <input type="checkbox" wire:model="ai_simpan_api_key" class="rounded text-emerald-600" />
                                            <span>Simpan terpusat ke .env (GEMINI_API_KEY & cadangan GEMINI_API_KEYS)</span>
                                        </label>
                                        <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:underline font-medium">
                                            Dapatkan API Key Gratis &nearr;
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>

                    @else
                        {{-- STEP 2: PRATINJAU HASIL PARSING AI SEBELUM DISIMPAN --}}
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                                <div class="flex items-center gap-2">
                                    <svg width="20" height="20" class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div>
                                        <span class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                            Ditemukan {{ count($parsed_soals_preview) }} Butir Soal Terstruktur!
                                        </span>
                                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400">
                                            Periksa pratinjau butir soal di bawah ini. Anda dapat menghapus butir yang tidak diinginkan sebelum menyimpan.
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="resetImportTextPreview"
                                    class="px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 rounded-lg transition"
                                >
                                    &larr; Ubah Teks
                                </button>
                            </div>

                            @php
                                $jmlPeringatan = collect($parsed_soals_preview)->filter(fn ($p) => !empty($p['peringatan']))->count();
                            @endphp
                            @if($parse_source === 'ai')
                                <div class="p-2.5 rounded-lg text-[11px] bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/40 text-blue-900 dark:text-blue-200">
                                    <strong>Dibaca oleh AI.</strong> Tetap periksa kunci jawaban dan teks soal sebelum disimpan.
                                </div>
                            @elseif($parse_source === 'lokal')
                                <div class="p-2.5 rounded-lg text-[11px] bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200">
                                    <strong>Dibaca parser lokal (kurang akurat).</strong> API Key AI belum diisi atau AI gagal, sehingga format yang tidak umum bisa terlewat atau salah baca. Periksa setiap butir dengan teliti.
                                </div>
                            @endif
                            @if($jmlPeringatan > 0)
                                <div class="p-2.5 rounded-lg text-[11px] bg-rose-50 dark:bg-rose-950/30 border border-rose-300 dark:border-rose-800 text-rose-900 dark:text-rose-200">
                                    <strong>{{ $jmlPeringatan }} butir perlu dicek ulang</strong> (ditandai peringatan merah di bawah).
                                </div>
                            @endif

                            <div class="space-y-3">
                                @foreach($parsed_soals_preview as $idx => $item)
                                    <div class="p-4 rounded-xl border {{ !empty($item['peringatan']) ? 'border-rose-300 dark:border-rose-800' : 'border-gray-200 dark:border-gray-800' }} bg-white dark:bg-gray-800/60 shadow-sm relative space-y-2.5">
                                        @if(!empty($item['peringatan']))
                                            <div class="p-2 rounded-lg bg-rose-50 dark:bg-rose-950/30 text-[11px] text-rose-800 dark:text-rose-300 space-y-0.5">
                                                @foreach($item['peringatan'] as $pw)
                                                    <div>&#9888; {{ $pw }}</div>
                                                @endforeach
                                            </div>
                                        @endif
                                        {{-- Header Butir --}}
                                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700/60 pb-2">
                                            <div class="flex items-center gap-2">
                                                <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 font-black text-xs flex items-center justify-center">
                                                    {{ $idx + 1 }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                                    {{ str_replace('_', ' ', $item['tipe_soal'] ?? 'pilihan_ganda') }}
                                                </span>
                                                @php
                                                    $kesul = strtoupper($item['tingkat_kesulitan'] ?? 'MOTS');
                                                    $bloom = strtoupper($item['taksonomi_bloom'] ?? 'C3');
                                                    $badgeColor = match($kesul) {
                                                        'HOTS' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-300',
                                                        'LOTS' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-300',
                                                        default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300',
                                                    };
                                                @endphp
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider border {{ $badgeColor }}">
                                                    {{ $kesul }} ({{ $bloom }})
                                                </span>
                                                <span class="text-xs text-gray-400">
                                                    Bobot: <strong class="text-gray-700 dark:text-gray-300">{{ $item['bobot_nilai'] }} Poin</strong>
                                                </span>
                                            </div>

                                            <button
                                                type="button"
                                                wire:click="hapusParsedItem({{ $idx }})"
                                                class="text-danger-500 hover:text-danger-700 p-1 rounded hover:bg-danger-50 dark:hover:bg-danger-950/40 text-xs flex items-center gap-1"
                                                title="Hapus butir ini dari pratinjau"
                                            >
                                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </div>

                                        {{-- Teks Pertanyaan --}}
                                        <div class="text-xs text-gray-900 dark:text-gray-100 font-medium leading-relaxed prose dark:prose-invert max-w-none">
                                            {!! $item['pertanyaan'] !!}
                                        </div>

                                        {{-- Pilihan Jawaban jika ada --}}
                                        @if(!empty($item['opsi_jawabans']))
                                            <div class="space-y-1.5 pt-1">
                                                @foreach($item['opsi_jawabans'] as $opt)
                                                    <div class="flex items-center gap-2 p-2 rounded-lg text-xs {{ !empty($opt['is_jawaban_benar']) ? 'bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 font-bold text-emerald-900 dark:text-emerald-200' : 'bg-gray-50 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 border border-transparent' }}">
                                                        <span class="w-5 h-5 rounded flex items-center justify-center text-[11px] font-black shrink-0 {{ !empty($opt['is_jawaban_benar']) ? 'bg-emerald-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                                                            {{ $opt['label'] ?? '' }}
                                                        </span>
                                                        <span class="flex-1">{{ $opt['teks_opsi'] ?? '' }}</span>
                                                        @if(!empty($opt['is_jawaban_benar']))
                                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-emerald-600 text-white shrink-0">
                                                                KUNCI BENAR ✓
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        {{-- Kunci Isian / Rubrik Essay jika ada --}}
                                        @if(!empty($item['kunci_isian']))
                                            <div class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 text-xs text-emerald-800 dark:text-emerald-300">
                                                <strong>Kunci Jawaban Isian:</strong> {{ $item['kunci_isian'] }}
                                            </div>
                                        @endif
                                        @if(!empty($item['rubrik_essay']))
                                            <div class="p-2 rounded-lg bg-blue-50 dark:bg-blue-950/30 text-xs text-blue-800 dark:text-blue-300">
                                                <strong>Rubrik Penilaian:</strong> {{ $item['rubrik_essay'] }}
                                            </div>
                                        @endif

                                        {{-- Pembahasan --}}
                                        @if(!empty($item['pembahasan']))
                                            <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-200 leading-relaxed">
                                                <strong class="text-amber-800 dark:text-amber-400">Pembahasan:</strong> {{ $item['pembahasan'] }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="p-4 bg-gray-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <button
                        type="button"
                        wire:click="closeImportTextModal"
                        class="px-4 py-2 text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                    >
                        Batal
                    </button>

                    @if(!$has_parsed)
                        <button
                            type="button"
                            wire:click="parseTextWithAi"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white rounded-lg shadow-md transition hover:opacity-95"
                            style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff;"
                        >
                            <svg wire:loading.remove wire:target="parseTextWithAi" width="16" height="16" class="w-4 h-4 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <svg wire:loading wire:target="parseTextWithAi" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="parseTextWithAi">
                                Bedah &amp; Proses Teks dengan AI &rarr;
                            </span>
                            <span wire:loading wire:target="parseTextWithAi">
                                AI Sedang Membedah Teks Soal...
                            </span>
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="simpanParsedSoals"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white rounded-lg shadow-md transition hover:opacity-95"
                            style="background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #ffffff;"
                        >
                            <svg wire:loading.remove wire:target="simpanParsedSoals" width="16" height="16" class="w-4 h-4 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg wire:loading wire:target="simpanParsedSoals" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="simpanParsedSoals">
                                Simpan ({{ count($parsed_soals_preview) }} Butir) ke Bank Soal
                            </span>
                            <span wire:loading wire:target="simpanParsedSoals">
                                Menyimpan ke Database...
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL DIALOG: HASIL AUDIT KUNCI JAWABAN AI                            --}}
    {{-- ===================================================================== --}}
    @if($showAuditModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4"
            x-transition.opacity
            @keydown.escape.window="$wire.closeAuditModal()"
        >
            <div
                class="relative w-full max-w-3xl bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]"
            >
                {{-- Modal Header --}}
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between"
                     style="background: linear-gradient(135deg, rgba(2, 132, 199, 0.08) 0%, rgba(59, 130, 246, 0.08) 100%);">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-sm"
                             style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff;">
                            <svg width="22" height="22" class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                Hasil Pemeriksaan Kunci Jawaban (AI)
                                <span class="px-2 py-0.5 text-[10px] uppercase font-extrabold tracking-wider rounded bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300">
                                    Audit Asesmen
                                </span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Kunci jawaban guru tidak otomatis diubah. Hanya butir yang diragukan diberi tanda peringatan.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closeAuditModal"
                        class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 transition p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body: Stats & List --}}
                <div class="p-5 overflow-y-auto space-y-4 flex-1">
                    {{-- Statistik Rangkuman --}}
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/40 text-center">
                            <div class="text-2xl font-black text-gray-900 dark:text-white">{{ $auditSummary['total'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mt-0.5">Total Diperiksa</div>
                        </div>

                        <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/60 dark:bg-emerald-950/30 text-center">
                            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $auditSummary['valid'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider mt-0.5">Kunci Sesuai ✅</div>
                        </div>

                        <div class="p-3.5 rounded-xl border border-amber-300 dark:border-amber-900/60 bg-amber-50/60 dark:bg-amber-950/30 text-center">
                            <div class="text-2xl font-black text-amber-600 dark:text-amber-400">{{ $auditSummary['warning'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider mt-0.5">Perlu Ditinjau ⚠️</div>
                        </div>
                    </div>

                    {{-- Daftar Butir dengan Peringatan --}}
                    @php
                        $warningSoals = $this->soals->filter(fn($s) => !empty($s->ai_warning) && ($s->ai_warning['status'] ?? '') === 'warning');
                    @endphp

                    @if($warningSoals->isNotEmpty())
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Butir Soal Yang Perlu Ditinjau ({{ $warningSoals->count() }} Butir)
                            </h4>
                            <div class="space-y-2.5">
                                @foreach($warningSoals as $wSoal)
                                    @php
                                        $warn = $wSoal->ai_warning;
                                    @endphp
                                    <div class="p-3.5 rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-950/20 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="font-extrabold text-sm text-amber-900 dark:text-amber-200">
                                                    Soal No. {{ $wSoal->nomor_urut }}
                                                </span>
                                                <span class="text-xs px-2 py-0.5 rounded bg-white dark:bg-gray-800 border border-gray-300 text-gray-700 dark:text-gray-300 font-semibold">
                                                    Kunci Guru: <strong>{{ $warn['kunci_saat_ini'] ?? '-' }}</strong>
                                                </span>
                                                @if(!empty($warn['saran_kunci']))
                                                    <span class="text-xs px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 font-bold">
                                                        Saran AI: <strong>Opsi {{ $warn['saran_kunci'] }}</strong>
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-700 dark:text-gray-300 line-clamp-2">
                                                {{ Str::limit(strip_tags($wSoal->pertanyaan), 90) }}
                                            </p>
                                            <p class="text-[11px] text-amber-800 dark:text-amber-300 font-medium italic">
                                                {{ $warn['alasan'] ?? '' }}
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0 self-end md:self-center">
                                            <button
                                                type="button"
                                                wire:click="selectSoal({{ $wSoal->id }})"
                                                @click="$wire.closeAuditModal()"
                                                class="px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-100 border border-gray-300 dark:border-gray-700 rounded-lg transition cursor-pointer"
                                            >
                                                Buka Soal
                                            </button>
                                            @if(!empty($warn['saran_kunci']))
                                                <button
                                                    type="button"
                                                    wire:click="terapkanSaranAi({{ $wSoal->id }})"
                                                    class="px-3 py-1.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition cursor-pointer"
                                                >
                                                    Terapkan Saran
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="p-6 text-center rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/30 space-y-2">
                            <div class="w-12 h-12 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <h4 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                                Seluruh Kunci Jawaban Valid!
                            </h4>
                            <p class="text-xs text-emerald-700 dark:text-emerald-400 max-w-md mx-auto">
                                AI telah memvalidasi butir soal. Tidak ditemukan kunci jawaban yang keliru atau meragukan.
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="p-4 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/40 flex items-center justify-between">
                    @if($warningSoals->isNotEmpty())
                        <button
                            type="button"
                            wire:click="bersihkanSemuaPeringatanAi"
                            class="px-3 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition cursor-pointer"
                        >
                            Hapus Semua Tanda Peringatan
                        </button>
                    @else
                        <div></div>
                    @endif

                    <button
                        type="button"
                        wire:click="closeAuditModal"
                        class="px-4 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-100 transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Nilai Ujian ({{ $items->count() }} Ujian)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            color: #111827;
            background-color: #f1f5f9;
            font-size: 12px;
            line-height: 1.4;
            padding-bottom: 32px;
        }
        .top-action-bar {
            max-width: 210mm;
            margin: 16px auto 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            background: #041F45;
            color: white;
            padding: 12px 18px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(4, 31, 69, 0.18);
        }
        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .badge-count {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            background: rgba(59, 130, 246, 0.25);
            border: 1px solid rgba(147, 197, 253, 0.4);
            color: #dbeafe;
            font-size: 11px;
            font-weight: 700;
        }
        .mode-tabs {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.1);
            padding: 3px;
            border-radius: 9px;
            gap: 3px;
        }
        .mode-tab {
            padding: 5px 11px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.15s;
        }
        .mode-tab:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }
        .mode-tab.active {
            background: #ffffff;
            color: #041F45;
        }
        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }
        .btn-print {
            background-color: #10b981;
            color: white;
        }
        .btn-print:hover {
            background-color: #059669;
        }
        .btn-csv {
            background-color: #2563eb;
            color: white;
        }
        .btn-csv:hover {
            background-color: #1d4ed8;
        }
        .btn-back {
            background-color: rgba(255, 255, 255, 0.14);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
        .btn-back:hover {
            background-color: rgba(255, 255, 255, 0.24);
        }

        .page {
            max-width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: white;
            padding: 16mm 18mm;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
            border-radius: 4px;
        }
        .page-break {
            page-break-after: always;
            break-after: page;
        }

        /* HEADER DOKUMEN */
        .doc-header {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 2.5px double #111827;
            padding-bottom: 11px;
            margin-bottom: 14px;
        }
        .doc-logo {
            width: 58px;
            flex-shrink: 0;
        }
        .doc-logo img {
            width: 54px;
            height: 54px;
            object-fit: contain;
        }
        .doc-header-text {
            flex: 1;
            text-align: center;
            padding-right: 58px;
        }
        .doc-header-text .school-name {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #4b5563;
            margin-bottom: 2px;
        }
        .doc-header-text h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #041F45;
            margin-bottom: 3px;
        }
        .doc-header-text h2 {
            font-size: 13px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 2px;
        }
        .doc-header-text p {
            font-size: 10.5px;
            color: #6b7280;
        }

        /* META INFO */
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px 18px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 11px;
        }
        .meta-item {
            display: flex;
        }
        .meta-label {
            width: 125px;
            flex-shrink: 0;
            color: #4b5563;
            font-weight: 600;
        }
        .meta-value {
            font-weight: 700;
            color: #111827;
        }

        /* STATS SUMMARY */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .stat-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: center;
            background: #ffffff;
        }
        .stat-card .title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 2px;
        }
        .stat-card .val {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #111827;
        }

        /* TABEL */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            font-size: 11px;
        }
        th {
            background-color: #f3f4f6;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #1f2937;
        }
        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }
        .text-center {
            text-align: center;
        }
        .font-mono {
            font-family: monospace;
        }
        .font-bold {
            font-weight: 700;
        }

        /* TANDA TANGAN */
        .ttd-container {
            display: flex;
            justify-content: space-between;
            margin-top: 24px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .ttd-box {
            width: 220px;
            text-align: center;
            font-size: 11px;
        }
        .ttd-space {
            height: 56px;
        }

        .empty-state {
            max-width: 210mm;
            margin: 40px auto;
            background: white;
            padding: 40px 24px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }

        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        @media print {
            body {
                background: white;
                padding-bottom: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .page {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
                margin: 0;
                max-width: 100%;
                min-height: auto;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    @php
        $totalUjian = $items->count();
        $showSummary = in_array($mode, ['ringkasan', 'semua'], true);
        $showDetail = in_array($mode, ['detail', 'semua'], true);

        $kepalaSekolahNama = !empty($meta['kepala_sekolah']) ? $meta['kepala_sekolah'] : '( .................................... )';
        $kepalaSekolahNip = !empty($meta['nip_kepala_sekolah']) ? $meta['nip_kepala_sekolah'] : '................................';
        $tempatTanggal = (!empty($meta['kota']) ? $meta['kota'] : ($meta['nama_sekolah'] ?: 'Tempat Pelaksanaan')) . ', ' . now()->translatedFormat('d F Y');
    @endphp

    {{-- Top Action Bar (Hidden on Print) --}}
    <div class="top-action-bar no-print">
        <div class="top-bar-left">
            <div>
                <div style="font-weight:700; font-size:13.5px;">Preview Cetak Rekap Nilai Ujian</div>
                <div style="color:#94a3b8; font-size:11px;">Format A4 Resmi &middot; {{ $meta['nama_sekolah'] }}</div>
            </div>
            <span class="badge-count">{{ $totalUjian }} Ujian Terpilih</span>

            @if($totalUjian > 1)
                <div class="mode-tabs">
                    <a href="{{ route('hasil-ujian.print-bulk', array_merge($queryParams, ['mode' => 'detail'])) }}"
                       class="mode-tab {{ $mode === 'detail' ? 'active' : '' }}">
                        Detail Per Ujian
                    </a>
                    <a href="{{ route('hasil-ujian.print-bulk', array_merge($queryParams, ['mode' => 'ringkasan'])) }}"
                       class="mode-tab {{ $mode === 'ringkasan' ? 'active' : '' }}">
                        Ringkasan Semua
                    </a>
                    <a href="{{ route('hasil-ujian.print-bulk', array_merge($queryParams, ['mode' => 'semua'])) }}"
                       class="mode-tab {{ $mode === 'semua' ? 'active' : '' }}">
                        Ringkasan + Detail
                    </a>
                </div>
            @endif
        </div>

        <div class="top-bar-actions">
            @if($totalUjian > 0)
                <a href="{{ route('hasil-ujian.export-csv-bulk', $queryParams) }}" class="btn btn-csv">
                    Download CSV / Excel
                </a>
                <button type="button" onclick="window.print()" class="btn btn-print">
                    Cetak / Simpan PDF (A4)
                </button>
            @endif
            <button type="button" onclick="handleBackAction()" class="btn btn-back">
                &larr; Kembali
            </button>
        </div>
    </div>

    @if($items->isEmpty())
        <div class="empty-state">
            <h2 style="font-family:'Outfit',sans-serif; font-size:18px; margin-bottom:8px;">Tidak Ada Data Ujian Terpilih</h2>
            <p style="color:#64748b; margin-bottom:18px;">Silakan pilih minimal satu ujian dari daftar Hasil &amp; Rekap Ujian untuk mencetak rekap nilai.</p>
            <a href="{{ $backUrl }}" class="btn btn-csv">Kembali ke Daftar Hasil Ujian</a>
        </div>
    @else
        {{-- BAGIAN 1: RINGKASAN GABUNGAN SEMUA UJIAN TERPILIH --}}
        @if($showSummary)
            @php
                $sumPeserta = $items->sum('total_peserta');
                $sumSelesai = $items->sum('selesai');
                $avgValues = $items->pluck('rata_rata')->filter(fn ($v) => $v !== null);
                $overallAvg = $avgValues->isNotEmpty() ? round((float) $avgValues->avg(), 1) : null;
            @endphp
            <div class="page {{ $showDetail ? 'page-break' : '' }}">
                <div class="doc-header">
                    <div class="doc-logo">
                        <img src="{{ $meta['logo_url'] }}" alt="Logo Sekolah">
                    </div>
                    <div class="doc-header-text">
                        <div class="school-name">{{ $meta['nama_sekolah'] }}</div>
                        <h1>REKAPITULASI RINGKASAN HASIL NILAI UJIAN CBT</h1>
                        <h2>Daftar {{ $totalUjian }} Ujian Terpilih</h2>
                        <p>Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB &middot; Dokumen Rekap Resmi</p>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="title">Total Ujian</div>
                        <div class="val">{{ $totalUjian }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="title">Total Peserta</div>
                        <div class="val">{{ $sumPeserta }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="title">Sudah Selesai</div>
                        <div class="val" style="color:#059669;">{{ $sumSelesai }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="title">Rata-Rata Umum</div>
                        <div class="val" style="color:#2563eb;">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</div>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 30px;" class="text-center">No</th>
                            <th style="width: 105px;">Exam ID</th>
                            <th>Nama Ujian &amp; Mata Pelajaran</th>
                            <th style="width: 95px;">Kelas</th>
                            <th style="width: 78px;" class="text-center">Tanggal</th>
                            <th style="width: 75px;" class="text-center">Partisipasi</th>
                            <th style="width: 62px;" class="text-center">Rata-Rata</th>
                            <th style="width: 72px;" class="text-center">Min - Max</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $item)
                            @php $u = $item['ujian']; @endphp
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="font-mono font-bold" style="font-size:10px;">{{ $u->exam_id }}</td>
                                <td>
                                    <div style="font-weight:700; color:#111827;">{{ $u->nama_ujian }}</div>
                                    <div style="font-size:10px; color:#4b5563;">
                                        {{ $u->mapel?->nama_mapel ?: '-' }} &middot; {{ $u->getTipeLabel() }}
                                    </div>
                                </td>
                                <td style="font-size:10.5px;">{{ $u->kelas->pluck('nama_kelas')->join(', ') ?: '-' }}</td>
                                <td class="text-center" style="font-size:10.5px;">{{ $u->tanggal ? $u->tanggal->format('d/m/Y') : '-' }}</td>
                                <td class="text-center font-bold">{{ $item['selesai'] }} / {{ $item['total_peserta'] }}</td>
                                <td class="text-center font-bold" style="color:#2563eb;">
                                    {{ $item['rata_rata'] !== null ? number_format($item['rata_rata'], 1) : '-' }}
                                </td>
                                <td class="text-center" style="font-size:10.5px;">
                                    @if($item['nilai_terendah'] !== null && $item['nilai_tertinggi'] !== null)
                                        {{ (float) $item['nilai_terendah'] }} &ndash; {{ (float) $item['nilai_tertinggi'] }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="ttd-container">
                    <div class="ttd-box">
                        <p>Mengetahui,</p>
                        <p>Kepala Sekolah</p>
                        <div class="ttd-space"></div>
                        <p style="font-weight:700; text-decoration: underline;">{{ $kepalaSekolahNama }}</p>
                        <p>NIP. {{ $kepalaSekolahNip }}</p>
                    </div>
                    <div class="ttd-box">
                        <p>{{ $tempatTanggal }}</p>
                        <p>Administrator / Panitia Ujian,</p>
                        <div class="ttd-space"></div>
                        <p style="font-weight:700; text-decoration: underline;">{{ auth()->user()?->name ?: '( .................................... )' }}</p>
                        <p>NIP. {{ auth()->user()?->nip ?: '................................' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- BAGIAN 2: DETAIL NILAI SISWA PER UJIAN (1 UJIAN = HALAMAN BARU) --}}
        @if($showDetail)
            @foreach($items as $itemIndex => $item)
                @php
                    $ujian = $item['ujian'];
                    $pesertas = $item['pesertas'];
                    $isLastItem = ($itemIndex === $totalUjian - 1);
                @endphp
                <div class="page {{ !$isLastItem ? 'page-break' : '' }}">
                    <div class="doc-header">
                        <div class="doc-logo">
                            <img src="{{ $meta['logo_url'] }}" alt="Logo Sekolah">
                        </div>
                        <div class="doc-header-text">
                            <div class="school-name">{{ $meta['nama_sekolah'] }}</div>
                            <h1>REKAPITULASI DAFTAR NILAI SISWA CBT</h1>
                            <h2>{{ $ujian->nama_ujian }}</h2>
                            <p>
                                Sistem Ujian Berbasis Komputer &middot; Dokumen Rekap Resmi
                                @if($totalUjian > 1)
                                    &middot; Ujian {{ $itemIndex + 1 }} dari {{ $totalUjian }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <span class="meta-label">ID Ujian:</span>
                            <span class="meta-value font-mono">{{ $ujian->exam_id }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Mata Pelajaran:</span>
                            <span class="meta-value">{{ $ujian->mapel?->nama_mapel ?: '-' }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Tipe Pelaksanaan:</span>
                            <span class="meta-value">{{ $ujian->getTipeLabel() }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Rombel Kelas:</span>
                            <span class="meta-value">{{ $ujian->kelas->pluck('nama_kelas')->join(', ') ?: '-' }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Guru Pengawas:</span>
                            <span class="meta-value">{{ $ujian->guru?->name ?: '-' }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Tanggal Pelaksanaan:</span>
                            <span class="meta-value">{{ $ujian->tanggal ? $ujian->tanggal->translatedFormat('d F Y') : '-' }}</span>
                        </div>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="title">Total Siswa</div>
                            <div class="val">{{ $item['total_peserta'] }}</div>
                        </div>
                        <div class="stat-card">
                            <div class="title">Sudah Selesai</div>
                            <div class="val" style="color:#059669;">{{ $item['selesai'] }}</div>
                        </div>
                        <div class="stat-card">
                            <div class="title">Rata-Rata Nilai</div>
                            <div class="val" style="color:#2563eb;">{{ $item['rata_rata'] !== null ? number_format($item['rata_rata'], 1) : '-' }}</div>
                        </div>
                        <div class="stat-card">
                            <div class="title">Rentang (Min - Max)</div>
                            <div class="val" style="font-size:15px; padding-top:2px;">
                                {{ $item['nilai_terendah'] !== null ? (float) $item['nilai_terendah'] : '-' }} &ndash; {{ $item['nilai_tertinggi'] !== null ? (float) $item['nilai_tertinggi'] : '-' }}
                            </div>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th style="width: 32px;" class="text-center">No</th>
                                <th style="width: 82px;">NIS</th>
                                <th>Nama Lengkap Siswa</th>
                                <th style="width: 92px;">Kelas</th>
                                <th style="width: 82px;" class="text-center">Status</th>
                                <th style="width: 72px;" class="text-center">Mulai</th>
                                <th style="width: 72px;" class="text-center">Selesai</th>
                                <th style="width: 72px;" class="text-center">Nilai Akhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pesertas as $idx => $p)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="font-mono font-bold">{{ $p->siswa?->nis ?: '-' }}</td>
                                    <td style="font-weight: 600;">
                                        {{ $p->siswa?->nama ?: ($p->user?->name ?: '-') }}
                                        @if($p->is_curang)
                                            <div style="font-size: 9.5px; color: #be123c; font-weight: 700;">
                                                [TERINDIKASI CURANG{{ $p->catatan_curang ? ': ' . $p->catatan_curang : '' }}]
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $p->siswa?->kelas?->nama_kelas ?: '-' }}</td>
                                    <td class="text-center">
                                        @if($p->status === 'SELESAI')
                                            <span style="color:#059669; font-weight:700;">SELESAI</span>
                                        @elseif($p->status === 'SEDANG_MENGERJAKAN')
                                            <span style="color:#d97706; font-weight:700;">MENGERJAKAN</span>
                                        @else
                                            <span style="color:#6b7280;">BELUM MULAI</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-mono" style="font-size:10.5px;">
                                        {{ $p->waktu_mulai ? $p->waktu_mulai->format('H:i:s') : '-' }}
                                    </td>
                                    <td class="text-center font-mono" style="font-size:10.5px;">
                                        {{ $p->waktu_selesai ? $p->waktu_selesai->format('H:i:s') : '-' }}
                                    </td>
                                    <td class="text-center font-bold" style="font-size: 12.5px;">
                                        {{ $p->nilai !== null ? (float) $p->nilai : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center" style="padding: 18px; color: #6b7280;">
                                        Belum ada peserta terdaftar untuk ujian ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="ttd-container">
                        <div class="ttd-box">
                            <p>Mengetahui,</p>
                            <p>Kepala Sekolah</p>
                            <div class="ttd-space"></div>
                            <p style="font-weight:700; text-decoration: underline;">{{ $kepalaSekolahNama }}</p>
                            <p>NIP. {{ $kepalaSekolahNip }}</p>
                        </div>
                        <div class="ttd-box">
                            <p>{{ $tempatTanggal }}</p>
                            <p>Guru Pengawas / Pengampu,</p>
                            <div class="ttd-space"></div>
                            <p style="font-weight:700; text-decoration: underline;">{{ $ujian->guru?->name ?: '( .................................... )' }}</p>
                            <p>NIP. {{ $ujian->guru?->nip ?: '................................' }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    @endif

    <script>
        function handleBackAction() {
            if (window.opener && !window.opener.closed) {
                window.close();
                return;
            }
            window.location.href = @json($backUrl);
        }
    </script>
</body>
</html>

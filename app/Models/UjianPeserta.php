<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianPeserta extends Model
{
    use HasFactory;

    protected $table = 'ujian_pesertas';

    protected $fillable = [
        'ujian_id',
        'siswa_id',
        'user_id',
        'status',
        'is_curang',
        'catatan_curang',
        'ditandai_curang_at',
        'ditandai_curang_by',
        'ujian_sesi_id',
        'nilai',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'is_curang' => 'boolean',
            'ditandai_curang_at' => 'datetime',
            'nilai' => 'decimal:2',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ujianSesi(): BelongsTo
    {
        return $this->belongsTo(UjianSesi::class, 'ujian_sesi_id');
    }

    public function ditandaiCurangOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandai_curang_by');
    }

    /**
     * Tandai peserta terindikasi curang oleh pengawas, dengan catatan alasan dan opsi mengunci sesi ujian.
     */
    public function tandaiCurang(?string $catatan = null, ?int $pengawasId = null, bool $kunciSesi = false): void
    {
        $alasan = trim((string) $catatan);
        if ($alasan === '') {
            $alasan = 'Ditandai curang oleh pengawas';
        }

        $this->update([
            'is_curang' => true,
            'catatan_curang' => $alasan,
            'ditandai_curang_at' => now(),
            'ditandai_curang_by' => $pengawasId ?? auth()->id(),
        ]);

        if ($kunciSesi && $this->ujianSesi) {
            $this->ujianSesi->update([
                'jumlah_pelanggaran' => max(UjianSesi::MAX_VIOLATION_LOCK, (int) $this->ujianSesi->jumlah_pelanggaran),
                'terakhir_pelanggaran_at' => now(),
            ]);
        }
    }

    /**
     * Hapus penandaan curang pada peserta (misal salah klik oleh pengawas).
     */
    public function batalTandaiCurang(): void
    {
        $this->update([
            'is_curang' => false,
            'catatan_curang' => null,
            'ditandai_curang_at' => null,
            'ditandai_curang_by' => null,
        ]);
    }

    public function hasPelanggaranOrCurang(): bool
    {
        return (bool) $this->is_curang || ((int) ($this->ujianSesi?->jumlah_pelanggaran ?? 0)) > 0;
    }
}


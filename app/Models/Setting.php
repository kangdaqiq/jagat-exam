<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Ambil nilai setting berdasarkan key
     */
    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Simpan atau perbarui nilai setting
     */
    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Dapatkan data ketua ujian (User, Label, Nama, NIP) yang disesuaikan dengan jenis asesmen/ujian
     *
     * @param string|null $tipeUjian (asesmen_akhir_semester, asesmen_tengah_semester, asesmen_harian, atau kode SAS/STS/UH)
     * @return array{user: ?User, label: string, nama: string, nip: string}
     */
    public static function getKetuaUjianFor(?string $tipeUjian = null): array
    {
        // 1. Tentukan label jabatan ketua sesuai jenis ujian
        $label = match ($tipeUjian) {
            Ujian::TIPE_AKHIR_SEMESTER, 'SAS', 'sas', 'pas', 'PAS' => 'Ketua SAS',
            Ujian::TIPE_TENGAH_SEMESTER, 'STS', 'sts', 'pts', 'PTS' => 'Ketua STS',
            Ujian::TIPE_ASESMEN_HARIAN, 'UH', 'uh', 'harian' => 'Ketua Ulangan Harian',
            default => 'Ketua Panitia Ujian',
        };

        // 2. Ambil user_id ketua: prioritaskan setting spesifik per tipe, fallback ke setting umum
        $userId = match ($tipeUjian) {
            Ujian::TIPE_AKHIR_SEMESTER, 'SAS', 'sas', 'pas', 'PAS' => static::get('ketua_sas_user_id') ?: static::get('ketua_ujian_user_id'),
            Ujian::TIPE_TENGAH_SEMESTER, 'STS', 'sts', 'pts', 'PTS' => static::get('ketua_sts_user_id') ?: static::get('ketua_ujian_user_id'),
            Ujian::TIPE_ASESMEN_HARIAN, 'UH', 'uh', 'harian' => static::get('ketua_uh_user_id') ?: static::get('ketua_ujian_user_id'),
            default => static::get('ketua_ujian_user_id'),
        };

        $user = $userId ? User::find($userId) : null;

        // Fallback default jika belum ada di database
        if (!$user) {
            $user = User::where('name', 'like', '%Ahmad Daqiqi%')->first();
        }

        $nama = $user?->name ?: (static::get('ketua_ujian_nama_manual') ?: 'Ahmad Daqiqi Syahrulloh, S.H.');
        $nip = $user?->nip ?: (static::get('ketua_ujian_nip_manual') ?: '-');

        return [
            'user' => $user,
            'label' => $label,
            'nama' => $nama,
            'nip' => $nip,
        ];
    }
}

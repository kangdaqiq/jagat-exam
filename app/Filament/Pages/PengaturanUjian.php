<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class PengaturanUjian extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan Ujian';

    protected static ?string $title = 'Pengaturan Umum Ujian & Panitia';

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen Ujian';

    protected static ?int $navigationSort = 10;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        // Cari user default (Ahmad Daqiqi Syahrulloh jika ada)
        $defaultUser = User::where('name', 'like', '%Ahmad Daqiqi%')->first();
        $defaultUserId = $defaultUser?->id ? (string) $defaultUser->id : null;

        $logoSekolah = Setting::get('logo_sekolah');
        $logoSekolah = (!empty($logoSekolah) && is_string($logoSekolah)) ? $logoSekolah : null;

        $this->form->fill([
            'logo_sekolah' => $logoSekolah,
            'ketua_ujian_user_id' => Setting::get('ketua_ujian_user_id', $defaultUserId),
            'ketua_sas_user_id' => Setting::get('ketua_sas_user_id'),
            'ketua_sts_user_id' => Setting::get('ketua_sts_user_id'),
            'ketua_uh_user_id' => Setting::get('ketua_uh_user_id'),
            'nama_sekolah' => Setting::get('nama_sekolah', 'SMKS ASSUNIYAH'),
            'kota_kabupaten' => Setting::get('kota_kabupaten', 'KAB. TULANG BAWANG BARAT'),
            'kepala_sekolah' => Setting::get('kepala_sekolah', 'Mahsun, M.Pd.'),
            'nip_kepala_sekolah' => Setting::get('nip_kepala_sekolah', '197508102005011008'),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ketua Panitia Ujian / Asesmen')
                    ->description('Pilih guru yang bertugas sebagai Ketua Panitia. Nama guru otomatis menjadi penandatangan pada Daftar Hadir dan Berita Acara (BAP). Jabatan pada dokumen cetak akan otomatis menyesuaikan (Ketua SAS / Ketua STS / Ketua Ulangan Harian).')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->schema([
                        Select::make('ketua_ujian_user_id')
                            ->label('Ketua Panitia Ujian Umum (Utama)')
                            ->options(fn () => User::whereIn('role', ['guru', 'admin'])->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->helperText('Guru yang dipilih ini menjadi Ketua Panitia utama untuk seluruh ujian (SAS, STS, maupun Ulangan Harian).'),

                        Grid::make(3)->schema([
                            Select::make('ketua_sas_user_id')
                                ->label('Khusus Ketua SAS (Opsional)')
                                ->placeholder('-- Sama dengan Ketua Umum --')
                                ->options(fn () => User::whereIn('role', ['guru', 'admin'])->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->helperText('Jika diisi, khusus Asesmen Sumatif Akhir Semester bertuliskan "Ketua SAS" dengan nama guru ini.'),

                            Select::make('ketua_sts_user_id')
                                ->label('Khusus Ketua STS (Opsional)')
                                ->placeholder('-- Sama dengan Ketua Umum --')
                                ->options(fn () => User::whereIn('role', ['guru', 'admin'])->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->helperText('Jika diisi, khusus Asesmen Sumatif Tengah Semester bertuliskan "Ketua STS" dengan nama guru ini.'),

                            Select::make('ketua_uh_user_id')
                                ->label('Khusus Ulangan Harian (Opsional)')
                                ->placeholder('-- Sama dengan Ketua Umum --')
                                ->options(fn () => User::whereIn('role', ['guru', 'admin'])->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->helperText('Jika diisi, khusus Ulangan Harian bertuliskan "Ketua Ulangan Harian" dengan nama guru ini.'),
                        ]),
                    ]),

                Section::make('Identitas Satuan Pendidikan & Kepala Sekolah')
                    ->description('Data identitas sekolah yang tercantum pada dokumen cetak berita acara dan daftar hadir.')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        FileUpload::make('logo_sekolah')
                            ->label('Logo Sekolah')
                            ->image()
                            ->disk('public')
                            ->directory('logos')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->imagePreviewHeight('150')
                            ->helperText('Upload logo sekolah kustom (PNG/JPG, maks 2MB). Jika dikosongkan, dokumen otomatis memakai logo default SMK Assuniyah yang sudah tersedia.'),

                        Grid::make(2)->schema([
                            TextInput::make('nama_sekolah')
                                ->label('Nama Sekolah / Madrasah')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('kota_kabupaten')
                                ->label('Kota / Kabupaten')
                                ->required()
                                ->maxLength(255),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('kepala_sekolah')
                                ->label('Nama Kepala Sekolah')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('nip_kepala_sekolah')
                                ->label('NIP Kepala Sekolah')
                                ->maxLength(50),
                        ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('pengaturan-form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions())
                            ->key('form-actions'),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->icon(Heroicon::OutlinedCheck)
                ->color('primary')
                ->size('lg')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $formData = $this->form->getState();

        foreach ($formData as $key => $val) {
            if ($key === 'logo_sekolah' && is_array($val)) {
                $val = reset($val) ?: null;
            }
            Setting::set($key, $val);
        }

        Notification::make()
            ->title('Pengaturan Berhasil Disimpan')
            ->body('Data Ketua Panitia dan Identitas Sekolah telah berhasil diperbarui.')
            ->success()
            ->send();
    }
}

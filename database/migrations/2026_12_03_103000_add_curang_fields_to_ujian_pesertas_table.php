<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_pesertas', function (Blueprint $table) {
            if (! Schema::hasColumn('ujian_pesertas', 'is_curang')) {
                $table->boolean('is_curang')->default(false)->after('status');
            }
            if (! Schema::hasColumn('ujian_pesertas', 'catatan_curang')) {
                $table->text('catatan_curang')->nullable()->after('is_curang');
            }
            if (! Schema::hasColumn('ujian_pesertas', 'ditandai_curang_at')) {
                $table->timestamp('ditandai_curang_at')->nullable()->after('catatan_curang');
            }
            if (! Schema::hasColumn('ujian_pesertas', 'ditandai_curang_by')) {
                $table->foreignId('ditandai_curang_by')->nullable()->after('ditandai_curang_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_pesertas', function (Blueprint $table) {
            if (Schema::hasColumn('ujian_pesertas', 'ditandai_curang_by')) {
                $table->dropForeign(['ditandai_curang_by']);
                $table->dropColumn('ditandai_curang_by');
            }
            foreach (['ditandai_curang_at', 'catatan_curang', 'is_curang'] as $col) {
                if (Schema::hasColumn('ujian_pesertas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

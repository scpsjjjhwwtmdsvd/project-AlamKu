<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('proyek', 'tipe_program')) {
            Schema::table('proyek', function (Blueprint $table) {
                $table->string('tipe_program', 20)->default('konservasi')->after('status');
            });
        }

        // Data lama bertipe karhutla mengikuti pola judul kampanye.
        DB::table('proyek')
            ->where('judul', 'like', 'Pulihkan Hutan Terbakar%')
            ->update(['tipe_program' => 'karhutla']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('proyek', 'tipe_program')) {
            Schema::table('proyek', function (Blueprint $table) {
                $table->dropColumn('tipe_program');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('penilaians', 'is_locked')) {
            Schema::table('penilaians', function (Blueprint $table) {
                $table->boolean('is_locked')->default(false)->after('nilai_akhir');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penilaians', 'is_locked')) {
            Schema::table('penilaians', function (Blueprint $table) {
                $table->dropColumn('is_locked');
            });
        }
    }
};

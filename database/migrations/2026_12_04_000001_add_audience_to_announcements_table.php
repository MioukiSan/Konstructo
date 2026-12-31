<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcements') && !Schema::hasColumn('announcements', 'audience')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->string('audience', 20)->default('all')->after('color');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('announcements') && Schema::hasColumn('announcements', 'audience')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('audience');
            });
        }
    }
};

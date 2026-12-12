<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incident_blotter') && ! Schema::hasColumn('incident_blotter', 'Severity')) {
            Schema::table('incident_blotter', function (Blueprint $table) {
                $table->string('Severity', 30)->default('Medium')->after('Resolution_Status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('incident_blotter') && Schema::hasColumn('incident_blotter', 'Severity')) {
            Schema::table('incident_blotter', function (Blueprint $table) {
                $table->dropColumn('Severity');
            });
        }
    }
};

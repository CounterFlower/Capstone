<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('incident_severity_presets')) {
            Schema::create('incident_severity_presets', function (Blueprint $table) {
                $table->id('Severity_ID');
                $table->string('Name', 50)->unique();
                $table->unsignedTinyInteger('Rank_Order')->default(2); // Higher = more severe (e.g., 1=Minor, 4=Critical)
                $table->string('Color_Theme', 20)->default('yellow'); // red, orange, yellow, green, blue, slate
                $table->timestamps();
            });

            DB::table('incident_severity_presets')->insert([
                ['Name' => 'Critical', 'Rank_Order' => 4, 'Color_Theme' => 'red',    'created_at' => now(), 'updated_at' => now()],
                ['Name' => 'High',     'Rank_Order' => 3, 'Color_Theme' => 'orange', 'created_at' => now(), 'updated_at' => now()],
                ['Name' => 'Medium',   'Rank_Order' => 2, 'Color_Theme' => 'yellow', 'created_at' => now(), 'updated_at' => now()],
                ['Name' => 'Low',      'Rank_Order' => 1, 'Color_Theme' => 'green',  'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('incident_types') && ! Schema::hasColumn('incident_types', 'Default_Severity')) {
            Schema::table('incident_types', function (Blueprint $table) {
                $table->string('Default_Severity', 50)->default('Medium')->after('Category');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_severity_presets');

        if (Schema::hasTable('incident_types') && Schema::hasColumn('incident_types', 'Default_Severity')) {
            Schema::table('incident_types', function (Blueprint $table) {
                $table->dropColumn('Default_Severity');
            });
        }
    }
};

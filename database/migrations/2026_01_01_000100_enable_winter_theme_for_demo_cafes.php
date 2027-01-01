<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tenants', 'winter_theme_enabled')) {
            DB::table('tenants')
                ->whereIn('slug', ['cafe', 'cafe-1', 'verve-roasters'])
                ->update([
                    'winter_theme_enabled' => true,
                    'winter_starts_at' => null,
                    'winter_ends_at' => null,
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'winter_theme_enabled')) {
            DB::table('tenants')
                ->whereIn('slug', ['cafe', 'cafe-1', 'verve-roasters'])
                ->update(['winter_theme_enabled' => false]);
        }
    }
};
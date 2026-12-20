<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('archived_at');
            }
            if (! Schema::hasColumn('tenants', 'hotel_gallery')) {
                $table->json('hotel_gallery')->nullable()->after('cover_image_url');
            }
        });

        Schema::table('branches', function (Blueprint $table) {
            if (! Schema::hasColumn('branches', 'image_url')) {
                $table->string('image_url', 500)->nullable()->after('closing_hours');
            }
        });

        Schema::table('menu_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('menu_categories', 'image_url')) {
                $table->string('image_url', 500)->nullable()->after('description');
            }
        });

        Schema::table('menu_items', function (Blueprint $table) {
            if (! Schema::hasColumn('menu_items', 'variations')) {
                $table->json('variations')->nullable()->after('diet_type');
            }
        });

        Schema::table('loyalty_programs', function (Blueprint $table) {
            if (! Schema::hasColumn('loyalty_programs', 'artwork_url')) {
                $table->string('artwork_url', 500)->nullable()->after('card_theme');
            }
        });

        Schema::table('business_offers', function (Blueprint $table) {
            if (! Schema::hasColumn('business_offers', 'image_url')) {
                $table->string('image_url', 500)->nullable()->after('badge_text');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_offers', function (Blueprint $table) {
            if (Schema::hasColumn('business_offers', 'image_url')) {
                $table->dropColumn('image_url');
            }
        });

        Schema::table('loyalty_programs', function (Blueprint $table) {
            if (Schema::hasColumn('loyalty_programs', 'artwork_url')) {
                $table->dropColumn('artwork_url');
            }
        });

        Schema::table('menu_items', function (Blueprint $table) {
            if (Schema::hasColumn('menu_items', 'variations')) {
                $table->dropColumn('variations');
            }
        });

        Schema::table('menu_categories', function (Blueprint $table) {
            if (Schema::hasColumn('menu_categories', 'image_url')) {
                $table->dropColumn('image_url');
            }
        });

        Schema::table('branches', function (Blueprint $table) {
            if (Schema::hasColumn('branches', 'image_url')) {
                $table->dropColumn('image_url');
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'hotel_gallery')) {
                $table->dropColumn('hotel_gallery');
            }
            if (Schema::hasColumn('tenants', 'idempotency_key')) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            }
        });
    }
};

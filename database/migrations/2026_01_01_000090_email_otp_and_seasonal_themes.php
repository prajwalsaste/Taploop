<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            if (! Schema::hasColumn('otp_codes', 'email')) {
                $table->string('email', 191)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('otp_codes', 'channel')) {
                $table->string('channel', 20)->default('sms')->after('purpose');
            }
        });

        // Allow passwordless email OTP records to store email without phone
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE otp_codes MODIFY phone VARCHAR(40) NULL');
        } else {
            Schema::table('otp_codes', function (Blueprint $table) {
                $table->string('phone', 40)->nullable()->change();
            });
        }

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->index(['email', 'purpose', 'verified_at'], 'otp_email_purpose_verified_idx');
        });

        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'winter_theme_enabled')) {
                $table->boolean('winter_theme_enabled')->default(false)->after('is_published');
            }
            if (! Schema::hasColumn('tenants', 'winter_starts_at')) {
                $table->date('winter_starts_at')->nullable()->after('winter_theme_enabled');
            }
            if (! Schema::hasColumn('tenants', 'winter_ends_at')) {
                $table->date('winter_ends_at')->nullable()->after('winter_starts_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('tenants', 'winter_ends_at') ? 'winter_ends_at' : null,
                Schema::hasColumn('tenants', 'winter_starts_at') ? 'winter_starts_at' : null,
                Schema::hasColumn('tenants', 'winter_theme_enabled') ? 'winter_theme_enabled' : null,
            ]));
            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->dropIndex('otp_email_purpose_verified_idx');
            $dropCols = array_values(array_filter([
                Schema::hasColumn('otp_codes', 'channel') ? 'channel' : null,
                Schema::hasColumn('otp_codes', 'email') ? 'email' : null,
            ]));
            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};

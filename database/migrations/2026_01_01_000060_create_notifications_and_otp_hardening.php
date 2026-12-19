<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('otp_codes', function (Blueprint $table) {
            if (! Schema::hasColumn('otp_codes', 'tenant_id')) {
                $table->foreignId('tenant_id')->nullable()->after('id')->index();
            }
            if (! Schema::hasColumn('otp_codes', 'resend_count')) {
                $table->unsignedTinyInteger('resend_count')->default(0)->after('attempts');
            }
            if (! Schema::hasColumn('otp_codes', 'last_sent_at')) {
                $table->timestamp('last_sent_at')->nullable()->after('resend_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            if (Schema::hasColumn('otp_codes', 'last_sent_at')) {
                $table->dropColumn('last_sent_at');
            }
            if (Schema::hasColumn('otp_codes', 'resend_count')) {
                $table->dropColumn('resend_count');
            }
            if (Schema::hasColumn('otp_codes', 'tenant_id')) {
                $table->dropColumn('tenant_id');
            }
        });

        Schema::dropIfExists('notifications');
    }
};

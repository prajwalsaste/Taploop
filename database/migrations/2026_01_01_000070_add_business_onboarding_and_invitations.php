<?php

use App\Services\PlanFeatureService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'address')) {
                $table->string('address', 255)->nullable()->after('support_phone');
                $table->string('city', 100)->nullable()->after('address');
                $table->string('state', 100)->nullable()->after('city');
                $table->string('pin_code', 12)->nullable()->after('state');
            }
            if (! Schema::hasColumn('tenants', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('published_at')->index();
            }
        });

        Schema::table('branches', function (Blueprint $table) {
            if (! Schema::hasColumn('branches', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
                $table->string('pin_code', 12)->nullable()->after('state');
                $table->string('opening_hours', 60)->nullable()->after('phone');
                $table->string('closing_hours', 60)->nullable()->after('opening_hours');
            }
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_subscriptions', 'is_complimentary')) {
                $table->boolean('is_complimentary')->default(false)->after('auto_renew');
            }
        });

        if (! Schema::hasTable('owner_invitations')) {
            Schema::create('owner_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email', 191)->index();
                $table->string('token_hash', 64)->unique();
                $table->string('sent_via', 30)->default('manual_link');
                $table->timestamp('expires_at')->index();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'user_id'], 'oi_tenant_user_idx');
            });
        }

        // Ensure fresh production databases have dynamic commercial subscription plans available.
        PlanFeatureService::ensureDefaultPlans();
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_invitations');

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_subscriptions', 'is_complimentary')) {
                $table->dropColumn('is_complimentary');
            }
        });

        Schema::table('branches', function (Blueprint $table) {
            foreach (['closing_hours', 'opening_hours', 'pin_code', 'state'] as $col) {
                if (Schema::hasColumn('branches', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            foreach (['archived_at', 'pin_code', 'state', 'city', 'address'] as $col) {
                if (Schema::hasColumn('tenants', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->json('industry_config')->nullable()->after('experience_config');
            $table->json('draft_experience_config')->nullable()->after('industry_config');
            $table->json('previous_published_config')->nullable()->after('draft_experience_config');
            $table->unsignedSmallInteger('retention_days')->default(365)->after('previous_published_config');
        });

        Schema::table('loyalty_programs', function (Blueprint $table) {
            $table->string('program_type', 30)->default('visit_stamps')->after('name');
            $table->unsignedSmallInteger('points_per_100_inr')->default(10)->after('min_spend_cents');
            $table->unsignedInteger('reward_points_cost')->nullable()->after('points_per_100_inr');
            $table->string('reward_conditions', 300)->nullable()->after('reward_description');
            $table->timestamp('valid_from')->nullable()->after('max_stamps_per_day');
            $table->timestamp('valid_until')->nullable()->after('valid_from');
            $table->unsignedInteger('version')->default(1)->after('valid_until');
        });

        Schema::table('customer_cards', function (Blueprint $table) {
            $table->char('public_uuid', 36)->nullable()->unique()->after('id');
            $table->unsignedInteger('points_balance')->default(0)->after('lifetime_stamps');
            $table->unsignedTinyInteger('locked_stamps_required')->nullable()->after('points_balance');

            $table->index(['tenant_id', 'last_stamped_at'], 'cc_tenant_last_stamped_idx');
            $table->index(['tenant_id', 'lifetime_stamps'], 'cc_tenant_lifetime_idx');
        });

        Schema::table('reward_vouchers', function (Blueprint $table) {
            $table->index(['tenant_id', 'status', 'redeemed_at'], 'rv_tenant_status_redeemed_idx');
        });

        Schema::table('stamp_transactions', function (Blueprint $table) {
            $table->integer('points_delta')->default(0)->after('stamps_delta');
            $table->unsignedInteger('points_balance_after')->default(0)->after('balance_after');
            $table->unsignedInteger('program_version')->default(1)->after('points_balance_after');

            $table->index(['tenant_id', 'branch_id', 'created_at'], 'st_tenant_branch_created_idx');
            $table->index(['tenant_id', 'type', 'created_at'], 'st_tenant_type_created_idx');
        });

        Schema::create('hotel_stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('room_number', 30);
            $table->string('guest_name', 160);
            $table->string('guest_phone', 40)->nullable();
            $table->string('stay_access_code', 24);
            $table->string('stay_token', 64)->unique();
            $table->timestamp('check_in_at');
            $table->timestamp('check_out_at');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->index(['tenant_id', 'room_number', 'status'], 'hs_tenant_room_status_idx');
        });

        Schema::create('hotel_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('hotel_stay_id')->constrained('hotel_stays')->cascadeOnDelete();
            $table->foreignId('qr_code_id')->nullable()->constrained('qr_codes')->nullOnDelete();
            $table->string('room_number', 30);
            $table->string('request_type', 30);
            $table->string('title', 160);
            $table->text('details')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at'], 'hr_tenant_status_created_idx');
        });

        Schema::create('menu_engagement_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->string('event_type', 30)->default('menu_view');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'created_at'], 'mee_tenant_created_idx');
        });

        Schema::create('campaign_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('title', 160);
            $table->string('subject', 180)->nullable();
            $table->text('body_template');
            $table->string('target_segment', 40)->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'type']);
        });

        Schema::create('consent_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('channel', 40)->default('marketing');
            $table->string('action', 20);
            $table->string('source', 80)->default('web');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('request_type', 30);
            $table->string('status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('razorpay_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 120)->unique();
            $table->string('event_type', 80);
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->json('payload');
            $table->string('status', 30)->default('processed');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_events');
        Schema::dropIfExists('privacy_requests');
        Schema::dropIfExists('consent_logs');
        Schema::dropIfExists('campaign_templates');
        Schema::dropIfExists('menu_engagement_events');
        Schema::dropIfExists('hotel_requests');
        Schema::dropIfExists('hotel_stays');

        Schema::table('stamp_transactions', function (Blueprint $table) {
            $table->dropIndex('st_tenant_branch_created_idx');
            $table->dropIndex('st_tenant_type_created_idx');
            $table->dropColumn(['points_delta', 'points_balance_after', 'program_version']);
        });

        Schema::table('reward_vouchers', function (Blueprint $table) {
            $table->dropIndex('rv_tenant_status_redeemed_idx');
        });

        Schema::table('customer_cards', function (Blueprint $table) {
            $table->dropIndex('cc_tenant_last_stamped_idx');
            $table->dropIndex('cc_tenant_lifetime_idx');
            $table->dropUnique(['public_uuid']);
            $table->dropColumn(['public_uuid', 'points_balance', 'locked_stamps_required']);
        });

        Schema::table('loyalty_programs', function (Blueprint $table) {
            $table->dropColumn(['program_type', 'points_per_100_inr', 'reward_points_cost', 'reward_conditions', 'valid_from', 'valid_until', 'version']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['industry_config', 'draft_experience_config', 'previous_published_config', 'retention_days']);
        });
    }
};

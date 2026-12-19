<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('tagline', 200)->nullable();
            $table->unsignedInteger('monthly_price_inr')->default(0);
            $table->unsignedInteger('yearly_price_inr')->default(0);
            $table->unsignedTinyInteger('trial_days')->default(14);
            $table->unsignedInteger('max_branches')->default(1);
            $table->unsignedInteger('max_staff')->default(3);
            $table->json('features');
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->string('status', 30)->default('trial')->index();
            $table->unsignedInteger('amount_inr')->default(0);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->string('payment_gateway', 40)->nullable();
            $table->string('gateway_reference', 120)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true)->after('status')->index();
            $table->boolean('is_published')->default(true)->after('is_approved');
            $table->text('description')->nullable()->after('tagline');
            $table->string('google_review_url', 500)->nullable()->after('support_phone');
            $table->string('wifi_ssid', 100)->nullable()->after('google_review_url');
            $table->string('wifi_password', 100)->nullable()->after('wifi_ssid');
            $table->string('wifi_security', 30)->default('WPA2')->after('wifi_password');
            $table->string('wifi_note', 255)->nullable()->after('wifi_security');
            $table->json('social_links')->nullable()->after('wifi_note');
            $table->json('experience_config')->nullable()->after('social_links');
            $table->timestamp('published_at')->nullable()->after('onboarding_completed_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('mobile_verified_at')->nullable()->after('email_verified_at');
            $table->date('birthday')->nullable()->after('phone');
            $table->boolean('marketing_consent')->default(false)->after('birthday');
            $table->timestamp('marketing_consent_at')->nullable()->after('marketing_consent');
            $table->index('phone');
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 40)->index();
            $table->string('purpose', 30)->default('login');
            $table->string('code_hash');
            $table->string('provider', 30)->default('log_dev');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('qr_codes', function (Blueprint $table) {
            $table->string('tag_type', 20)->default('qr')->after('type');
            $table->string('location_label', 120)->nullable()->after('label');
            $table->string('tag_uid', 64)->nullable()->unique()->after('token');
            $table->string('batch_code', 64)->nullable()->after('tag_uid');
            $table->string('inventory_status', 30)->default('assigned')->after('batch_code');
        });

        Schema::create('tag_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('qr_code_id')->constrained('qr_codes')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('tag_type', 20)->default('qr');
            $table->string('visitor_ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'sort_order']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained('menu_categories')->cascadeOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->decimal('price_inr', 10, 2);
            $table->string('image_url', 500)->nullable();
            $table->string('diet_type', 20)->default('veg');
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_available']);
        });

        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 40)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 30)->default('new')->index();
            $table->text('staff_reply')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('business_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('description', 300)->nullable();
            $table->string('badge_text', 40)->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('contact_requests', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('contact');
            $table->string('name', 160);
            $table->string('email', 191);
            $table->string('phone', 40)->nullable();
            $table->string('business_name', 160)->nullable();
            $table->string('category', 60)->nullable();
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 180);
            $table->text('message');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('open')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('group', 40)->default('general');
            $table->timestamps();
        });

        Schema::table('stamp_transactions', function (Blueprint $table) {
            $table->string('purchase_reference', 80)->nullable()->after('note');
            $table->decimal('purchase_amount_inr', 10, 2)->nullable()->after('purchase_amount_cents');
            $table->unique(['tenant_id', 'purchase_reference'], 'stamp_tx_tenant_purchase_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stamp_transactions', function (Blueprint $table) {
            $table->dropUnique('stamp_tx_tenant_purchase_ref_unique');
            $table->dropColumn(['purchase_reference', 'purchase_amount_inr']);
        });

        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('contact_requests');
        Schema::dropIfExists('business_offers');
        Schema::dropIfExists('feedbacks');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('tag_visits');

        Schema::table('qr_codes', function (Blueprint $table) {
            $table->dropUnique(['tag_uid']);
            $table->dropColumn(['tag_type', 'location_label', 'tag_uid', 'batch_code', 'inventory_status']);
        });

        Schema::dropIfExists('otp_codes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['mobile_verified_at', 'birthday', 'marketing_consent', 'marketing_consent_at']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'is_approved',
                'is_published',
                'description',
                'google_review_url',
                'wifi_ssid',
                'wifi_password',
                'wifi_security',
                'wifi_note',
                'social_links',
                'experience_config',
                'published_at',
            ]);
        });

        Schema::dropIfExists('tenant_subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};

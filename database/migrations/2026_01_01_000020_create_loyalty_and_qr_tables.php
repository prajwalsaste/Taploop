<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('reward_title', 160);
            $table->string('reward_description', 255)->nullable();
            $table->unsignedTinyInteger('stamps_required')->default(8);
            $table->string('card_theme', 30)->default('obsidian');
            $table->string('stamp_icon', 30)->default('coffee');
            $table->unsignedInteger('min_spend_cents')->default(0);
            $table->unsignedTinyInteger('max_stamps_per_day')->default(5);
            $table->string('enrollment_qr_token', 64)->unique();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('loyalty_program_id')->nullable()->constrained('loyalty_programs')->nullOnDelete();
            $table->string('label', 160);
            $table->string('type', 30)->default('enrollment');
            $table->string('token', 64)->unique();
            $table->unsignedInteger('scan_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('customer_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('loyalty_program_id')->constrained('loyalty_programs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('card_code', 32)->unique();
            $table->string('qr_token', 64)->unique();
            $table->unsignedInteger('current_stamps')->default(0);
            $table->unsignedInteger('lifetime_stamps')->default(0);
            $table->unsignedInteger('rewards_earned')->default(0);
            $table->unsignedInteger('rewards_redeemed')->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamp('last_stamped_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'loyalty_program_id', 'user_id'], 'customer_cards_tenant_program_user_unique');
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('reward_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_card_id')->constrained('customer_cards')->cascadeOnDelete();
            $table->foreignId('loyalty_program_id')->constrained('loyalty_programs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('voucher_code', 32)->unique();
            $table->string('qr_token', 64)->unique();
            $table->string('reward_title', 160);
            $table->string('status', 30)->default('available')->index();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('redeemed_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['customer_card_id', 'status']);
        });

        Schema::create('stamp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_card_id')->constrained('customer_cards')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('staff_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reward_voucher_id')->nullable()->constrained('reward_vouchers')->nullOnDelete();
            $table->string('type', 30)->default('stamp_earned');
            $table->integer('stamps_delta');
            $table->unsignedInteger('balance_after');
            $table->unsignedInteger('purchase_amount_cents')->nullable();
            $table->string('note', 255)->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['customer_card_id', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('entity_type', 80)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('description', 255);
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('stamp_transactions');
        Schema::dropIfExists('reward_vouchers');
        Schema::dropIfExists('customer_cards');
        Schema::dropIfExists('qr_codes');
        Schema::dropIfExists('loyalty_programs');
    }
};

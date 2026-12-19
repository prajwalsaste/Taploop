<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'gstin')) {
                $table->string('gstin', 20)->nullable()->after('support_phone');
                $table->string('billing_legal_name', 180)->nullable()->after('gstin');
                $table->string('billing_address', 255)->nullable()->after('billing_legal_name');
                $table->string('billing_state', 80)->nullable()->default('Maharashtra')->after('billing_address');
                $table->string('default_locale', 10)->default('en')->after('billing_state');
            }
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_subscriptions', 'invoice_number')) {
                $table->string('invoice_number', 40)->nullable()->after('gateway_reference');
                $table->string('sac_code', 16)->default('998314')->after('invoice_number');
                $table->decimal('taxable_amount_inr', 10, 2)->default(0)->after('sac_code');
                $table->decimal('cgst_inr', 10, 2)->default(0)->after('taxable_amount_inr');
                $table->decimal('sgst_inr', 10, 2)->default(0)->after('cgst_inr');
                $table->decimal('igst_inr', 10, 2)->default(0)->after('sgst_inr');
                $table->decimal('total_gst_inr', 10, 2)->default(0)->after('igst_inr');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $cols = ['invoice_number', 'sac_code', 'taxable_amount_inr', 'cgst_inr', 'sgst_inr', 'igst_inr', 'total_gst_inr'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('tenant_subscriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            $cols = ['gstin', 'billing_legal_name', 'billing_address', 'billing_state', 'default_locale'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('tenants', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};


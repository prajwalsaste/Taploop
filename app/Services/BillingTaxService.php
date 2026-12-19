<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSubscription;

class BillingTaxService
{
    public const SAC_SAAS = '998314';

    public const GST_RATE_PERCENT = 18;

    /**
     * Calculate INR GST breakdown (inclusive or additive based on SaaS billing policy).
     * Assumes TapLoop supplier state is Maharashtra unless configured otherwise.
     *
     * @return array{sac_code: string, taxable_amount_inr: float, cgst_inr: float, sgst_inr: float, igst_inr: float, total_gst_inr: float, total_inr: float, supply_type: string}
     */
    public function calculateForSubscription(Tenant $tenant, float $planAmountInr): array
    {
        $supplierState = strtolower(trim((string) config('taploop.gst.supplier_state', 'Maharashtra')));
        $customerState = strtolower(trim((string) ($tenant->billing_state ?: $supplierState)));
        $isIntraState = $customerState === $supplierState;

        $total = round($planAmountInr, 2);
        $taxable = round($total / (1 + (self::GST_RATE_PERCENT / 100)), 2);
        $totalGst = round($total - $taxable, 2);

        if ($isIntraState) {
            $cgst = round($totalGst / 2, 2);
            $sgst = round($totalGst - $cgst, 2);
            $igst = 0.0;
        } else {
            $cgst = 0.0;
            $sgst = 0.0;
            $igst = $totalGst;
        }

        return [
            'sac_code' => self::SAC_SAAS,
            'taxable_amount_inr' => $taxable,
            'cgst_inr' => $cgst,
            'sgst_inr' => $sgst,
            'igst_inr' => $igst,
            'total_gst_inr' => $totalGst,
            'total_inr' => $total,
            'supply_type' => $isIntraState ? 'Intra-State (CGST 9% + SGST 9%)' : 'Inter-State (IGST 18%)',
        ];
    }

    public function generateInvoiceNumber(TenantSubscription $sub): string
    {
        $fy = now()->month >= 4
            ? now()->format('y') . '-' . now()->addYear()->format('y')
            : now()->subYear()->format('y') . '-' . now()->format('y');

        return sprintf('TL/%s/%05d', $fy, $sub->id);
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'monthly_price_inr',
        'yearly_price_inr',
        'trial_days',
        'max_branches',
        'max_staff',
        'features',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price_inr' => 'integer',
            'yearly_price_inr' => 'integer',
            'trial_days' => 'integer',
            'max_branches' => 'integer',
            'max_staff' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function hasFeature(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    public function featureLabels(): array
    {
        return [
            'digital_page' => 'Digital Business Page',
            'qr_tags' => 'NFC & QR Tags',
            'digital_menu' => 'View-Only Digital Menu',
            'customer_games' => 'Customer Mini Games',
            'winter_theme' => 'Winter Wonderland Theme',
            'reviews_feedback' => 'Reviews & Private Feedback',
            'digital_loyalty' => 'Digital Loyalty Cards',
            'customer_crm' => 'Customer CRM & Exports',
            'staff_access' => 'Staff QR Scanner Access',
            'advanced_analytics' => 'Advanced Retention Analytics',
            'future_automation' => 'Wallet & Automation Hooks',
        ];
    }
}

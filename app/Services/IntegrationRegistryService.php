<?php

namespace App\Services;

class IntegrationRegistryService
{
    public function listAll(): array
    {
        $defs = config('taploop.integrations', []);

        return [
            [
                'key' => 'email_otp',
                'name' => $defs['email_otp']['name'] ?? 'Transactional Email OTP',
                'category' => 'Email & Verification',
                'description' => 'Send 6-digit passwordless customer loyalty OTPs via HTTPS API (Resend) or Laravel SMTP.',
                'configured' => (bool) (
                    ! empty(config('taploop.otp.resend.api_key'))
                    || (! empty(config('taploop.otp.https_api.url')) && ! empty(config('taploop.otp.https_api.api_key')))
                    || in_array(config('mail.default'), ['smtp', 'ses', 'postmark', 'resend', 'failover'], true)
                ),
                'required_env' => ['RESEND_API_KEY', 'MAIL_FROM_ADDRESS', 'MAIL_MAILER'],
                'contract' => 'App\\Services\\OtpService',
            ],
            [
                'key' => 'apple_wallet',
                'name' => $defs['apple_wallet']['name'] ?? 'Apple Wallet',
                'category' => 'Mobile Wallets',
                'description' => 'Issue signed .pkpass loyalty cards to iOS Apple Wallet with push updates.',
                'configured' => (bool) ($defs['apple_wallet']['enabled'] && $defs['apple_wallet']['pass_type_id'] && $defs['apple_wallet']['team_id']),
                'required_env' => ['APPLE_WALLET_ENABLED', 'APPLE_WALLET_PASS_TYPE_ID', 'APPLE_WALLET_TEAM_ID'],
                'contract' => 'App\\Contracts\\WalletPassProviderInterface',
            ],
            [
                'key' => 'google_wallet',
                'name' => $defs['google_wallet']['name'] ?? 'Google Wallet',
                'category' => 'Mobile Wallets',
                'description' => 'Save TapLoop digital stamp passes directly into Android Google Wallet.',
                'configured' => (bool) ($defs['google_wallet']['enabled'] && $defs['google_wallet']['issuer_id']),
                'required_env' => ['GOOGLE_WALLET_ENABLED', 'GOOGLE_WALLET_ISSUER_ID'],
                'contract' => 'App\\Contracts\\WalletPassProviderInterface',
            ],
            [
                'key' => 'apple_app_clips',
                'name' => $defs['apple_app_clips']['name'] ?? 'Apple App Clips',
                'category' => 'NFC Instant Launch',
                'description' => 'Trigger lightweight iOS App Clip cards upon physical NFC tag tap.',
                'configured' => (bool) ($defs['apple_app_clips']['enabled'] && $defs['apple_app_clips']['bundle_id']),
                'required_env' => ['APPLE_APP_CLIPS_ENABLED', 'APPLE_APP_CLIPS_BUNDLE_ID'],
                'contract' => 'Universal Links (.well-known/apple-app-site-association)',
            ],
            [
                'key' => 'razorpay',
                'name' => $defs['razorpay']['name'] ?? 'Razorpay Billing',
                'category' => 'Payments',
                'description' => 'Automate INR monthly/yearly SaaS subscription invoices and UPI auto-pay.',
                'configured' => (bool) ($defs['razorpay']['enabled'] && $defs['razorpay']['key_id']),
                'required_env' => ['RAZORPAY_ENABLED', 'RAZORPAY_KEY_ID'],
                'contract' => 'App\\Contracts\\PaymentGatewayInterface',
            ],
        ];
    }
}

<?php

namespace App\Services;

class IntegrationRegistryService
{
    public function listAll(): array
    {
        $defs = config('taploop.integrations', []);

        return [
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
                'key' => 'whatsapp',
                'name' => $defs['whatsapp']['name'] ?? 'WhatsApp Business API',
                'category' => 'Messaging & OTP',
                'description' => 'Send verified OTP logins, reward unlock alerts, and birthday perks on WhatsApp.',
                'configured' => (bool) (($defs['whatsapp']['enabled'] ?? false) && ($defs['whatsapp']['phone_number_id'] ?? null)),
                'required_env' => ['WHATSAPP_ENABLED', 'WHATSAPP_PHONE_NUMBER_ID'],
                'contract' => 'App\\Contracts\\MessagingGatewayInterface',
            ],
            [
                'key' => 'sms',
                'name' => $defs['sms']['name'] ?? 'Indian DLT SMS OTP Gateway (MSG91)',
                'category' => 'Messaging & OTP',
                'description' => 'Dispatch DLT-compliant SMS OTPs to +91 Indian mobile numbers via MSG91.',
                'configured' => (bool) (config('taploop.otp.msg91.auth_key') && config('taploop.otp.msg91.template_id')),
                'required_env' => ['OTP_PROVIDER', 'MSG91_AUTH_KEY', 'MSG91_TEMPLATE_ID'],
                'contract' => 'App\\Contracts\\OtpProviderInterface',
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
            [
                'key' => 'pos',
                'name' => $defs['pos']['name'] ?? 'POS Connectors',
                'category' => 'Point of Sale',
                'description' => 'Sync itemized receipts and auto-match purchase references from retail POS systems.',
                'configured' => (bool) ($defs['pos']['enabled'] && $defs['pos']['webhook_secret']),
                'required_env' => ['POS_CONNECTOR_ENABLED', 'POS_WEBHOOK_SECRET'],
                'contract' => 'App\\Contracts\\PosConnectorInterface',
            ],
        ];
    }
}

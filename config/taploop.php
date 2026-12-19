<?php

return [
    'media_disk' => env('TAPLOOP_MEDIA_DISK', env('MEDIA_DISK', 'public')),

    'otp' => [
        'provider' => env('OTP_PROVIDER', env('TAPLOOP_OTP_PROVIDER', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? 'dev' : 'msg91')),
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'daily_phone_limit' => (int) env('OTP_DAILY_PHONE_LIMIT', 8),
        'ip_hourly_limit' => (int) env('OTP_IP_HOURLY_LIMIT', 15),
        'tenant_daily_limit' => (int) env('OTP_TENANT_DAILY_LIMIT', 200),
        'dev_expose_code' => in_array(env('APP_ENV'), ['local', 'testing'], true) && filter_var(env('TAPLOOP_OTP_DEV_EXPOSE', true), FILTER_VALIDATE_BOOLEAN),
        'msg91' => [
            'auth_key' => env('MSG91_AUTH_KEY', env('TAPLOOP_SMS_API_KEY')),
            'template_id' => env('MSG91_TEMPLATE_ID', env('TAPLOOP_SMS_TEMPLATE_ID')),
            'sender_id' => env('MSG91_SENDER_ID', env('TAPLOOP_SMS_SENDER_ID')),
            'otp_length' => (int) env('MSG91_OTP_LENGTH', 6),
            'otp_expiry_minutes' => (int) env('MSG91_OTP_EXPIRY_MINUTES', 5),
            'base_url' => rtrim((string) env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'), '/'),
            'use_provider_verify' => filter_var(env('MSG91_USE_PROVIDER_VERIFY', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    'demo_emails' => [
        'admin@taploop.app',
        'maya@ververoasters.com',
        'liam@ververoasters.com',
        'elena@ververoasters.com',
        'nadia@lumensalon.com',
        'devon@lumensalon.com',
        'kenji@kikomatcha.com',
        'priya@azuregrand.com',
        'chloe@example.com',
        'marcus@example.com',
    ],
    'demo_stay_codes' => [
        'STAY-304K',
    ],

    'integrations' => [
        'apple_wallet' => [
            'name' => 'Apple Wallet (.pkpass)',
            'enabled' => (bool) env('APPLE_WALLET_ENABLED', false),
            'pass_type_id' => env('APPLE_WALLET_PASS_TYPE_ID'),
            'team_id' => env('APPLE_WALLET_TEAM_ID'),
        ],
        'google_wallet' => [
            'name' => 'Google Wallet Loyalty API',
            'enabled' => (bool) env('GOOGLE_WALLET_ENABLED', false),
            'issuer_id' => env('GOOGLE_WALLET_ISSUER_ID'),
        ],
        'apple_app_clips' => [
            'name' => 'Apple App Clips',
            'enabled' => (bool) env('APPLE_APP_CLIPS_ENABLED', false),
            'team_id' => env('APPLE_TEAM_ID'),
            'bundle_id' => env('APPLE_APP_CLIPS_BUNDLE_ID'),
            'app_bundle_id' => env('APPLE_APP_BUNDLE_ID'),
            'ios_app_id' => env('APPLE_IOS_APP_ID'),
            'display_card' => (bool) env('APPLE_APP_CLIPS_DISPLAY_CARD', true),
        ],
        'whatsapp' => [
            'name' => 'WhatsApp Business Cloud API',
            'enabled' => (bool) env('WHATSAPP_ENABLED', false),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        ],
        'sms' => [
            'name' => 'Indian DLT SMS OTP Gateway (MSG91)',
            'enabled' => (bool) env('TAPLOOP_SMS_ENABLED', false) || ((string) env('OTP_PROVIDER', env('TAPLOOP_OTP_PROVIDER', '')) === 'msg91' && ! empty(env('MSG91_AUTH_KEY'))),
            'endpoint' => env('MSG91_BASE_URL', env('TAPLOOP_SMS_ENDPOINT', 'https://control.msg91.com/api/v5')),
            'api_key' => env('MSG91_AUTH_KEY', env('TAPLOOP_SMS_API_KEY')),
            'sender_id' => env('MSG91_SENDER_ID', env('TAPLOOP_SMS_SENDER_ID', 'TAPLOP')),
            'template_id' => env('MSG91_TEMPLATE_ID', env('TAPLOOP_SMS_TEMPLATE_ID')),
        ],
        'razorpay' => [
            'name' => 'Razorpay Subscriptions & Billing',
            'enabled' => (bool) env('RAZORPAY_ENABLED', false),
            'key_id' => env('RAZORPAY_KEY_ID'),
            'key_secret' => env('RAZORPAY_KEY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        ],
        'pos' => [
            'name' => 'POS Webhook Connector (Petpooja / Square / Toast)',
            'enabled' => (bool) env('POS_CONNECTOR_ENABLED', false),
            'webhook_secret' => env('POS_WEBHOOK_SECRET'),
        ],
    ],

    'gst' => [
        'supplier_legal_name' => env('TAPLOOP_LEGAL_NAME', 'TapLoop Hospitality Technologies Pvt. Ltd.'),
        'supplier_gstin' => env('TAPLOOP_GSTIN', ''),
        'supplier_state' => env('TAPLOOP_SUPPLIER_STATE', 'Maharashtra'),
    ],

    'backups' => [
        'path' => env('TAPLOOP_BACKUP_PATH', storage_path('app/backups')),
        'retention_days' => (int) env('TAPLOOP_BACKUP_RETENTION_DAYS', 14),
    ],
];

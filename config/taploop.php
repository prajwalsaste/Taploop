<?php

return [
    'media_disk' => env('TAPLOOP_MEDIA_DISK', env('MEDIA_DISK', 'public')),

    'otp' => [
        // Transport priority for customer loyalty Email OTP: 'auto' (Resend/HTTPS API -> SMTP -> local dev/array), 'resend', 'https', 'smtp', 'dev'
        'transport' => env('OTP_EMAIL_TRANSPORT', env('TAPLOOP_EMAIL_OTP_TRANSPORT', 'auto')),
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'daily_email_limit' => (int) env('OTP_DAILY_EMAIL_LIMIT', 8),
        'ip_hourly_limit' => (int) env('OTP_IP_HOURLY_LIMIT', 15),
        'tenant_daily_limit' => (int) env('OTP_TENANT_DAILY_LIMIT', 200),
        'dev_expose_code' => in_array(env('APP_ENV'), ['local', 'testing'], true) && filter_var(env('TAPLOOP_OTP_DEV_EXPOSE', true), FILTER_VALIDATE_BOOLEAN),
        'resend' => [
            'api_key' => env('RESEND_API_KEY'),
            'endpoint' => rtrim((string) env('RESEND_API_ENDPOINT', 'https://api.resend.com'), '/'),
        ],
        'https_api' => [
            'url' => env('TAPLOOP_EMAIL_API_URL'),
            'api_key' => env('TAPLOOP_EMAIL_API_KEY'),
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
        'email_otp' => [
            'name' => 'Transactional Email OTP (HTTPS API / SMTP)',
            'enabled' => (bool) (
                ! empty(env('RESEND_API_KEY'))
                || ! empty(env('TAPLOOP_EMAIL_API_URL'))
                || in_array(env('MAIL_MAILER', 'log'), ['smtp', 'ses', 'postmark', 'resend', 'failover'], true)
            ),
        ],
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
        'razorpay' => [
            'name' => 'Razorpay Subscriptions & Billing',
            'enabled' => (bool) env('RAZORPAY_ENABLED', false),
            'key_id' => env('RAZORPAY_KEY_ID'),
            'key_secret' => env('RAZORPAY_KEY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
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

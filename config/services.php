<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Which gateway sends texts: 'semaphore' (default) or 'textbee' (an
    // Android phone running the textbee.dev app — see App\Services\SmsService).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'semaphore'),
    ],

    'textbee' => [
        'key' => env('TEXTBEE_API_KEY'),
        'url' => env('TEXTBEE_API_URL', 'https://api.textbee.dev/api/v1/gateway/send-sms'),
    ],

    'semaphore' => [
        'key' => env('SEMAPHORE_API_KEY'),
        // Only set once Semaphore has APPROVED the name. Left empty, texts go
        // out under Semaphore's default sender ("SEMAPHORE") — an unapproved
        // name makes Semaphore reject every message.
        'sender' => env('SEMAPHORE_SENDER_NAME'),
    ],

    'paymongo' => [
        'secret_key' => env('PAYMONGO_SECRET_KEY'),
        'public_key' => env('PAYMONGO_PUBLIC_KEY'),
        'webhook_secret' => env('PAYMONGO_WEBHOOK_SECRET'),
    ],

    // Where admin login (2FA) codes are emailed. When set, this overrides the
    // admin account's own email — needed because the seeded admin account's
    // address (admin@smartmarket.ph) isn't a real inbox and there's no UI to
    // change it. Set only in the hosting dashboard, never in the repo.
    'admin_2fa' => [
        'email' => env('ADMIN_2FA_EMAIL'),
        // Emergency sign-in code accepted on the 2FA page in place of the
        // emailed code (min. 12 characters, otherwise ignored). Set only in
        // the hosting dashboard, never in the repo.
        'recovery_code' => env('ADMIN_RECOVERY_CODE'),
    ],

    // Where r2:check-usage sends its "nearing the free tier" SMS/email.
    // Falls back to the admin user's own phone/email (see R2CheckUsageCommand)
    // when left unset, but an explicit value here doesn't break if that
    // account's contact details ever change.
    'alerts' => [
        'admin_phone' => env('ALERT_ADMIN_PHONE'),
        'admin_email' => env('ALERT_ADMIN_EMAIL'),
        // Overridable so tests don't need to write literal gigabytes of
        // fake file content to exercise threshold-crossing behavior.
        'r2_free_tier_bytes' => env('R2_FREE_TIER_BYTES', 10_000_000_000),
    ],

    // Flat estimate shown on the rider dashboard ("Estimated Earnings" stat)
    // — deliveredCount * this rate. There's no real payout/disbursement
    // system behind it; it's a display-only estimate for a rider to gauge
    // their own activity, not a payroll record.
    'rider_delivery_fee' => env('RIDER_DELIVERY_FEE', 50),

    // Flat-rate delivery fee charged to the BUYER on a delivery order
    // (never a pickup order) — see App\Support\DeliveryFeeCalculator.
    // "Local" means the seller and the buyer's chosen delivery municipality
    // match; anything else (including an unset seller municipality) is
    // "cross-town". This is a flat estimate, not a real distance/routing
    // calculation.
    'delivery_fee_local' => env('DELIVERY_FEE_LOCAL', 30),
    'delivery_fee_cross_town' => env('DELIVERY_FEE_CROSS_TOWN', 60),

    // Estimated arrival shown to the buyer once the seller confirms the
    // order (App\Support\OrderEta): "min-max" days after confirmation.
    // Same local/cross-town split as the delivery fee above.
    'eta_pickup_days' => env('ETA_PICKUP_DAYS', '1-2'),
    'eta_local_delivery_days' => env('ETA_LOCAL_DELIVERY_DAYS', '1-2'),
    'eta_cross_town_delivery_days' => env('ETA_CROSS_TOWN_DELIVERY_DAYS', '2-3'),

    // Shared secret for the POST /api/cron/run-scheduler endpoint — see
    // routes/api.php and app/Http/Controllers/Api/CronController.php.
    // Render's free plan has no built-in cron primitive, so an external
    // free scheduler (cron-job.org, UptimeRobot, etc.) hits this route on a
    // timer to actually fire Laravel's scheduler in production.
    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

];

<?php

return [

    // Email the user every time customer service replies (true), or only when they are not online in the chat (false).
    'support_email_always' => (bool) env('SERVORA_SUPPORT_EMAIL_ALWAYS', true),

    // Malaysian states and federal territories (used for registration, profiles and filters).
    'states' => [
        'Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka',
        'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Putrajaya',
        'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
    ],

    'days' => [
        'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu',
        'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun',
    ],

    // Highest starting price (RM) a provider may set per skill.
    // Providers whose licence is verified by an admin may charge more.
    'max_rate_unlicensed' => 100,
    'max_rate_licensed'   => 300,

    // Demo payments: Servora keeps this percentage of each completed job as commission.
    'commission_rate' => (float) env('SERVORA_COMMISSION_RATE', 10),

    // Demo wallet limits (RM).
    'wallet' => [
        'min_topup'    => 10,
        'max_topup'    => 2000,
        'min_withdraw' => 20,
    ],

    // Bank transfer top up (DuitNow): the user copies this account number, transfers, then uploads the payment proof.
    'bank_transfer' => [
        'name'   => 'DuitNow / bank transfer',
        'number' => '000000000000',
        'holder' => 'YOUR NAME HERE',   // check: must match the name of this account
    ],

    // E-wallet top up: the user scans this QR code, transfers, then uploads the payment proof for an admin to confirm.
    'ewallet' => [
        'name'   => "Touch 'n Go eWallet",
        'holder' => 'YOUR NAME HERE',
        'qr'     => 'images/tng-qr.jpg',   // file in the public folder
    ],

    // Chat safety checker. Rules always work. The AI check turns on when ANTHROPIC_API_KEY is set in .env.
    'guard' => [
        'enabled'    => (bool) env('SERVORA_GUARD_ENABLED', true),
        'ai_key'     => env('ANTHROPIC_API_KEY'),
        'ai_model'   => env('SERVORA_AI_MODEL', 'claude-haiku-5-5'),
        'ai_timeout' => (int) env('SERVORA_GUARD_TIMEOUT', 25),
        'notify_email' => (bool) env('SERVORA_GUARD_EMAIL', true), // email admins on HIGH risk
    ],

    // AI used by the "What is really wrong?" problem finder. Claude or DeepSeek.
    'ai' => [
        'provider'         => env('AI_PROVIDER', 'claude'),
        'timeout'          => (int) env('SERVORA_AI_TIMEOUT', 15),
        'diagnose_enabled' => (bool) env('SERVORA_DIAGNOSE_ENABLED', true),
        'features'         => [
            'diagnose' => env('SERVORA_DIAGNOSE_PROVIDER', env('AI_PROVIDER', 'claude')),
        ],
        'claude' => [
            'key'   => env('ANTHROPIC_API_KEY'),
            'model' => env('SERVORA_AI_MODEL', 'claude-haiku-5-5'),
            'url'   => 'https://api.anthropic.com/v1/messages',
        ],
        'deepseek' => [
            'key'   => env('DEEPSEEK_API_KEY'),
            'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
            'url'   => 'https://api.deepseek.com/chat/completions',
        ],
    ],

    // Banks shown in the withdrawal bank-details form.
    'banks' => [
        'Maybank', 'CIMB Bank', 'Public Bank', 'RHB Bank', 'Hong Leong Bank', 'AmBank',
        'Bank Islam', 'Bank Rakyat', 'BSN', 'Affin Bank', 'Alliance Bank',
        'OCBC Bank', 'UOB', 'HSBC', 'Standard Chartered', 'GXBank',
    ],

    // Values the chat page needs to connect to Laravel Reverb (real-time).
    // If REVERB_APP_KEY is empty the chat falls back to polling every 3 seconds.
    'reverb' => [
        'key'    => env('REVERB_APP_KEY'),
        'port'   => env('REVERB_PORT', 8080),
        'scheme' => env('REVERB_SCHEME', 'http'),
    ],
];

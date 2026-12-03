<?php

return [
    /*
     * A pair is proposed when its combined score reaches this value (0..1).
     */
    'threshold' => (float) env('DUPLICATES_THRESHOLD', 0.80),

    /*
     * Fuzzy name similarity (company or contact) below this value contributes nothing.
     */
    'name_threshold' => (float) env('DUPLICATES_NAME_THRESHOLD', 0.85),

    /*
     * Evidence weights. Signals combine as 1 - product(1 - weight), so each
     * extra signal raises the score without ever exceeding 1.
     */
    'weights' => [
        'phone' => 0.90,
        'email' => 0.90,
        'domain' => 0.45,
        'company_cap' => 0.95,
        'contact_name' => 0.40,
    ],

    /*
     * Phones shorter than this many national digits are ignored.
     */
    'min_phone_digits' => 8,

    /*
     * Country calling code treated as the home market when a number is written
     * without a prefix. Egypt by default.
     */
    'home_country_code' => '20',

    /*
     * Mail providers shared by many unrelated people. A shared domain from this
     * list is never evidence on its own.
     */
    'free_mail_domains' => [
        'gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.co.uk', 'ymail.com', 'hotmail.com',
        'hotmail.co.uk', 'outlook.com', 'live.com', 'msn.com', 'icloud.com', 'me.com', 'mac.com',
        'aol.com', 'proton.me', 'protonmail.com', 'gmx.com', 'gmx.net', 'mail.com', 'yandex.com',
        'zoho.com', 'inbox.com', 'qq.com', '163.com',
    ],
];

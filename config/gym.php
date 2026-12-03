<?php

// Gym-wide business settings. Read through config() so they survive config:cache.
return [
    // The gym's local timezone. Used to decide the business date ("today") for
    // memberships. Stored timestamps stay in the app timezone (UTC).
    'timezone' => env('GYM_TIMEZONE', 'America/Jamaica'),

    'currency' => 'JMD',

    // Payment methods offered when recording a payment (key => label).
    'payment_methods' => [
        'cash' => 'Cash',
        'card' => 'Card',
        'bank_transfer' => 'Bank transfer',
        'other' => 'Other',
    ],

    // Expiry warning used for legacy memberships, which have no plan.
    'legacy_expiry_warning_days' => 7,

    // Membership report (R51): a membership counts as renewed when the client's
    // next membership starts no more than this many days after it ends.
    'renewal_grace_days' => 14,
];

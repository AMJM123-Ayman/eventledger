<?php

return [

    // Standard UAE VAT rate, in percent. Kept in config so a rate change is not a code change.
    'vat_rate' => env('LEDGER_VAT_RATE', '5.00'),

    'currency' => 'AED',

    'invoice_prefix' => env('LEDGER_INVOICE_PREFIX', 'INV'),

    // Days between issue date and due date when the user leaves it blank.
    'default_payment_terms_days' => (int) env('LEDGER_PAYMENT_TERMS_DAYS', 14),

    'company' => [
        'name' => env('LEDGER_COMPANY_NAME', 'Demo Events LLC'),
        'address' => env('LEDGER_COMPANY_ADDRESS', 'Al Quoz, Dubai, UAE'),
        'trn' => env('LEDGER_COMPANY_TRN', '100000000000003'),
    ],

];

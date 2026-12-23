<?php

return [

    'currency' => env('BILLING_CURRENCY', 'MXN'),

    'invoice_due_days' => (int) env('BILLING_INVOICE_DUE_DAYS', 15),

    'prefixes' => [
        'order' => 'ORD',
        'quote' => 'COT',
        'invoice' => 'FAC',
        'receipt' => 'REC',
    ],

];

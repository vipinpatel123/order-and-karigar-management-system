<?php

return [
    'name' => env('COMPANY_NAME', 'JUST UDHARI JEWELLERS'),
    'short_code' => env('COMPANY_SHORT_CODE', 'JU'),
    'address' => env('COMPANY_ADDRESS', 'Sarafa Bazar, Bhopal, Madhya Pradesh'),
    'phone' => env('COMPANY_PHONE', '9876543210'),
    'gstin' => env('COMPANY_GSTIN', ''),
    'terms' => [
        'Goods once sold will not be taken back or exchanged.',
        'All disputes are subject to local jurisdiction only.',
        'Certified that the particulars given above are true and correct.',
        'This is a computer generated order receipt.',
    ],
    'declaration' => 'Subject to local jurisdiction only. E & O.E',
    'footer_note' => 'This is a computer generated receipt · Thank you for your order',
];

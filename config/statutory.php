<?php

/**
 * Wording that the statutory / treasury statements print. Office-specific values (names, phone, DDO, TAN, address) are read from
 * the Division settings and the office profile; these are only the defaults and the fixed government texts.
 */
return [
    'office_title' => 'SF Sabarkantha Forest Division',
    'signature' => ['Dy. Conservator of Forests', 'SF Division (N), S.K Himatnagar'],
    'recon_division_name' => 'SF Sabarkantha',
    'recon_division_no' => 'D-36',
    'resolution_ifms' => 'E-payment as per Finance Department, Gujarat State, Gandhinagar Resolution No.- FD/Exp/e-file/4/2023/0053/Z (Treasuries) Date- 25/03/2026',
    'resolution_cheque' => 'Cheque Payment as per Forest & Environment Department, Gujarat State, Gandhinagar Resolution No. PRCH/2009/2029/D.2 Dt.27/10/2015',
    // Gujarati letters (certificate, forwarding): used until the reconciliation address is saved in Division settings
    'letter_address_gu' => "નાયબ વન સંરક્ષકશ્રીની કચેરી
સામાજિક વનીકરણ વિભાગ (ઉ) સા.કાં-હિંમતનગર
૨૦૩, બહુમાળી ભવન
સાબરકાંઠા-હિંમતનગર",
    'letter_office_gu' => 'સામાજિક વનીકરણ વિભાગ (ઉ) સા.કાં-હિંમતનગર',
    // treasury head codes printed under the recovery statements
    'heads' => [
        'tds' => ['9510 Income Tax [T.D.S.]', '8658 00 112 00'],
        'labour-cess' => ['0230 - LABOUR CESS', '0230 00 106 04 00 00 00'],
        'ptax' => ['9570 Professional Tax', '0028 00 107 01'],
        'receipt' => '0406-01-800-05',
    ],
];

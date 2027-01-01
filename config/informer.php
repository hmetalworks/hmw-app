<?php

return [
    // Informer API (boekhouding). Sleutel en beveiligingscode alleen in .env (GitHub-geheimen).
    'url' => env('INFORMER_API_URL', 'https://api.informer.eu/v1/'),
    'api_key' => env('INFORMER_API_KEY'),
    'security_code' => env('INFORMER_SECURITY_CODE'),

    // Vaste keuzes van deze administratie (Stefan, 31-12-2026): alle omzet op 8000 "Omzet hoge btw", 21%.
    // Interne nummers van Informer; geen geheimen.
    'btw_id' => env('INFORMER_BTW_ID'),
    'grootboek_id' => env('INFORMER_GROOTBOEK_ID'),
    // Btw verlegd: eigen tarief in Informer, alleen te combineren met de 0%-omzetrekeningen (gekozen: 8200).
    'btw_verlegd_id' => env('INFORMER_BTW_VERLEGD_ID'),
    'grootboek_verlegd_id' => env('INFORMER_GROOTBOEK_VERLEGD_ID'),
    'sjabloon_id' => env('INFORMER_SJABLOON_ID'),
    'valuta_id' => env('INFORMER_VALUTA_ID'),
    // Betaalcondities in Informer per aantal dagen (betaaltermijn van de relatie); anders de standaard.
    'betaalconditie_standaard' => env('INFORMER_BETAALCONDITIE_ID'),
    'betaalcondities' => array_filter([
        15 => env('INFORMER_BETAALCONDITIE_15'),
        30 => env('INFORMER_BETAALCONDITIE_ID'),
        45 => env('INFORMER_BETAALCONDITIE_45'),
    ]),

    // Om de factuur te openen in Informer (de API geeft geen directe link).
    'scherm' => 'https://app.informer.eu/invoices/sales',
    'scherm_inkoop' => 'https://app.informer.eu/invoices/purchase',
];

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

    // Om de factuur te openen in Informer (de API geeft geen directe link).
    'scherm' => 'https://app.informer.eu/invoices/sales',
];

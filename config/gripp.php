<?php

return [
    // Gripp API (alleen lezen). De sleutel staat alleen in .env (GitHub-geheim GRIPP_API_TOKEN).
    'url' => env('GRIPP_API_URL', 'https://api.gripp.com/public/api3.php'),
    'token' => env('GRIPP_API_TOKEN'),

    // Rustig aan: pauze tussen verzoeken (milliseconden) en regels per verzoek (max 250).
    'pauze_ms' => (int) env('GRIPP_PAUZE_MS', 1000),
    'per_pagina' => 250,

    // Producten die sinds deze datum op een offerte of opdracht staan, komen mee.
    'producten_gebruikt_sinds' => '2026-01-01',
];

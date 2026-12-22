<?php

return [
    // Kleurbolletje "per werkuur" (in centen). Voorlopig; later uit de nacalculaties.
    'per_uur_groen_vanaf' => (int) env('HMW_PER_UUR_GROEN', 9000),
    'per_uur_oranje_vanaf' => (int) env('HMW_PER_UUR_ORANJE', 6500),
];

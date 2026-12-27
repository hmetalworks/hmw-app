<?php

// Stap 4: klokken. Vaste pauzes gaan er automatisch af (spec 03, Uren; CLAUDE.md: vr alleen koffie).
// [begin, eind, dagen (ISO: 1 = maandag … 7 = zondag)]
return [
    'pauzes' => [
        ['10:00', '10:20', [1, 2, 3, 4, 5]],
        ['13:00', '13:30', [1, 2, 3, 4]],
    ],
];

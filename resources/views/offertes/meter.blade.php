{{--
    Graadmeter € 0 – max per werkuur. Verwacht: $opbrengst (Berekening::opbrengst), optioneel $titel.
    Score boven max: meter vol, wel het echte getal. Onder het minimum aantal uren: alleen wat er overblijft.
--}}
@php
    $m = \App\Models\Instelling::meter();
    $perUur = $opbrengst['per_uur'];
    $max = max(1, $m['max']);
    // Punt op de boog: 0 = links, max = rechts (halve cirkel, middelpunt 100,100, straal r).
    $punt = function (int $waarde, float $r) use ($max) {
        $hoek = M_PI * min(max($waarde, 0), $max) / $max;

        return [round(100 - $r * cos($hoek), 2), round(100 - $r * sin($hoek), 2)];
    };
    $boog = function (int $van, int $tot) use ($punt) {
        [$x1, $y1] = $punt($van, 80);
        [$x2, $y2] = $punt($tot, 80);

        return "M {$x1} {$y1} A 80 80 0 0 1 {$x2} {$y2}";
    };
    $banden = [
        ['rood', 0, $m['oranje']],
        ['oranje', $m['oranje'], $m['groen']],
        ['groen', $m['groen'], $m['donkergroen']],
        ['donkergroen', $m['donkergroen'], $max],
    ];
    $euro = fn (int $c) => \App\Support\Bedrag::heleEuros($c);
@endphp
<div class="meter">
    @if (! empty($titel)) <div class="metertitel">{{ $titel }}</div> @endif
    @if ($perUur === null)
        <div class="zonder-meter">
            <div class="zacht klein">Minder dan {{ \App\Models\Instelling::MINIMUM_UREN_VOOR_METER }} arbeidsuren: geen meter</div>
            <div class="klein">Over (prijs − materiaal, inkoop, waterjet)</div>
            <div class="meterwaarde">{{ \App\Support\Bedrag::tekst($opbrengst['over']) }}</div>
        </div>
    @else
        @php [$nx, $ny] = $punt($perUur, 64); @endphp
        <svg viewBox="0 0 200 112" role="img" aria-label="Score {{ $euro($perUur) }} per werkuur">
            @foreach ($banden as [$kleur, $van, $tot])
                @if ($tot > $van)
                    <path d="{{ $boog($van, min($tot, $max)) }}" class="band {{ $kleur }}" />
                @endif
            @endforeach
            <line x1="100" y1="100" x2="{{ $nx }}" y2="{{ $ny }}" class="naald" />
            <circle cx="100" cy="100" r="6" class="naaldknop" />
            <text x="18" y="111" class="schaal">€ 0</text>
            <text x="182" y="111" class="schaal" text-anchor="end">{{ $euro($max) }}</text>
        </svg>
        <div class="meterwaarde {{ \App\Models\Instelling::kleur($perUur) }}">{{ $euro($perUur) }} <span>per werkuur</span></div>
        <div class="klein zacht">{{ \App\Support\Bedrag::getal($opbrengst['uren']) }} arbeidsuren</div>
        @php $verschil = $opbrengst['tov_doel']; @endphp
        <div @class(['doel', 'boven' => $verschil >= 0, 'onder' => $verschil < 0])>
            {{ \App\Support\Bedrag::tekst(abs($verschil)) }} {{ $verschil >= 0 ? 'boven' : 'onder' }} {{ $euro(\App\Models\Instelling::doelPerUur()) }} per uur
            <span class="zacht">({{ $euro(abs($opbrengst['tov_doel_per_uur'])) }}/u × {{ \App\Support\Bedrag::getal($opbrengst['uren']) }} u)</span>
        </div>
    @endif
</div>
@once
@push('stijl')
<style>
    .meter { text-align: center; }
    .meter svg { width: 100%; max-width: 260px; display: block; margin: 0 auto; }
    .metertitel { font-weight: 600; font-size: 13px; margin-bottom: 4px; }
    .band { fill: none; stroke-width: 18; }
    .band.rood { stroke: #ef4444; } .band.oranje { stroke: #f59e0b; } .band.groen { stroke: #22c55e; } .band.donkergroen { stroke: #15803d; }
    .naald { stroke: #0f172a; stroke-width: 4; stroke-linecap: round; }
    .naaldknop { fill: #0f172a; }
    .schaal { font-size: 9px; fill: #6b7280; }
    .meterwaarde { font-size: 26px; font-weight: 700; }
    .meterwaarde span { font-size: 13px; font-weight: 400; color: #4b5563; }
    .meterwaarde.rood { color: #b91c1c; } .meterwaarde.oranje { color: #b45309; } .meterwaarde.groen { color: #16a34a; } .meterwaarde.donkergroen { color: #166534; }
    .doel { font-size: 13px; margin-top: 4px; }
    .doel.boven { color: #166534; } .doel.onder { color: #b91c1c; }
    .zonder-meter { padding: 8px 0; }
</style>
@endpush
@endonce

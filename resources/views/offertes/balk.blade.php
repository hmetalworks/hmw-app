{{--
    Dun balkje € 0 – max per werkuur (zelfde kleuren en grenzen als Instellingen). Verwacht: $opbrengst.
    Boven max: streepje helemaal rechts, wel het echte getal. Onder het minimum aantal uren: alleen wat er overblijft.
--}}
@php
    $m = \App\Models\Instelling::meter();
    $perUur = $opbrengst['per_uur'];
    $max = max(1, $m['max']);
    $pct = fn (int $c) => round(100 * min(max($c, 0), $max) / $max, 2);
    $banden = [
        ['rood', 0, $m['oranje']],
        ['oranje', $m['oranje'], $m['groen']],
        ['groen', $m['groen'], $m['donkergroen']],
        ['donkergroen', $m['donkergroen'], $max],
    ];
@endphp
@if ($perUur === null)
    <div class="balkregel">
        <span class="zacht klein">Minder dan {{ \App\Models\Instelling::MINIMUM_UREN_VOOR_METER }} arbeidsuren · over</span>
        <strong>{{ \App\Support\Bedrag::tekst($opbrengst['over']) }}</strong>
    </div>
@else
    <div class="balkregel">
        <div class="balk" role="img" aria-label="Score {{ \App\Support\Bedrag::heleEuros($perUur) }} per werkuur">
            @foreach ($banden as [$kleur, $van, $tot])
                @if ($tot > $van)
                    <span class="vlak {{ $kleur }}" style="width: {{ $pct($tot) - $pct($van) }}%"></span>
                @endif
            @endforeach
            <span class="streep" style="left: {{ $pct($perUur) }}%"></span>
        </div>
        <strong class="balkwaarde {{ \App\Models\Instelling::kleur($perUur) }}">{{ \App\Support\Bedrag::heleEuros($perUur) }}/u</strong>
    </div>
    @php $verschil = $opbrengst['tov_doel']; @endphp
    <div class="zacht klein">
        {{ \App\Support\Bedrag::tekst(abs($verschil)) }} {{ $verschil >= 0 ? 'boven' : 'onder' }} {{ \App\Support\Bedrag::heleEuros(\App\Models\Instelling::doelPerUur()) }} per uur
        ({{ \App\Support\Bedrag::heleEuros(abs($opbrengst['tov_doel_per_uur'])) }}/u × {{ \App\Support\Bedrag::getal($opbrengst['uren']) }} u)
    </div>
@endif
@once
@push('stijl')
<style>
    .balkregel { display: flex; align-items: center; gap: 10px; margin: 6px 0 2px; }
    .balk { position: relative; flex: 1; display: flex; height: 6px; border-radius: 3px; overflow: visible; }
    .balk .vlak { height: 100%; opacity: .75; }
    .balk .vlak:first-child { border-radius: 3px 0 0 3px; } .balk .vlak:last-of-type { border-radius: 0 3px 3px 0; }
    .vlak.rood { background: #ef4444; } .vlak.oranje { background: #f59e0b; } .vlak.groen { background: #22c55e; } .vlak.donkergroen { background: #15803d; }
    .balk .streep { position: absolute; top: -4px; width: 3px; height: 14px; margin-left: -1.5px; background: #0f172a; border-radius: 1px; }
    .balkwaarde { font-size: 14px; white-space: nowrap; }
    .balkwaarde.rood { color: #b91c1c; } .balkwaarde.oranje { color: #b45309; } .balkwaarde.groen { color: #16a34a; } .balkwaarde.donkergroen { color: #166534; }
</style>
@endpush
@endonce

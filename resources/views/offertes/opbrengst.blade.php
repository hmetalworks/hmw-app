{{-- "Wat levert het op?" van een offerte of opdracht. Nodig: $groepen, $totaal, $opties, $soort ('offerte'/'opdracht'). --}}
@use('App\Support\Bedrag')
@use('App\Models\Instelling')
        {{-- Standaard dicht: klanten die meekijken zien geen marge. Open/dicht wordt per computer onthouden. --}}
        <details class="kaart klein-kaart opbrengst" id="opbrengst">
            <summary><span class="pijl" aria-hidden="true"></span> Wat levert het op?</summary>
            <div class="klein zacht">Hele {{ $soort ?? 'offerte' }}{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</div>
            @include('offertes.balk', ['opbrengst' => $totaal])
            @foreach ($groepen as $g)
                <div class="opbrengstregel">
                    <span class="letter klein-letter">{{ $g['letter'] }}</span>
                    <div class="groepnaam">
                        <div>{{ Bedrag::getal((string) $g['groep']->aantal) }} {{ (float) $g['groep']->aantal == 1.0 ? 'stuk' : 'stuks' }}@if ($g['groep']->is_optie) · optie @endif</div>
                        <div class="zacht klein">{{ Bedrag::tekst($g['opbrengst']['prijs']) }} · winst <span @class(['negatief' => $g['opbrengst']['winst'] < 0])>{{ Bedrag::tekst($g['opbrengst']['winst']) }}</span></div>
                    </div>
                    @if ($g['opbrengst']['per_uur'] !== null)<strong class="nowrap"><span class="bol {{ Instelling::kleur($g['opbrengst']['per_uur']) }}"></span> {{ Bedrag::heleEuros($g['opbrengst']['per_uur']).'/u' }}</strong>@endif
                </div>
            @endforeach
            <div class="som">
                @foreach ($opties as $g)
                    <div class="regel optieregel"><span>Optie {{ $g['letter'] }} telt niet mee</span><span>{{ Bedrag::tekst($g['opbrengst']['prijs']) }}</span></div>
                @endforeach
                <div class="regel"><span class="zacht">Totaal {{ $soort ?? 'offerte' }}{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</span><strong>{{ Bedrag::tekst($totaal['prijs']) }}</strong></div>
                <div class="regel"><span class="zacht">Materiaal, inkoop, waterjet</span><span>− {{ Bedrag::tekst($totaal['kosten']) }}</span></div>
                <div class="regel"><span>Over voor loon + winst</span><span>{{ Bedrag::tekst($totaal['over']) }}</span></div>
                <div class="regel"><span class="zacht">Loonkosten {{ Bedrag::getal($totaal['uren']) }} u × {{ Bedrag::tekst(Instelling::kostprijsPerUur()) }}</span><span>− {{ Bedrag::tekst($totaal['loonkosten']) }}</span></div>
                <div class="regel"><strong>Winst</strong><strong @class(['negatief' => $totaal['winst'] < 0])>{{ Bedrag::tekst($totaal['winst']) }}</strong></div>
            </div>
            <p class="zacht klein">Score = (prijs − materiaal, inkoop/uitbesteed, waterjet) ÷ arbeidsuren. Kleuren: rood onder {{ Bedrag::heleEuros(Instelling::meter()['oranje']) }}, oranje tot {{ Bedrag::heleEuros(Instelling::meter()['groen']) }}, groen tot {{ Bedrag::heleEuros(Instelling::meter()['donkergroen']) }}, daarboven donkergroen. Aan te passen bij <a href="{{ route('instellingen.index') }}">Instellingen</a>.</p>
        </details>

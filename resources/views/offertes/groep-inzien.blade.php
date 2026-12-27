{{-- Groep alleen inzien (offertes en opdrachten uit Gripp). Verwacht $g (groep, letter, opbrengst) en $i (volgorde). --}}
@use('App\Support\Bedrag')
@use('App\Models\Instelling')
            @php
                $groep = $g['groep'];
                $o = $g['opbrengst'];
                $zichtbaar = $groep->regels->reject->isLeeg();
                $leeg = $groep->regels->filter->isLeeg();
            @endphp
            <details class="groep" id="groep-{{ $groep->id }}" data-groep="{{ $groep->id }}" @if ($groep->is_optie) data-optie @endif @if ($i === 0) open @endif>
                <summary>
                    <span class="pijl" aria-hidden="true"></span>
                    <span class="letter">{{ $g['letter'] }}</span>
                    <div class="groepnaam">
                        <div class="naam">{{ $groep->naam ?? 'Groep '.$g['letter'] }}</div>
                        <div class="zacht klein">
                            @if ($groep->pakket_nummer) Pakket {{ $groep->pakket_nummer }} · @endif
                            aantal {{ Bedrag::getal((string) $groep->aantal) }} · {{ Bedrag::getal($o['uren']) }} werkuren
                            @if ($groep->is_optie) <span class="optie">Optie</span> @endif
                        </div>
                    </div>
                    <div class="cijfers">
                        <div><div class="klein zacht">Prijs</div><strong data-groep-prijs>{{ Bedrag::tekst($o['prijs']) }}</strong></div>
                        <div class="intern"><div class="klein zacht">Over</div>{{ Bedrag::tekst($o['over']) }}</div>
                        <div class="intern"><div class="klein zacht">Winst</div><span @class(['negatief' => $o['winst'] < 0])>{{ Bedrag::tekst($o['winst']) }}</span></div>
                        @if ($o['per_uur'] !== null)
                            <div class="intern"><div class="klein zacht">Per werkuur</div><strong class="nowrap"><span class="bol {{ Instelling::kleur($o['per_uur']) }}"></span> {{ Bedrag::heleEuros($o['per_uur']) }}</strong></div>
                        @endif
                    </div>
                </summary>
                @if ($groep->omschrijving)
                    <div class="groepomschrijving">{{ $groep->omschrijving }}</div>
                @endif
                <div class="tabel-scroll">
                <table class="regels">
                    <thead><tr><th>Regel</th><th>Omschrijving</th><th class="getal">Aantal</th><th class="getal intern">Inkoop</th><th class="getal">Verkoop</th><th class="getal">Korting</th><th class="getal">Totaal</th></tr></thead>
                    <tbody>
                    @foreach ($zichtbaar as $regel)
                        @include('offertes.regel', ['regel' => $regel])
                    @endforeach
                    </tbody>
                    @if ($leeg->isNotEmpty())
                        <tbody class="lege-regels" hidden>
                        @foreach ($leeg as $regel)
                            @include('offertes.regel', ['regel' => $regel])
                        @endforeach
                        </tbody>
                        <tbody>
                            <tr><td colspan="7" class="zacht klein">
                                ▸ {{ $leeg->count() }} lege {{ $leeg->count() === 1 ? 'regel' : 'regels' }} verborgen
                                ({{ $leeg->map(fn ($r) => mb_strtolower($r->product_naam ?? 'regel'))->unique()->implode(', ') }}) ·
                                <button type="button" class="linkknop" data-lege-regels>tonen</button>
                            </td></tr>
                        </tbody>
                    @endif
                </table>
                </div>
            </details>

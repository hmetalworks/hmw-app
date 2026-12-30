{{-- Stap 4a: geklokte uren op de opdracht (kantoor en werkplaats; geen bedragen). Compact voor de smalle kolom. --}}
@php
    use App\Support\Bedrag;
    $opdracht->loadMissing('gereedDoor');
    $klokregels = $opdracht->klokregels()->with('user', 'correcties.user', 'correcties.oudeOpdracht', 'waterjet', 'fotos')->get();
    $inApp = $klokregels->sum(fn ($k) => $k->minuten()) / 60;
    $inGripp = $opdracht->grippUrenTotaal();
    $waterjetGripp = $opdracht->grippWaterjetMinuten();
    $geklokt = $inApp + $inGripp;
    $waterjet = $klokregels->sum(fn ($k) => $k->waterjetMinuten());
    $nacalculatie = $opdracht->factureren_op === \App\Enums\FacturerenOp::Nacalculatie;
    $gecalculeerd = $nacalculatie ? 0.0 : (float) \App\Offertes\Berekening::uren($opdracht->telbareRegels());
    $procent = $gecalculeerd > 0 ? (int) round($geklokt / $gecalculeerd * 100) : null;
    $perPersoon = $klokregels->groupBy('user_id')->map(fn ($r) => [
        'naam' => $r->first()->user->name,
        'uren' => $r->sum(fn ($k) => $k->minuten()) / 60,
        'waterjet' => $r->sum(fn ($k) => $k->waterjetMinuten()),
        'loopt' => $r->contains(fn ($k) => $k->isLopend()),
    ])->sortByDesc('uren');
    $opmerkingen = $klokregels->filter(fn ($k) => $k->opmerking || $k->fotos->isNotEmpty());
@endphp
<section class="kaart klein-kaart geklokt">
    <h2>Geklokt</h2>
    <div class="klokstand">{{ Bedrag::getal($geklokt) }}@if ($gecalculeerd > 0)<span class="zacht"> / {{ Bedrag::getal($gecalculeerd) }}</span>@endif u</div>
    @if ($inGripp > 0 || $waterjetGripp > 0)
        <div class="zacht klein">@if ($inGripp > 0)waarvan {{ Bedrag::getal($inGripp) }} u eerder in Gripp geschreven @endif @if ($waterjetGripp > 0)· waterjet {{ $waterjetGripp }} min in Gripp @endif</div>
    @endif
    @if ($procent !== null)
        <div class="balk{{ $procent > 100 ? ' over' : '' }}" title="{{ $procent }}% van de gecalculeerde uren"><span style="width:{{ min(100, $procent) }}%"></span></div>
        <div class="zacht klein">{{ $procent }}% van gecalculeerd</div>
    @elseif ($nacalculatie)
        <div class="zacht klein">Nacalculatie</div>
    @endif

    @if ($opdracht->isGereed())
        <div class="gereedvak">
            <strong>✓ Gereed gemeld</strong> <span class="zacht klein">{{ $opdracht->gereed_op->format('d-m-Y H:i') }} door {{ $opdracht->gereedDoor?->name ?? '?' }}</span>
            <div class="zacht klein">De uren zijn goedgekeurd en liggen vast. Er kan niet meer op geklokt worden.</div>
            <form method="post" action="{{ route('opdrachten.heropenen', $opdracht->nummer) }}" onsubmit="return confirm('Opdracht heropenen? Er kan dan weer geklokt en gewijzigd worden.')">
                @csrf @method('delete')<button type="submit" class="linkknop">Heropenen</button></form>
        </div>
    @else
        <form method="post" action="{{ route('opdrachten.gereed', $opdracht->nummer) }}" class="gereedform"
              onsubmit="return confirm('Opdracht {{ $opdracht->nummer }} gereed melden? De geklokte uren ({{ Bedrag::getal($geklokt) }} u) worden goedgekeurd en liggen dan vast.')">
            @csrf<button type="submit" class="knop klein">Gereed melden</button>
            <span class="zacht klein">Uren worden dan goedgekeurd.</span>
        </form>
        @error('gereed') <p class="fout klein">{{ $message }}</p> @enderror
    @endif

    @if ($klokregels->isEmpty())
        <p class="zacht klein">Nog niet geklokt. Scan de QR-code op de opdrachtbon met de telefoon om te klokken.</p>
    @else
        <div class="personen">
            @foreach ($perPersoon as $p)
                <div class="persoon"><span>{{ $p['naam'] }}@if ($p['loopt']) <span class="loopt">loopt</span>@endif</span>
                    <strong>{{ Bedrag::getal($p['uren']) }} u</strong>
                    @if ($p['waterjet'])<span class="zacht wj">waterjet {{ $p['waterjet'] }} min</span>@endif</div>
            @endforeach
            @if ($waterjet && $perPersoon->count() > 1)
                <div class="persoon samenrij"><span>Waterjet samen</span><span></span><span class="wj">{{ $waterjet }} min</span></div>
            @endif
        </div>

        @if ($opmerkingen->isNotEmpty())
            <h3>Opmerkingen</h3>
            @foreach ($opmerkingen as $k)
                <div class="opm">
                    <div class="zacht klein">{{ $k->user->name }} · {{ $k->start->locale('nl')->isoFormat('dd DD-MM') }} {{ $k->start->format('H:i') }}</div>
                    @if ($k->opmerking)<div class="tekst">“{{ $k->opmerking }}”</div>@endif
                    @if ($k->fotos->isNotEmpty())
                        <div class="minifotos">@foreach ($k->fotos as $f)<a href="{{ route('klokken.foto', $f) }}" target="_blank" rel="noopener"><img src="{{ route('klokken.foto', $f) }}" alt="Foto" loading="lazy"></a>@endforeach</div>
                    @endif
                </div>
            @endforeach
        @endif

        <details class="alleregels">
            <summary>Alle regels tonen ({{ $klokregels->count() }})</summary>
            @foreach ($klokregels as $k)
                <div class="klokrij">
                    <div class="r1"><span>{{ $k->user->name }} · {{ $k->start->locale('nl')->isoFormat('dd DD-MM') }}</span><strong>{{ Bedrag::getal($k->minuten() / 60) }} u</strong></div>
                    <div class="zacht klein">{{ $k->start->format('H:i') }} – @if ($k->isLopend())<strong>loopt</strong>@else{{ $k->stop->format($k->stop->isSameDay($k->start) ? 'H:i' : 'd-m H:i') }}@endif
                        @foreach ($k->waterjet as $w) · waterjet {{ $w->tekst() }}@endforeach</div>
                    @foreach ($k->correcties as $c)
                        <div class="correctie">{{ $c->tekst() }}</div>
                    @endforeach
                </div>
            @endforeach
            <p class="zacht klein">Pauzes (10:00–10:20, 13:00–13:30; vrijdag alleen koffie) zijn eraf.</p>
        </details>
    @endif
</section>
<style>
    .geklokt { overflow: hidden; }
    .geklokt h2 { margin-bottom: 2px; }
    .geklokt .klokstand { font-size: 20px; font-weight: 700; white-space: nowrap; }
    .geklokt .klokstand .zacht { font-weight: 600; }
    .geklokt h3 { font-size: 13px; margin: 14px 0 6px; }
    .geklokt .balk { height: 8px; background: #eef0f3; border-radius: 999px; overflow: hidden; margin-top: 4px; }
    .geklokt .balk span { display: block; height: 100%; background: #16a34a; }
    .geklokt .balk.over span { background: #d97706; }
    .geklokt .personen { margin-top: 10px; border-top: 1px solid var(--rand); }
    .geklokt .persoon { display: grid; grid-template-columns: minmax(0, 1fr) auto; column-gap: 8px; padding: 6px 0; border-bottom: 1px solid var(--rand); font-size: 13px; }
    .geklokt .persoon .wj { grid-column: 1 / -1; font-size: 12px; }
    .geklokt .persoon.samenrij { color: #6b7280; }
    .geklokt .loopt { background: #dcfce7; color: #166534; border-radius: 999px; padding: 0 6px; font-size: 11px; }
    .geklokt .opm { margin-bottom: 8px; min-width: 0; }
    .geklokt .opm .tekst { white-space: pre-line; overflow-wrap: anywhere; background: #f6f7f9; border-radius: 8px; padding: 6px 10px; font-size: 13px; margin-top: 2px; }
    .geklokt .minifotos { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .geklokt .minifotos img { width: 56px; height: 56px; object-fit: cover; border-radius: 8px; border: 1px solid var(--rand); }
    .geklokt .alleregels { margin-top: 12px; font-size: 13px; }
    .geklokt .alleregels summary { cursor: pointer; color: #374151; font-weight: 600; }
    .geklokt .alleregels .klokrij { padding: 6px 0; border-bottom: 1px solid var(--rand); }
    .geklokt .alleregels .r1 { display: flex; justify-content: space-between; gap: 8px; }
    .geklokt .correctie { font-size: 12px; color: #b45309; }
    .geklokt .klein { font-size: 12px; }
    .geklokt .gereedvak { margin-top: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 8px 10px; }
    .geklokt .gereedvak strong { color: #166534; }
    .geklokt .linkknop { background: none; border: 0; padding: 0; margin-top: 4px; color: var(--zwart); text-decoration: underline; cursor: pointer; font: inherit; font-size: 12px; }
    .geklokt .gereedform { display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
    .geklokt.klein-kaart { padding: 16px; border-radius: 12px; }
</style>

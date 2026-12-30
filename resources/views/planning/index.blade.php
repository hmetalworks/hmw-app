@extends('layouts.app')
@section('titel', 'Planning')
@section('mainklasse', 'vol')
@php
    use App\Models\Planning;
    $g = fn ($u) => $u === null ? '—' : rtrim(rtrim(number_format((float) $u, 1, ',', '.'), '0'), ',');
    $sleutels = array_map(fn ($m) => Planning::sleutel($m), $zichtbaar);
    $vanaf = Planning::sleutel($weken[0]);
    $aantalKolommen = 6 + count($zichtbaar);
    $kopjes = [
        'nu' => [$zoom === 1 ? 'Gepland deze week' : 'Gepland in deze '.$zoom.' weken', 'wat nu gemaakt wordt'],
        'inplannen' => ['Nog in te plannen', 'gepland is minder dan calc · te laat bovenaan, dan op leverdatum'],
        'anders' => ['Gepland in andere weken', 'helemaal ingepland, niet in deze '.($zoom === 1 ? 'week' : 'weken')],
    ];
@endphp
@section('inhoud')
<div class="plankop">
    <div>
        <h1>Planning per werkweek</h1>
    </div>
    <div class="plannav">
        <div class="zoom" role="group" aria-label="Aantal weken">
            @foreach (\App\Planning\Weekplanning::ZOOM as $z)
                <a @class(['actief' => $z === $zoom]) href="{{ route('planning.index', ['vanaf' => $vanaf, 'zoom' => $z]) }}">{{ $z }} {{ $z === 1 ? 'week' : 'weken' }}</a>
            @endforeach
        </div>
        <a class="knop klein licht" href="{{ route('planning.index', ['vanaf' => $eerder, 'zoom' => $zoom]) }}">‹ Eerder</a>
        <a class="knop klein licht" href="{{ route('planning.index', ['zoom' => $zoom]) }}">Deze week</a>
        <a class="knop klein licht" href="{{ route('planning.index', ['vanaf' => $later, 'zoom' => $zoom]) }}">Later ›</a>
        <a class="knop klein" href="{{ route('verdeling.index', ['week' => $vanaf]) }}">Verdelen over personeel</a>
    </div>
</div>

<div class="weekkaarten">
    @foreach ($weken as $m)
        @php
            $k = Planning::sleutel($m);
            $b = \App\Planning\Weekplanning::bezetting($benodigd[$k], $beschikbaar[$k]);
        @endphp
        <a href="{{ route('planning.index', ['vanaf' => $k, 'zoom' => $zoom]) }}" title="Inzoomen op week {{ $m->isoWeek() }}"
           @class(['weekkaart', 'dicht' => $b['kleur'] === 'dicht', 'nu' => $k === $dezeWeek, 'inbeeld' => in_array($k, $sleutels, true)]) data-weekkaart="{{ $k }}">
            <div class="wk-kop"><strong>Week {{ $m->isoWeek() }}</strong><span class="zacht">{{ $m->locale('nl')->isoFormat('D MMM') }}</span></div>
            <div class="wk-balk"><div class="wk-vul {{ $b['kleur'] }}" style="width: {{ min(100, $b['procent']) }}%"></div></div>
            <div class="wk-cijfers"><span><span data-benodigd>{{ $g($benodigd[$k]) }}</span> / <span data-kaart-bes>{{ $g($beschikbaar[$k]) }}</span> u</span><strong class="wk-label {{ $b['kleur'] }}">{{ $b['label'] }}</strong></div>
        </a>
    @endforeach
</div>

<section class="planblok">
    <div class="planblok-kop"><h2>Klussen</h2><span class="zacht klein">{{ collect($blokken)->sum->count() }} open opdrachten · typ uren in een week, opslaan gaat vanzelf · ▲ = leverweek</span></div>
    <div class="planscroll">
    <table @class(['plantabel', 'breed' => $zoom < 5])>
        <thead><tr>
            <th>Order</th><th>Klant / klus</th><th>Leverdatum</th>
            <th class="getal">Calc</th><th class="getal">Gepland</th><th class="getal">Geklokt</th>
            @foreach ($zichtbaar as $m)
                <th @class(['wk', 'nu' => Planning::sleutel($m) === $dezeWeek])>Wk {{ $m->isoWeek() }}
                    <span class="wk-datum">{{ $m->locale('nl')->isoFormat('D MMM') }} – {{ $m->addDays(4)->locale('nl')->isoFormat('D MMM') }}</span>
                </th>
            @endforeach
        </tr></thead>
        @foreach ($blokken as $blok => $rijen)
        <tbody class="blokkop" data-blok="{{ $blok }}"><tr><td colspan="{{ $aantalKolommen }}">
            <strong>{{ $kopjes[$blok][0] }}</strong> <span class="telling">{{ $rijen->count() }}</span>
            <span class="zacht klein">{{ $kopjes[$blok][1] }}</span>
            @if ($blok === 'anders' && $rijen->isNotEmpty())
                <button type="button" class="linkknop" data-uitklap>tonen</button>
            @endif
        </td></tr></tbody>
        <tbody class="blok" data-rijen="{{ $blok }}" @if ($blok === 'anders') hidden @endif>
        @forelse ($rijen as $k)
            @php $o = $k['opdracht']; @endphp
            <tr data-opdracht="{{ $o->id }}" data-calc="{{ $k['calc'] ?? '' }}">
                <td><a href="{{ route('opdrachten.show', $o->nummer) }}">{{ $o->nummer }}</a></td>
                <td class="klus"><div class="klant">{{ $o->relatie_naam ?? '—' }}</div><div class="zacht klein">{{ $o->onderwerp }}</div></td>
                <td class="nowrap">
                    <button type="button" class="leverknop" data-leverdatum="{{ $o->leverdatum?->toDateString() }}" title="Leverdatum wijzigen">{{ $o->leverdatum?->format('d-m-Y') ?? '—' }}</button>
                    <span class="telaat" @unless ($k['te_laat']) hidden @endunless>te laat</span>
                    <input type="date" class="leverkiezer" tabindex="-1" aria-label="Leverdatum {{ $o->nummer }}" value="{{ $o->leverdatum?->toDateString() }}">
                    <span class="montageregel" data-montage-url="{{ route('opdrachten.montage', $o->nummer) }}" data-tijd="{{ $o->montage_tijd }}">
                        <button type="button" @class(['montageknop', 'gezet' => $o->montage_datum]) title="Montagedatum (tijd in de opdracht)">{{ $o->montage_datum ? '🔧 '.$o->montageTekst(kort: true) : '+ montage' }}</button>
                        <input type="date" class="leverkiezer" tabindex="-1" aria-label="Montagedatum {{ $o->nummer }}" value="{{ $o->montage_datum?->toDateString() }}">
                    </span>
                </td>
                <td class="getal">{{ $k['calc'] === null ? 'nacalc.' : $g($k['calc']) }}</td>
                <td class="getal"><span data-gepland @class(['gelijk' => $k['gepland'] > 0 && $k['calc'] !== null && abs($k['gepland'] - $k['calc']) < 0.05, 'afwijkend' => $k['gepland'] > 0 && ($k['calc'] === null || abs($k['gepland'] - $k['calc']) >= 0.05)])>{{ $g($k['gepland']) }}</span></td>
                <td class="getal">{{ $g($k['geklokt']) }}</td>
                @foreach ($sleutels as $s)
                    @php $u = $k['per_week'][$s] ?? null; @endphp
                    <td @class(['wk', 'nu' => $s === $dezeWeek])>
                        <span class="wkcelvak">@if ($k['leverweek'] === $s)<span class="lever" title="Leverweek">▲</span>@endif<input class="wkcel" inputmode="decimal" autocomplete="off" data-week="{{ $s }}" value="{{ $u ? $g($u) : '' }}" aria-label="Uren {{ $o->nummer }} week {{ (int) substr($s, 5) }}"></span>
                        @if ($k['montageweek'] === $s) <div class="montage">🔧 {{ $o->montageTekst(kort: true) }}</div> @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ $aantalKolommen }}" class="zacht klein leeg">{{ $blok === 'inplannen' ? 'Alles is ingepland.' : 'Geen klussen.' }}</td></tr>
        @endforelse
        </tbody>
        @endforeach
        <tfoot>
            <tr><td colspan="6">Benodigd</td>@foreach ($sleutels as $s)<td class="wk" data-som-benodigd="{{ $s }}">{{ $g($benodigd[$s]) }}</td>@endforeach</tr>
            <tr><td colspan="6">Beschikbaar <span class="zacht klein">(uit de capaciteit hieronder)</span></td>@foreach ($sleutels as $s)<td class="wk" data-bes-week="{{ $s }}">{{ $g($beschikbaar[$s]) }}</td>@endforeach</tr>
            <tr><td colspan="6">Over</td>@foreach ($sleutels as $s)@php $over = $beschikbaar[$s] - $benodigd[$s]; @endphp<td @class(['wk', 'tekort' => $over < 0, 'ruimte' => $over >= 0]) data-over="{{ $s }}">{{ $g($over) }}</td>@endforeach</tr>
        </tfoot>
    </table>
    </div>
</section>
<p class="melding-fout" id="planfout" hidden></p>

@php
    $capDagen = collect($capWeken)->flatMap(fn ($m) => \App\Planning\Capaciteit::dagen($m));
    $wd = ['', 'ma', 'di', 'wo', 'do', 'vr'];
@endphp
<section class="planblok" id="capaciteit">
    <div class="planblok-kop">
        <h2>Capaciteit per medewerker per dag</h2>
        <span class="zacht klein">Standaard per medewerker · typ een dag over bij eerder weg of vrij · <span class="capleg afw">aangepast</span> <span class="capleg dicht">dicht</span> · klik op een dag om hem dicht te zetten</span>
    </div>
    @if ($rooster['mensen']->isEmpty())
        <p class="capleeg">Nog niemand in de capaciteit. Voeg hieronder je mensen toe, ook zzp'ers: een naam is genoeg, een inlog is niet nodig.</p>
    @else
    <div class="planscroll">
    <table class="plantabel captabel">
        <thead><tr>
            <th>Medewerker</th><th>Soort</th>
            @foreach ($capWeken as $m)
                <th class="capweek weekbegin">Wk {{ $m->isoWeek() }}</th>
                @foreach (\App\Planning\Capaciteit::dagen($m) as $d)
                    @php $dk = $d->toDateString(); @endphp
                    <th @class(['capdag', 'isdicht' => isset($rooster['dicht'][$dk])])>
                        <button type="button" class="dichtknop" data-dicht-datum="{{ $dk }}" data-dicht="{{ isset($rooster['dicht'][$dk]) ? 1 : 0 }}"
                            title="{{ isset($rooster['dicht'][$dk]) ? 'Weer open zetten' : 'Zaak dicht op deze dag' }}">{{ $wd[$d->dayOfWeekIso] }} {{ $d->day }}</button>
                    </th>
                @endforeach
            @endforeach
        </tr></thead>
        <tbody>
        @foreach ($rooster['mensen'] as $mens)
            <tr data-mens="{{ $mens->id }}">
                <td class="klant">{{ $mens->naam }}</td>
                <td class="zacht">{{ $mens->soort === 'zzp' ? 'Zzp' : 'Vast' }}@if ($mens->notitie) · {{ $mens->notitie }}@endif</td>
                @foreach ($capWeken as $m)
                    <td class="capweek weekbegin" data-mens-week="{{ Planning::sleutel($m) }}">—</td>
                    @foreach (\App\Planning\Capaciteit::dagen($m) as $d)
                        @php $dk = $d->toDateString(); $c = $rooster['uren'][$mens->id][$dk]; @endphp
                        @if (isset($rooster['dicht'][$dk]))
                            <td @class(['capdag', 'isdicht'])>{{ $rooster['dicht'][$dk] }}</td>
                        @else
                            <td @class(['capdag', 'afw' => $c['afwijkend']])>
                                <input class="capcel" inputmode="decimal" autocomplete="off" data-datum="{{ $dk }}" data-week="{{ Planning::sleutel($d) }}"
                                    value="{{ $g($c['uren']) }}" aria-label="{{ $mens->naam }} {{ $wd[$d->dayOfWeekIso] }} {{ $d->format('d-m') }}">
                            </td>
                        @endif
                    @endforeach
                @endforeach
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr>
            <td colspan="2">Totaal</td>
            @foreach ($capWeken as $m)
                <td class="capweek weekbegin" data-cap-week="{{ Planning::sleutel($m) }}">{{ $g($rooster['week'][Planning::sleutel($m)]) }}</td>
                @foreach (\App\Planning\Capaciteit::dagen($m) as $d)
                    <td @class(['capdag']) data-dag-totaal="{{ $d->toDateString() }}">—</td>
                @endforeach
            @endforeach
        </tr></tfoot>
    </table>
    </div>
    @endif

    <details class="capbeheer" @if ($rooster['mensen']->isEmpty() || $errors->any()) open @endif>
        <summary>Medewerkers en standaard per weekdag</summary>
        @if ($errors->any()) <p class="melding-fout">{{ $errors->first() }}</p> @endif
        <table class="capvormen">
            <thead><tr><th>Naam</th><th>Soort</th><th>Notitie</th><th title="Voor Mijn week op de telefoon; mag leeg">Inlog</th>@foreach ([1, 2, 3, 4, 5] as $d)<th>{{ $wd[$d] }}</th>@endforeach<th></th></tr></thead>
            <tbody>
            @foreach ($rooster['mensen'] as $mens)
                <tr>
                    <td><input form="mens-{{ $mens->id }}" name="naam" value="{{ $mens->naam }}" required maxlength="60" aria-label="Naam"></td>
                    <td><select form="mens-{{ $mens->id }}" name="soort" aria-label="Soort"><option value="vast" @selected($mens->soort === 'vast')>Vast</option><option value="zzp" @selected($mens->soort === 'zzp')>Zzp</option></select></td>
                    <td><input form="mens-{{ $mens->id }}" name="notitie" value="{{ $mens->notitie }}" maxlength="100" placeholder="bijv. montage" aria-label="Notitie"></td>
                    <td><select form="mens-{{ $mens->id }}" name="user_id" aria-label="Inlog"><option value="">— geen —</option>@foreach ($inlogs as $u)<option value="{{ $u->id }}" @selected($mens->user_id === $u->id)>{{ $u->name }}</option>@endforeach</select></td>
                    @foreach ([1, 2, 3, 4, 5] as $d)
                        <td><input class="std" form="mens-{{ $mens->id }}" name="standaard_{{ $d }}" value="{{ $g($mens->standaard($d)) }}" inputmode="decimal" aria-label="Standaard {{ $wd[$d] }}"></td>
                    @endforeach
                    <td class="nowrap">
                        <form id="mens-{{ $mens->id }}" method="post" action="{{ route('capaciteit.update', $mens) }}" class="inline">@csrf @method('put')
                            <button class="knop klein licht">Opslaan</button></form>
                        <form method="post" action="{{ route('capaciteit.destroy', $mens) }}" class="inline" onsubmit="return confirm('{{ $mens->naam }} uit de capaciteit halen?')">@csrf @method('delete')
                            <button class="knop klein gevaar" title="Uit de capaciteit halen">Weghalen</button></form>
                    </td>
                </tr>
            @endforeach
                <tr class="nieuw">
                    <td><input form="mens-nieuw" name="naam" required maxlength="60" placeholder="Naam" aria-label="Naam nieuwe medewerker"></td>
                    <td><select form="mens-nieuw" name="soort" aria-label="Soort"><option value="vast">Vast</option><option value="zzp">Zzp</option></select></td>
                    <td><input form="mens-nieuw" name="notitie" maxlength="100" placeholder="bijv. start 4 jan" aria-label="Notitie"></td>
                    <td><select form="mens-nieuw" name="user_id" aria-label="Inlog"><option value="">— geen —</option>@foreach ($inlogs as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></td>
                    @foreach ([1, 2, 3, 4, 5] as $d)
                        <td><input class="std" form="mens-nieuw" name="standaard_{{ $d }}" value="{{ $d === 5 ? '5,7' : '7,7' }}" inputmode="decimal" aria-label="Standaard {{ $wd[$d] }}"></td>
                    @endforeach
                    <td><form id="mens-nieuw" method="post" action="{{ route('capaciteit.store') }}" class="inline">@csrf
                        <button class="knop klein">+ Toevoegen</button></form></td>
                </tr>
            </tbody>
        </table>
        <p class="zacht klein">Standaard = de uren die iemand normaal op die weekdag werkt (werktijden: ma–do 7,7 u, vr 5,7 u). Weghalen telt niet meer mee; eerdere gegevens blijven bewaard.</p>
    </details>
</section>
@endsection

@push('stijl')
<style>
    .plankop { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; }
    .plankop h1 { margin: 0; }
    .plankop p { margin: 4px 0 0; }
    .plannav { display: flex; gap: 8px; }
    .weekkaarten { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin: 18px 0; }
    .weekkaart { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; }
    .weekkaart { color: inherit; text-decoration: none; }
    .weekkaart:hover { border-color: #93c5fd; }
    .weekkaart.inbeeld { background: #eff6ff; border-color: #bfdbfe; }
    .weekkaart.nu { border-color: #1d4ed8; }
    /* Alle knoppen even hoog (Stefan, 27-12-2026). */
    .plannav .knop, .zoom a { box-sizing: border-box; height: 36px; display: inline-flex; align-items: center; justify-content: center;
        padding: 0 14px; font-size: 14px; font-weight: 600; line-height: 1; }
    .zoom { display: inline-flex; border: 1px solid #cfd4db; border-radius: 6px; overflow: hidden; margin-right: 6px; }
    .zoom a { height: 34px; color: #111827; text-decoration: none; background: #fff; }
    .zoom a:hover { background: var(--hover); }
    .zoom a + a { border-left: 1px solid #cfd4db; }
    .zoom a.actief { background: #0f172a; color: #fff; font-weight: 600; }
    .plannav { align-items: center; flex-wrap: wrap; }
    .blokkop td { background: #f1f5f9; padding: 8px; border-bottom: 1px solid #e5e7eb; }
    .blokkop .telling { display: inline-block; min-width: 20px; padding: 0 6px; border-radius: 10px; background: #e2e8f0; font-size: 12px; text-align: center; margin: 0 6px 0 4px; }
    .blokkop[data-blok="inplannen"] td { background: #fff7ed; }
    .wk-datum { display: block; font-weight: 400; font-size: 11px; color: #6b7280; white-space: nowrap; }
    .plantabel td.leeg { padding: 10px 8px; }
    .weekkaart.dicht { border-style: dashed; background: #f9fafb; color: #6b7280; }
    .wk-kop, .wk-cijfers { display: flex; justify-content: space-between; gap: 6px; font-size: 12px; }
    .wk-kop strong { font-size: 14px; }
    .wk-balk { height: 8px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
    .wk-vul { height: 8px; }
    .wk-vul.rustig { background: #15803d; } .wk-vul.bezet { background: #d97706; } .wk-vul.vol { background: #b91c1c; }
    .wk-label.rustig { color: #15803d; } .wk-label.bezet { color: #b45309; } .wk-label.vol { color: #b91c1c; } .wk-label.dicht { color: #6b7280; }
    .planblok { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: clip; }
    .planblok-kop { padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .planblok-kop h2 { margin: 0; font-size: 16px; }
    /* Geen scrollvak, anders blijft de kopregel niet staan bij naar beneden scrollen (Stefan, 27-12-2026). */
    .planscroll { overflow: visible; }
    .plantabel thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 #e5e7eb; }
    .plantabel { width: 100%; border-collapse: collapse; font-size: 13px; }
    .plantabel th { text-align: left; font-weight: 600; color: #4b5563; font-size: 12px; padding: 9px 8px; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
    .plantabel td { padding: 6px 8px; border-bottom: 1px solid #eef0f3; vertical-align: middle; }
    .plantabel .getal { text-align: right; white-space: nowrap; }
    .plantabel .wk { text-align: center; width: 64px; }
    .plantabel.breed .wk { width: 140px; }
    .plantabel.breed .wkcel { width: 90px; }
    .plantabel .wk.nu { background: #eff6ff; }
    .plantabel .klus .klant { font-weight: 500; }
    .plantabel tfoot td { background: #f9fafb; font-size: 12px; font-weight: 600; }
    .plantabel tfoot .tekort { color: #b91c1c; } .plantabel tfoot .ruimte { color: #166534; }
    .wkcel { width: 52px; box-sizing: border-box; text-align: center; padding: 4px; border: 1px solid #e5e7eb; border-radius: 6px; font: inherit; background: #fff; }
    .wkcel:not(:placeholder-shown) { background: #dbeafe; color: #1e3a8a; font-weight: 600; border-color: #bfdbfe; }
    .wkcel.bezig { opacity: .5; } .wkcel.fout { border-color: #b91c1c; background: #fee2e2; }
    .wkcelvak { position: relative; display: inline-block; }
    .lever { position: absolute; right: 100%; top: 50%; transform: translateY(-50%); margin-right: 4px; font-size: 12px; color: #b45309; line-height: 1; pointer-events: none; }
    .leverknop { font: inherit; color: inherit; background: none; border: 1px dashed transparent; border-radius: 6px; padding: 3px 6px; margin-left: -7px; cursor: pointer; }
    .leverknop:hover { border-color: #9ca3af; background: #fff; }
    .leverknop.bezig { opacity: .5; }
    .leverkiezer { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .plantabel td { position: relative; }
    .telaat[hidden] { display: none; }
    .montageregel { display: inline; position: relative; margin-left: 6px; }
    .montageknop { font: inherit; font-size: 11px; color: #9ca3af; background: none; border: 1px dashed transparent; border-radius: 6px; padding: 1px 6px; cursor: pointer; visibility: hidden; }
    tr:hover .montageknop, .montageknop:focus, .montageknop.gezet { visibility: visible; }
    .montageknop.gezet { color: #6d28d9; font-weight: 600; }
    .montageknop:hover { border-color: #9ca3af; background: #fff; }
    .montage { font-size: 11px; color: #6d28d9; font-weight: 600; margin-top: 2px; white-space: nowrap; }
    .telaat { padding: 2px 6px; border-radius: 5px; background: #fee2e2; color: #991b1b; font-size: 11px; font-weight: 600; }
    [data-gepland].gelijk { color: #166534; font-weight: 600; } [data-gepland].afwijkend { color: #92400e; font-weight: 600; }
    .melding-fout { color: #991b1b; }
    #capaciteit { margin-top: 20px; }
    .capleeg { padding: 0 16px 8px; }
    .captabel th, .captabel td { text-align: center; }
    .captabel th:nth-child(-n+2), .captabel td:nth-child(-n+2) { text-align: left; }
    .captabel .weekbegin { border-left: 2px solid #cbd5e1; }
    .captabel .capweek { background: #eef2ff; font-weight: 700; color: #1e3a8a; width: 56px; }
    .captabel td.afw { background: #fef3c7; }
    .captabel td.afw .capcel { color: #92400e; font-weight: 600; }
    .captabel .isdicht { background: #fef2f2; color: #991b1b; font-size: 11px; }
    .capcel { width: 42px; box-sizing: border-box; text-align: center; padding: 3px; border: 1px solid #e5e7eb; border-radius: 5px; font: inherit; background: #fff; }
    .capcel.fout { border-color: #b91c1c; background: #fee2e2; }
    .dichtknop { font: inherit; font-weight: 600; color: inherit; background: none; border: 1px dashed transparent; border-radius: 5px; padding: 2px 4px; cursor: pointer; white-space: nowrap; }
    .dichtknop:hover { border-color: #fca5a5; background: #fff; }
    .capleg { padding: 1px 6px; border-radius: 4px; }
    .capleg.afw { background: #fef3c7; color: #92400e; } .capleg.dicht { background: #fef2f2; color: #991b1b; }
    .capbeheer { padding: 10px 16px 14px; border-top: 1px solid #eef0f3; }
    .capbeheer summary { cursor: pointer; font-weight: 600; font-size: 14px; }
    .capvormen { border-collapse: collapse; margin-top: 10px; font-size: 13px; }
    .capvormen th { text-align: left; font-size: 12px; color: #4b5563; padding: 4px 6px; }
    .capvormen td { padding: 3px 6px; }
    .capvormen input, .capvormen select { font: inherit; padding: 4px 6px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; }
    .capvormen input[name=naam] { width: 130px; } .capvormen input[name=notitie] { width: 150px; }
    .capvormen input.std { width: 48px; text-align: center; }
    .capvormen form.inline { display: inline; }
</style>
@endpush

@push('script')
<script>
(function () {
    const url = @json(route('planning.cel'));
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? @json(csrf_token());
    const getal = (t) => { const n = parseFloat(String(t).replace(',', '.')); return isNaN(n) ? 0 : n; };
    const toon = (n) => (Math.round(n * 10) / 10).toLocaleString('nl-NL', { maximumFractionDigits: 1 });
    const fout = document.getElementById('planfout');

    // Per week: benodigd (geplande uren) en beschikbaar (capaciteit), zodat kaarten en voetregels meelopen.
    const ben = @json($benodigd), bes = @json($beschikbaar);
    function herteken(w) {
        const som = ben[w] ?? 0, b = bes[w] ?? 0;
        const tdBen = document.querySelector('[data-som-benodigd="' + w + '"]'); if (tdBen) { tdBen.textContent = toon(som); }
        const tdBes = document.querySelector('[data-bes-week="' + w + '"]'); if (tdBes) { tdBes.textContent = toon(b); }
        const over = document.querySelector('[data-over="' + w + '"]');
        if (over) { over.textContent = toon(b - som); over.classList.toggle('tekort', b - som < 0); over.classList.toggle('ruimte', b - som >= 0); }
        const kaart = document.querySelector('[data-weekkaart="' + w + '"]');
        if (kaart) {
            kaart.querySelector('[data-benodigd]').textContent = toon(som);
            kaart.querySelector('[data-kaart-bes]').textContent = toon(b);
            const p = b > 0 ? som / b * 100 : 0;
            const kleur = b <= 0 ? 'dicht' : p >= 95 ? 'vol' : p >= 75 ? 'bezet' : 'rustig';
            kaart.classList.toggle('dicht', kleur === 'dicht');
            const vul = kaart.querySelector('.wk-vul'); vul.className = 'wk-vul ' + kleur; vul.style.width = Math.min(100, Math.round(p)) + '%';
            const label = kaart.querySelector('.wk-label'); label.className = 'wk-label ' + kleur;
            label.textContent = { dicht: 'Dicht', vol: 'Vol', bezet: 'Goed bezet', rustig: 'Rustig' }[kleur];
        }
    }
    function sommen() {
        document.querySelectorAll('[data-som-benodigd]').forEach(function (td) {
            const w = td.dataset.somBenodigd;
            let som = 0;
            document.querySelectorAll('.wkcel[data-week="' + w + '"]').forEach(function (i) { som += getal(i.value); });
            ben[w] = som; herteken(w);
        });
    }

    // Capaciteit (6b): totalen per persoon per week, per dag en per week.
    function capSommen() {
        document.querySelectorAll('.captabel tbody tr').forEach(function (rij) {
            rij.querySelectorAll('[data-mens-week]').forEach(function (td) {
                let som = 0;
                rij.querySelectorAll('.capcel[data-week="' + td.dataset.mensWeek + '"]').forEach(function (i) { som += getal(i.value); });
                td.textContent = toon(som);
            });
        });
        document.querySelectorAll('[data-dag-totaal]').forEach(function (td) {
            let som = 0;
            document.querySelectorAll('.capcel[data-datum="' + td.dataset.dagTotaal + '"]').forEach(function (i) { som += getal(i.value); });
            td.textContent = toon(som);
        });
        document.querySelectorAll('[data-cap-week]').forEach(function (td) {
            const w = td.dataset.capWeek;
            let som = 0;
            document.querySelectorAll('.capcel[data-week="' + w + '"]').forEach(function (i) { som += getal(i.value); });
            td.textContent = toon(som);
            bes[w] = Math.round(som * 10) / 10; herteken(w);
        });
    }
    capSommen();

    const dagUrl = @json(route('capaciteit.dag')), dichtUrl = @json(route('capaciteit.dicht'));
    async function post(u, data) {
        const antw = await fetch(u, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(data) });
        const d = await antw.json();
        if (!antw.ok) { throw new Error(d.message || 'Opslaan mislukt.'); }
        return d;
    }
    document.querySelectorAll('.capcel').forEach(function (cel) {
        cel.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cel.blur(); } });
        cel.addEventListener('focus', function () { cel.select(); });
        cel.addEventListener('change', async function () {
            cel.classList.remove('fout'); fout.hidden = true;
            try {
                const d = await post(dagUrl, { mens: cel.closest('tr').dataset.mens, datum: cel.dataset.datum, uren: cel.value });
                cel.value = toon(d.uren);
                cel.parentNode.classList.toggle('afw', d.afwijkend);
                capSommen();
            } catch (e) { cel.classList.add('fout'); fout.textContent = e.message; fout.hidden = false; }
        });
    });
    document.querySelectorAll('.dichtknop').forEach(function (knop) {
        knop.addEventListener('click', async function () {
            const dicht = knop.dataset.dicht !== '1';
            let omschrijving = null;
            if (dicht) {
                omschrijving = prompt('Zaak dicht op ' + knop.textContent.trim() + '. Omschrijving (bijv. Kerst):', 'Dicht');
                if (omschrijving === null) { return; }
            } else if (!confirm('Deze dag weer open zetten?')) { return; }
            try { await post(dichtUrl, { datum: knop.dataset.dichtDatum, dicht: dicht, omschrijving: omschrijving }); location.reload(); }
            catch (e) { fout.textContent = e.message; fout.hidden = false; }
        });
    });

    const leverUrl = @json(route('planning.leverdatum'));
    document.querySelectorAll('.leverknop').forEach(function (knop) {
        const kiezer = knop.parentNode.querySelector('.leverkiezer');
        knop.addEventListener('click', function () {
            try { kiezer.showPicker(); } catch (e) { kiezer.focus(); kiezer.click(); }
        });
        kiezer.addEventListener('change', async function () {
            knop.classList.add('bezig'); fout.hidden = true;
            try {
                const antw = await fetch(leverUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ opdracht: knop.closest('tr').dataset.opdracht, leverdatum: kiezer.value || null }) });
                const d = await antw.json();
                if (!antw.ok) { throw new Error(d.message || 'Opslaan mislukt.'); }
                knop.textContent = d.leverdatum || '—';
                knop.parentNode.querySelector('.telaat').hidden = !d.te_laat;
            } catch (e) {
                fout.textContent = e.message; fout.hidden = false;
            } finally { knop.classList.remove('bezig'); }
        });
    });

    document.querySelectorAll('.montageregel').forEach(function (regel) {
        const knop = regel.querySelector('.montageknop'), kiezer = regel.querySelector('.leverkiezer');
        knop.addEventListener('click', function () { try { kiezer.showPicker(); } catch (e) { kiezer.focus(); kiezer.click(); } });
        kiezer.addEventListener('change', async function () {
            fout.hidden = true;
            try {
                const antw = await fetch(regel.dataset.montageUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ montage_datum: kiezer.value || null, montage_tijd: regel.dataset.tijd || null }) });
                const d = await antw.json();
                if (!antw.ok) { throw new Error(d.message || 'Opslaan mislukt.'); }
                knop.textContent = d.kort ? '🔧 ' + d.kort : '+ montage';
                knop.classList.toggle('gezet', !!d.kort);
                const rij = regel.closest('tr');
                rij.querySelectorAll('td.wk .montage').forEach(function (m) { m.remove(); });
                const cel = d.week && rij.querySelector('.wkcel[data-week="' + d.week + '"]');
                if (cel) { const m = document.createElement('div'); m.className = 'montage'; m.textContent = '🔧 ' + d.kort; cel.parentNode.appendChild(m); }
            } catch (e) { fout.textContent = e.message; fout.hidden = false; }
        });
    });

    document.querySelectorAll('[data-uitklap]').forEach(function (knop) {
        knop.addEventListener('click', function () {
            const rijen = document.querySelector('[data-rijen="anders"]');
            rijen.hidden = !rijen.hidden;
            knop.textContent = rijen.hidden ? 'tonen' : 'verbergen';
        });
    });

    document.querySelectorAll('.wkcel').forEach(function (cel) {
        cel.placeholder = ' ';
        cel.dataset.oud = cel.value;
        cel.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cel.blur(); } });
        cel.addEventListener('change', async function () {
            const rij = cel.closest('tr');
            cel.classList.add('bezig'); cel.classList.remove('fout'); fout.hidden = true;
            try {
                const antw = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ opdracht: rij.dataset.opdracht, week: cel.dataset.week, uren: cel.value }) });
                const d = await antw.json();
                if (!antw.ok) { throw new Error(d.message || 'Opslaan mislukt.'); }
                cel.value = d.uren > 0 ? toon(d.uren) : ''; cel.dataset.oud = cel.value;
                const gepland = rij.querySelector('[data-gepland]');
                gepland.textContent = toon(d.gepland);
                const calc = rij.dataset.calc === '' ? null : parseFloat(rij.dataset.calc);
                gepland.classList.toggle('gelijk', d.gepland > 0 && calc !== null && Math.abs(d.gepland - calc) < 0.05);
                gepland.classList.toggle('afwijkend', d.gepland > 0 && (calc === null || Math.abs(d.gepland - calc) >= 0.05));
                sommen();
            } catch (e) {
                cel.classList.add('fout'); fout.textContent = e.message; fout.hidden = false;
            } finally { cel.classList.remove('bezig'); }
        });
    });
})();
</script>
@endpush

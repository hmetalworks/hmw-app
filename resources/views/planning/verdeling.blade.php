@extends('layouts.app')
@section('titel', 'Verdeling week '.$maandag->isoWeek())
@section('mainklasse', 'vol')
@php
    $g = fn ($u) => rtrim(rtrim(number_format((float) $u, 1, ',', '.'), '0'), ',');
    $wd = ['', 'ma', 'di', 'wo', 'do', 'vr'];
    $dichtTekst = collect($dicht)->map(fn ($o, $d) => $wd[\Carbon\Carbon::parse($d)->dayOfWeekIso].' '.$o)->implode(' · ');
@endphp
@section('inhoud')
<div class="plankop">
    <div>
        <h1>Verdeling week {{ $maandag->isoWeek() }}</h1>
        <p class="zacht">{{ $maandag->locale('nl')->isoFormat('D MMM') }} – {{ $maandag->addDays(4)->locale('nl')->isoFormat('D MMM') }}@if ($dichtTekst) · dicht: {{ $dichtTekst }}@endif</p>
    </div>
    <div class="plannav">
        <a class="knop klein licht" href="{{ route('verdeling.index', ['week' => $vorige]) }}">‹ Week {{ $maandag->subWeek()->isoWeek() }}</a>
        <a class="knop klein licht" href="{{ route('verdeling.index') }}">Deze week</a>
        <a class="knop klein licht" href="{{ route('verdeling.index', ['week' => $volgende]) }}">Week {{ $maandag->addWeek()->isoWeek() }} ›</a>
        <a class="knop klein" href="{{ route('planning.index', ['vanaf' => $sleutel, 'zoom' => 1]) }}">Naar weekplanning</a>
    </div>
</div>
@if ($errors->any()) <p class="melding-fout">{{ $errors->first() }}</p> @endif

<div class="verdeelvlak">
    <section class="teverdelen" data-dropzone="terug">
        <h2>Nog te verdelen</h2>
        <p class="zacht klein">Uren uit de weekplanning die nog bij niemand staan. Sleep een klus naar een medewerker.</p>
        @forelse ($teVerdelen as $k)
            @php $o = $k['opdracht']; @endphp
            <div class="vkaart" draggable="true" data-opdracht="{{ $o->id }}" data-rest="{{ $g($k['uren']) }}" data-naam="{{ $o->nummer }} · {{ $o->relatie_naam }}">
                <div class="vk-kop"><span>{{ $o->nummer }} · {{ $o->relatie_naam ?? '—' }}</span><strong>{{ $g($k['uren']) }} u</strong></div>
                <div class="zacht klein">{{ $o->onderwerp }}</div>
                @if ($o->leverdatum || $o->montage_datum)
                    <div class="klein vk-data">
                        @if ($o->leverdatum) <span>▲ {{ $o->leverdatum->format('d-m') }}</span> @endif
                        @if ($o->montage_datum) <span class="mont">🔧 {{ $o->montageTekst(kort: true) }}</span> @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="leegvak">Niets meer te verdelen deze week. Nieuwe uren plan je in de <a href="{{ route('planning.index', ['vanaf' => $sleutel, 'zoom' => 1]) }}">weekplanning</a>.</p>
        @endforelse
        @if ($verdeeld->isNotEmpty())
            <details class="verdeeldblok">
                <summary>Verdeeld ({{ $verdeeld->count() }})</summary>
                @foreach ($verdeeld as $k)
                    @php $o = $k['opdracht']; $meer = $k['verdeeld'] - $k['gepland'] > 0.05; @endphp
                    <div class="vkaart klaar" draggable="true" data-opdracht="{{ $o->id }}" data-rest="" data-naam="{{ $o->nummer }} · {{ $o->relatie_naam }}">
                        <div class="vk-kop"><span>{{ $o->nummer }} · {{ $o->relatie_naam ?? '—' }}</span></div>
                        <div class="zacht klein">{{ $o->onderwerp }}</div>
                        <div @class(['klein', 'vk-stand', 'meer' => $meer])>{{ $g($k['verdeeld']) }} / {{ $g($k['gepland']) }} u verdeeld @if ($meer) · meer dan gepland @endif</div>
                    </div>
                @endforeach
                <p class="zacht klein">Loopt een klus uit? Sleep hem nog een keer naar iemand en vul de extra uren in. De weekplanning verandert daar niet door.</p>
            </details>
        @endif
        <p class="zacht klein uitleg">Een klus mag over meer mensen: sleep hem nog een keer en kies het aantal uur. De uren komen op de dagen met ruimte (montagedag eerst); daarna per dag aan te passen.</p>
    </section>

    @if ($kolommen->isEmpty())
        <section class="geenmensen">
            <p>Nog niemand in de capaciteit. Voeg je mensen toe onder <a href="{{ route('planning.index', ['vanaf' => $sleutel]) }}#capaciteit">Planning › Capaciteit</a>.</p>
        </section>
    @else
    <div class="schuifvak"><div class="kolommen">
        @foreach ($kolommen as $c)
            @php
                $over = $c['ingepland'] - $c['beschikbaar'];
                $p = $c['beschikbaar'] > 0 ? min(100, $c['ingepland'] / $c['beschikbaar'] * 100) : ($c['ingepland'] > 0 ? 100 : 0);
            @endphp
            <section class="mkolom" data-dropzone="{{ $c['mens']->id }}" data-beschikbaar="{{ $c['beschikbaar'] }}" data-naam="{{ $c['mens']->naam }}">
                <div class="mk-kop">
                <div>
                    <div class="mk-naam">{{ $c['mens']->naam }}</div>
                    <div class="zacht klein">{{ $c['mens']->soort === 'zzp' ? 'Zzp' : 'Vast' }}@if ($c['mens']->notitie) · {{ $c['mens']->notitie }}@endif</div>
                </div>
                <div class="mk-balk"><div @class(['mk-vul', 'vol' => $over > 0.05, 'bijna' => $over <= 0.05 && $p >= 85]) style="width: {{ round($p) }}%"></div></div>
                <div class="klein"><span data-ingepland>{{ $g($c['ingepland']) }}</span> / {{ $g($c['beschikbaar']) }} u</div>
                <div class="klein teveel" data-teveel @if ($over <= 0.05) hidden @endif>{{ $g(max(0, $over)) }} u te veel ingepland</div>
                </div>

                @foreach ($c['klussen'] as $k)
                    @php $o = $k['opdracht']; @endphp
                    <div class="vkaart bij" data-opdracht="{{ $o->id }}" data-mens="{{ $c['mens']->id }}">
                        <div class="vk-kop"><span>{{ $o->nummer }} · {{ $o->relatie_naam ?? '—' }}</span><strong><span data-kaarttotaal>{{ $g($k['uren']) }}</span> u</strong></div>
                        <div class="zacht klein">{{ $o->onderwerp }}</div>
                        <div class="vk-dagen">
                            @foreach ($dagen as $d)
                                @php $dk = $d->toDateString(); $u = $k['dagen'][$dk] ?? null; @endphp
                                <label @class(['vk-dag', 'dicht' => isset($dicht[$dk]), 'montage' => $o->montage_datum?->toDateString() === $dk])>
                                    <span>{{ $wd[$d->dayOfWeekIso] }}</span>
                                    @if (isset($dicht[$dk])) <span>–</span>
                                    @else <input class="dagcel" inputmode="decimal" autocomplete="off" data-datum="{{ $dk }}" value="{{ $u ? $g($u) : '' }}" aria-label="{{ $o->nummer }} {{ $c['mens']->naam }} {{ $wd[$d->dayOfWeekIso] }}"> @endif
                                </label>
                            @endforeach
                        </div>
                        <form method="post" action="{{ route('verdeling.weghalen') }}" class="vk-weg">@csrf @method('delete')
                            <input type="hidden" name="opdracht" value="{{ $o->id }}"><input type="hidden" name="mens" value="{{ $c['mens']->id }}"><input type="hidden" name="week" value="{{ $sleutel }}">
                            <button class="linkknop" title="Terug naar Nog te verdelen">weghalen</button>
                        </form>
                    </div>
                @endforeach
                <div class="sleephier">Sleep een klus hierheen</div>
            </section>
        @endforeach
    </div></div>
    @endif
</div>

<form method="post" action="{{ route('verdeling.toewijzen') }}" id="toewijzen" hidden>@csrf
    <input type="hidden" name="opdracht"><input type="hidden" name="mens"><input type="hidden" name="uren"><input type="hidden" name="week" value="{{ $sleutel }}">
</form>
<p class="melding-fout" id="planfout" hidden></p>
@endsection

@push('stijl')
<style>
    .plankop { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 18px; }
    .plankop h1 { margin: 0; } .plankop p { margin: 4px 0 0; }
    .plannav { display: flex; gap: 8px; flex-wrap: wrap; }
    .plannav .knop { box-sizing: border-box; height: 36px; display: inline-flex; align-items: center; padding: 0 14px; line-height: 1; }
    /* Links een vast blok "Nog te verdelen"; rechts een eigen vak met alle medewerkers naast elkaar dat schuift. */
    .verdeelvlak { display: flex; gap: 16px; align-items: flex-start; }
    .schuifvak { flex: 1 1 0; min-width: 0; overflow: auto; max-height: calc(100vh - 150px); overscroll-behavior: contain; padding-bottom: 4px; }
    .teverdelen { flex: 0 0 250px; max-height: calc(100vh - 150px); overflow-y: auto; box-sizing: border-box; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
    .teverdelen h2 { margin: 0; font-size: 15px; }
    .teverdelen p { margin: 0; }
    .teverdelen .uitleg { border-top: 1px solid #eef0f3; padding-top: 10px; }
    .leegvak { font-size: 13px; color: #4b5563; }
    .verdeeldblok { border-top: 1px solid #eef0f3; padding-top: 10px; display: flex; flex-direction: column; gap: 8px; }
    .verdeeldblok summary { cursor: pointer; font-weight: 600; font-size: 14px; color: #374151; }
    .verdeeldblok[open] summary { margin-bottom: 8px; }
    .verdeeldblok .vkaart { margin-bottom: 8px; }
    .vkaart.klaar { border-left-color: #15803d; }
    .vk-stand { color: #15803d; font-weight: 600; } .vk-stand.meer { color: #b45309; }
    .kolommen { display: flex; gap: 12px; align-items: stretch; }
    .mkolom { flex: 0 0 230px; width: 230px; min-width: 0; max-width: 230px; box-sizing: border-box; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 10px; padding: 0 12px 12px;
        display: flex; flex-direction: column; gap: 8px; }
    .mk-kop { position: sticky; top: 0; z-index: 2; background: inherit; padding: 12px 0 8px; margin-bottom: -4px;
        display: flex; flex-direction: column; gap: 8px; border-bottom: 1px solid #e5e7eb; }
    .mkolom.erboven .mk-kop { background: #eff6ff; }
    .mkolom.erboven, .teverdelen.erboven { border-color: #1d4ed8; background: #eff6ff; }
    .mk-naam { font-weight: 600; font-size: 15px; }
    .mk-balk { height: 8px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
    .mk-vul { height: 8px; background: #15803d; } .mk-vul.bijna { background: #b45309; } .mk-vul.vol { background: #b91c1c; }
    .teveel { color: #b91c1c; font-weight: 600; } [data-teveel][hidden] { display: none; }
    .vkaart { min-width: 0; overflow-wrap: anywhere; background: #fff; border: 1px solid #d1d5db; border-left: 4px solid #1d4ed8; border-radius: 8px; padding: 8px 10px; display: flex; flex-direction: column; gap: 2px; }
    .vkaart[draggable=true] { cursor: grab; }
    .vkaart.sleept { opacity: .4; }
    .vk-kop { display: flex; justify-content: space-between; gap: 6px; font-size: 13px; }
    .vk-kop strong { white-space: nowrap; }
    .vk-kop span { font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vk-data { display: flex; gap: 8px; color: #b45309; font-weight: 600; } .vk-data .mont { color: #6d28d9; }
    .vk-dagen { display: flex; gap: 3px; margin-top: 6px; }
    .vk-dag { flex: 1; min-width: 0; text-align: center; border-radius: 5px; padding: 2px 0; font-size: 11px; background: #f3f4f6; color: #6b7280; display: flex; flex-direction: column; align-items: center; }
    .vk-dag.montage { background: #ede9fe; color: #6d28d9; }
    .vk-dag.dicht { background: #fef2f2; color: #991b1b; }
    .dagcel { width: 100%; max-width: 38px; box-sizing: border-box; text-align: center; border: 1px solid transparent; border-radius: 4px; background: transparent; font: inherit; font-size: 12px; font-weight: 600; color: #1e3a8a; padding: 1px 0; }
    .dagcel:hover, .dagcel:focus { border-color: #93c5fd; background: #fff; }
    .vk-dag:has(.dagcel:not(:placeholder-shown)) { background: #dbeafe; color: #1e3a8a; }
    .vk-weg { text-align: right; } .vk-weg .linkknop { font-size: 11px; color: #9ca3af; }
    .sleephier { border: 2px dashed #cbd5e1; border-radius: 8px; padding: 14px 10px; text-align: center; font-size: 12px; color: #4b5563; }
    .geenmensen { flex: 1 1 400px; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px; }
    .melding-fout { color: #991b1b; }
</style>
@endpush

@push('script')
<script>
(function () {
    const token = @json(csrf_token());
    const getal = (t) => { const n = parseFloat(String(t).replace(',', '.')); return isNaN(n) ? 0 : n; };
    const toon = (n) => (Math.round(n * 10) / 10).toLocaleString('nl-NL', { maximumFractionDigits: 1 });
    const fout = document.getElementById('planfout');
    const vorm = document.getElementById('toewijzen');
    let gesleept = null;

    document.querySelectorAll('.vkaart[draggable=true]').forEach(function (k) {
        k.addEventListener('dragstart', function (e) { gesleept = k; k.classList.add('sleept'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', k.dataset.opdracht); });
        k.addEventListener('dragend', function () { k.classList.remove('sleept'); gesleept = null; });
    });
    // Tijdens slepen bij de rand vanzelf meeschuiven (links naast "Nog te verdelen", rechts, boven en onder).
    const vlak = document.querySelector('.schuifvak');
    if (vlak) {
        vlak.addEventListener('dragover', function (e) {
            if (!gesleept) { return; }
            const r = vlak.getBoundingClientRect(), links = r.left, rand = 60;
            if (e.clientX > r.right - rand) { vlak.scrollLeft += 18; } else if (e.clientX < links + rand && vlak.scrollLeft > 0) { vlak.scrollLeft -= 18; }
            if (e.clientY > r.bottom - rand) { vlak.scrollTop += 14; } else if (e.clientY < r.top + rand) { vlak.scrollTop -= 14; }
        });
    }
    document.querySelectorAll('.mkolom').forEach(function (z) {
        z.addEventListener('dragover', function (e) { if (gesleept) { e.preventDefault(); z.classList.add('erboven'); } });
        z.addEventListener('dragleave', function () { z.classList.remove('erboven'); });
        z.addEventListener('drop', function (e) {
            e.preventDefault(); z.classList.remove('erboven');
            if (!gesleept) { return; }
            const vraag = gesleept.dataset.rest ? 'Hoeveel uur van ' : 'Hoeveel uur extra van ';
            const uren = prompt(vraag + gesleept.dataset.naam + ' naar ' + z.dataset.naam + '?', gesleept.dataset.rest);
            if (uren === null || getal(uren) <= 0) { return; }
            vorm.opdracht.value = gesleept.dataset.opdracht; vorm.mens.value = z.dataset.dropzone; vorm.uren.value = uren;
            vorm.submit();
        });
    });

    function herreken(kolom) {
        let totaal = 0;
        kolom.querySelectorAll('.vkaart.bij').forEach(function (k) {
            let som = 0;
            k.querySelectorAll('.dagcel').forEach(function (i) { som += getal(i.value); });
            k.querySelector('[data-kaarttotaal]').textContent = toon(som);
            totaal += som;
        });
        const bes = parseFloat(kolom.dataset.beschikbaar);
        kolom.querySelector('[data-ingepland]').textContent = toon(totaal);
        const over = totaal - bes, p = bes > 0 ? Math.min(100, totaal / bes * 100) : (totaal > 0 ? 100 : 0);
        const vul = kolom.querySelector('.mk-vul');
        vul.style.width = Math.round(p) + '%';
        vul.classList.toggle('vol', over > 0.05); vul.classList.toggle('bijna', over <= 0.05 && p >= 85);
        const tv = kolom.querySelector('[data-teveel]');
        tv.hidden = over <= 0.05; tv.textContent = toon(Math.max(0, over)) + ' u te veel ingepland';
    }

    document.querySelectorAll('.dagcel').forEach(function (cel) {
        cel.placeholder = ' ';
        cel.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cel.blur(); } });
        cel.addEventListener('focus', function () { cel.select(); });
        cel.addEventListener('change', async function () {
            const kaart = cel.closest('.vkaart'); fout.hidden = true;
            try {
                const antw = await fetch(@json(route('verdeling.dag')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ opdracht: kaart.dataset.opdracht, mens: kaart.dataset.mens, datum: cel.dataset.datum, uren: cel.value }) });
                const d = await antw.json();
                if (!antw.ok) { throw new Error(d.message || 'Opslaan mislukt.'); }
                cel.value = d.uren > 0 ? toon(d.uren) : '';
                herreken(cel.closest('.mkolom'));
            } catch (e) { fout.textContent = e.message; fout.hidden = false; }
        });
    });
})();
</script>
@endpush

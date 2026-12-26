@extends('layouts.app')
@section('titel', 'Materiaalprijzen')
@section('mainklasse', 'vol')
@section('inhoud')
<style>
    .tabs { display: flex; gap: 24px; border-bottom: 1px solid var(--rand); margin-bottom: 12px; }
    .tabs button { background: none; border: 0; border-bottom: 3px solid transparent; padding: 10px 4px; font: inherit; font-size: 15px; color: var(--zacht); cursor: pointer; width: auto; }
    .tabs button.aan { color: var(--tekst); font-weight: 700; border-bottom-color: var(--zwart); }
    .tabs .tel, .filters .tel { font-size: 12px; font-weight: 500; opacity: .75; }
    .filters button { padding: .45rem .8rem; border: 1px solid var(--rand); background: #fff; border-radius: 999px; color: var(--tekst); font: inherit; font-size: 13px; cursor: pointer; width: auto; }
    .filters button.aan { background: var(--zwart); border-color: var(--zwart); color: #fff; font-weight: 600; }
    .filters button[disabled] { opacity: .4; cursor: default; }
    tr.dikte td { background: #f3f4f6; font-weight: 600; font-size: 13px; }
    .prijs { font-weight: 700; }
    .tag { display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 11px; font-weight: 600; margin-left: 4px; }
    .tag.oud { background: #fef3c7; color: #92400e; }
    .tag.nieuw { background: #dcfce7; color: #166534; }
    .inlezen { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .inlezen input[type=file] { width: auto; max-width: 16rem; }
</style>

<div class="kop">
    <div>
        <h1>Materiaalprijzen</h1>
        <p class="zacht" style="margin:.2rem 0 0">Inkoopprijzen uit de orderbevestigingen van Fisher en MCB (Prijsoverzicht.xlsx), excl. btw.
            @if ($bijgewerkt) {{ $bijgewerkt }}. @endif
            @if ($ingelezen) Ingelezen {{ $ingelezen }}. @endif</p>
    </div>
    <form class="inlezen" method="post" action="{{ route('materiaalprijzen.inlezen') }}" enctype="multipart/form-data">
        @csrf
        <label for="bestand" class="zacht" style="margin:0">Prijsoverzicht.xlsx</label>
        <input type="file" id="bestand" name="bestand" accept=".xlsx" required>
        <button type="submit" class="knop klein licht">Inlezen</button>
    </form>
</div>
@error('bestand') <p class="fout" style="background:#fee2e2; padding:10px 12px; border-radius:8px">{{ $message }}</p> @enderror

@if ($aantal === 0)
    <div class="kaart"><p>Nog geen materiaalprijzen. Kies hierboven <strong>Prijsoverzicht.xlsx</strong> (SharePoint › Fisher en MCB extract) en klik Inlezen.</p></div>
@else
<div class="zoekbalk" role="search">
    <input type="search" id="zoek" placeholder='Zoek op materiaal, dikte, maat of ordernummer, bijv. "316 3mm" of "VK-2645018"' aria-label="Zoeken" autofocus>
    <span class="zacht" id="resultaat" aria-live="polite"></span>
</div>

<div class="tabs" role="tablist">
    @foreach ($tabs as $soort => $tab)
        <button type="button" role="tab" data-tab="{{ $soort }}" @class(['aan' => $loop->first]) aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $tab['naam'] }} ({{ $tab['eenheid'] }}) <span class="tel"></span></button>
    @endforeach
</div>

<nav class="filters" aria-label="Materiaal" style="margin-bottom:12px">
    <button type="button" data-materiaal="" class="aan">Alles <span class="tel"></span></button>
    @foreach ($materialen as $m)
        <button type="button" data-materiaal="{{ $m }}">{{ $m }} <span class="tel"></span></button>
    @endforeach
</nav>

@foreach ($tabs as $soort => $tab)
<div class="kaart tabel" data-paneel="{{ $soort }}" @if (! $loop->first) hidden @endif>
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Materiaal</th><th>Omschrijving</th><th>Afmeting</th><th class="getal">{{ $tab['eenheid'] }}</th><th>Datum</th><th>Leverancier</th><th>Ordernr</th></tr></thead>
        @foreach ($tab['groepen'] as $kop => $rijen)
        <tbody>
            <tr class="dikte"><td colspan="7">{{ $kop }}</td></tr>
            @foreach ($rijen as $p)
                <tr class="rij" data-materiaal="{{ $p->materiaal }}" data-dikte="{{ $p->dikte_mm }}"
                    data-zoek="{{ mb_strtolower(implode(' ', [$p->materiaal, $p->groep, $p->omschrijving, $p->dimensies, $p->leverancier, $p->ordernummer])) }}">
                    <td style="white-space:nowrap">{{ $p->materiaal }}</td>
                    <td>{{ $p->omschrijving }}</td>
                    <td style="white-space:nowrap">{{ $p->dimensies }}</td>
                    <td class="getal prijs">{{ $p->prijsTekst() }}</td>
                    <td style="white-space:nowrap">
                        @if ($p->datum) {{ $p->datum->format('d-m-Y') }} @else <span class="zacht">onbekend</span> @endif
                        @if ($p->leeftijd() === 'oud') <span class="tag oud">&gt; 1 jaar</span> @elseif ($p->leeftijd() === 'nieuw') <span class="tag nieuw">nieuw</span> @endif
                    </td>
                    <td>{{ $p->leverancier }}</td>
                    <td style="white-space:nowrap">@if ($p->orderLink())<a href="{{ $p->orderLink() }}" target="_blank" rel="noopener" title="Orderbevestiging zoeken in SharePoint">{{ $p->ordernummer }}</a>@else{{ $p->ordernummer }}@endif</td>
                </tr>
            @endforeach
        </tbody>
        @endforeach
    </table>
    </div>
    <p class="zacht leeg" style="padding:12px 16px; margin:0" hidden>Niets gevonden.</p>
</div>
@endforeach

<script>
(() => {
    let tab = 'plaat', materiaal = '';
    const zoek = document.getElementById('zoek');
    const rijen = [...document.querySelectorAll('tr.rij')];

    // "316 3mm" → elk woord moet passen; "3mm" of "3 mm" = precies die dikte.
    const voorwaarden = () => zoek.value.toLowerCase().replace(/(\d)\s+mm\b/g, '$1mm').split(/\s+/).filter(Boolean).map(w => {
        const mm = w.match(/^(\d+(?:[.,]\d+)?)mm$/);
        return mm ? r => r.dataset.dikte !== '' && parseFloat(r.dataset.dikte) === parseFloat(mm[1].replace(',', '.'))
                  : r => r.dataset.zoek.includes(w);
    });

    const toon = () => {
        const v = voorwaarden();
        const past = r => v.every(f => f(r));
        const tel = {plaat: 0, profiel: 0}, perMateriaal = {};
        let zichtbaar = 0;
        for (const r of rijen) {
            const soort = r.closest('[data-paneel]').dataset.paneel;
            const ok = past(r);
            if (ok) tel[soort]++;
            if (ok && soort === tab) perMateriaal[r.dataset.materiaal] = (perMateriaal[r.dataset.materiaal] || 0) + 1;
            const aan = ok && soort === tab && (!materiaal || r.dataset.materiaal === materiaal);
            r.hidden = !aan;
            if (aan) zichtbaar++;
        }
        document.querySelectorAll('[data-paneel]').forEach(p => {
            p.hidden = p.dataset.paneel !== tab;
            p.querySelectorAll('tbody').forEach(b => b.hidden = !b.querySelector('tr.rij:not([hidden])'));
            p.querySelector('.leeg').hidden = zichtbaar > 0;
        });
        document.querySelectorAll('[data-tab]').forEach(b => {
            b.classList.toggle('aan', b.dataset.tab === tab);
            b.setAttribute('aria-selected', b.dataset.tab === tab);
            b.querySelector('.tel').textContent = tel[b.dataset.tab];
        });
        document.querySelectorAll('[data-materiaal]').forEach(b => {
            if (b.tagName !== 'BUTTON') return;
            const n = b.dataset.materiaal ? (perMateriaal[b.dataset.materiaal] || 0) : tel[tab];
            b.querySelector('.tel').textContent = n;
            b.classList.toggle('aan', b.dataset.materiaal === materiaal);
            b.disabled = n === 0 && b.dataset.materiaal !== materiaal;
        });
        document.getElementById('resultaat').textContent = zichtbaar === 1 ? '1 prijs' : zichtbaar + ' prijzen';
    };

    zoek.addEventListener('input', toon);
    document.querySelectorAll('[data-tab]').forEach(b => b.addEventListener('click', () => { tab = b.dataset.tab; materiaal = ''; toon(); }));
    document.querySelectorAll('button[data-materiaal]').forEach(b => b.addEventListener('click', () => { materiaal = b.dataset.materiaal; toon(); }));
    toon();
})();
</script>
@endif
@endsection

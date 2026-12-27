@extends('layouts.app')
@section('titel', 'Planning')
@section('mainklasse', 'vol')
@php
    use App\Models\Planning;
    $g = fn ($u) => $u === null ? '—' : rtrim(rtrim(number_format((float) $u, 1, ',', '.'), '0'), ',');
    $sleutels = array_map(fn ($m) => Planning::sleutel($m), $weken);
@endphp
@section('inhoud')
<div class="plankop">
    <div>
        <h1>Planning per werkweek</h1>
        <p class="zacht">Vul per klus in hoeveel uur je in een week wilt maken. Eerstvolgende levering bovenaan · ▲ = leverweek.</p>
    </div>
    <div class="plannav">
        <a class="knop klein licht" href="{{ route('planning.index', ['vanaf' => $eerder]) }}">‹ Eerder</a>
        <a class="knop klein licht" href="{{ route('planning.index') }}">Deze week</a>
        <a class="knop klein licht" href="{{ route('planning.index', ['vanaf' => $later]) }}">Later ›</a>
    </div>
</div>

<div class="weekkaarten">
    @foreach ($weken as $m)
        @php
            $k = Planning::sleutel($m);
            $b = \App\Planning\Weekplanning::bezetting($benodigd[$k], $beschikbaar[$k]);
        @endphp
        <div @class(['weekkaart', 'dicht' => $b['kleur'] === 'dicht', 'nu' => $k === $dezeWeek]) data-weekkaart="{{ $k }}">
            <div class="wk-kop"><strong>Week {{ $m->isoWeek() }}</strong><span class="zacht">{{ $m->locale('nl')->isoFormat('D MMM') }}</span></div>
            <div class="wk-balk"><div class="wk-vul {{ $b['kleur'] }}" style="width: {{ min(100, $b['procent']) }}%"></div></div>
            <div class="wk-cijfers"><span><span data-benodigd>{{ $g($benodigd[$k]) }}</span> / {{ $g($beschikbaar[$k]) }} u</span><strong class="wk-label {{ $b['kleur'] }}">{{ $b['label'] }}</strong></div>
        </div>
    @endforeach
</div>

<section class="planblok">
    <div class="planblok-kop"><h2>Klussen</h2><span class="zacht klein">{{ $klussen->count() }} open opdrachten · typ uren in een week, opslaan gaat vanzelf</span></div>
    <div class="planscroll">
    <table class="plantabel">
        <thead><tr>
            <th>Order</th><th>Klant / klus</th><th>Leverdatum</th>
            <th class="getal">Calc</th><th class="getal">Gepland</th><th class="getal">Geklokt</th>
            @foreach ($weken as $m)
                <th @class(['wk', 'nu' => Planning::sleutel($m) === $dezeWeek])>Wk {{ $m->isoWeek() }}</th>
            @endforeach
        </tr></thead>
        <tbody>
        @forelse ($klussen as $k)
            @php $o = $k['opdracht']; @endphp
            <tr data-opdracht="{{ $o->id }}" data-calc="{{ $k['calc'] ?? '' }}">
                <td><a href="{{ route('opdrachten.show', $o->nummer) }}">{{ $o->nummer }}</a></td>
                <td class="klus"><div class="klant">{{ $o->relatie_naam ?? '—' }}</div><div class="zacht klein">{{ $o->onderwerp }}</div></td>
                <td class="nowrap">{{ $o->leverdatum?->format('d-m-Y') ?? '—' }}
                    @if ($k['te_laat']) <span class="telaat">te laat</span> @endif</td>
                <td class="getal">{{ $k['calc'] === null ? 'nacalc.' : $g($k['calc']) }}</td>
                <td class="getal"><span data-gepland @class(['gelijk' => $k['gepland'] > 0 && $k['calc'] !== null && abs($k['gepland'] - $k['calc']) < 0.05, 'afwijkend' => $k['gepland'] > 0 && ($k['calc'] === null || abs($k['gepland'] - $k['calc']) >= 0.05)])>{{ $g($k['gepland']) }}</span></td>
                <td class="getal">{{ $g($k['geklokt']) }}</td>
                @foreach ($sleutels as $s)
                    @php $u = $k['per_week'][$s] ?? null; @endphp
                    <td @class(['wk', 'nu' => $s === $dezeWeek])>
                        <input class="wkcel" inputmode="decimal" autocomplete="off" data-week="{{ $s }}" value="{{ $u ? $g($u) : '' }}" aria-label="Uren {{ $o->nummer }} week {{ (int) substr($s, 5) }}">
                        @if ($k['leverweek'] === $s) <div class="lever">▲ lever</div> @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ 6 + count($weken) }}" class="zacht">Geen open opdrachten.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr><td colspan="6">Benodigd</td>@foreach ($sleutels as $s)<td class="wk" data-som-benodigd="{{ $s }}">{{ $g($benodigd[$s]) }}</td>@endforeach</tr>
            <tr><td colspan="6">Beschikbaar <span class="zacht klein">(actieve medewerkers × werkdag; aanpassen per dag volgt in 6b)</span></td>@foreach ($sleutels as $s)<td class="wk" data-beschikbaar="{{ $beschikbaar[$s] }}">{{ $g($beschikbaar[$s]) }}</td>@endforeach</tr>
            <tr><td colspan="6">Over</td>@foreach ($sleutels as $s)@php $over = $beschikbaar[$s] - $benodigd[$s]; @endphp<td @class(['wk', 'tekort' => $over < 0, 'ruimte' => $over >= 0]) data-over="{{ $s }}">{{ $g($over) }}</td>@endforeach</tr>
        </tfoot>
    </table>
    </div>
</section>
<p class="melding-fout" id="planfout" hidden></p>
@endsection

@push('stijl')
<style>
    .plankop { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; }
    .plankop h1 { margin: 0; }
    .plankop p { margin: 4px 0 0; }
    .plannav { display: flex; gap: 8px; }
    .weekkaarten { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; margin: 18px 0; }
    .weekkaart { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; }
    .weekkaart.nu { border-color: #1d4ed8; }
    .weekkaart.dicht { border-style: dashed; background: #f9fafb; color: #6b7280; }
    .wk-kop, .wk-cijfers { display: flex; justify-content: space-between; gap: 6px; font-size: 12px; }
    .wk-kop strong { font-size: 14px; }
    .wk-balk { height: 8px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
    .wk-vul { height: 8px; }
    .wk-vul.rustig { background: #15803d; } .wk-vul.bezet { background: #d97706; } .wk-vul.vol { background: #b91c1c; }
    .wk-label.rustig { color: #15803d; } .wk-label.bezet { color: #b45309; } .wk-label.vol { color: #b91c1c; } .wk-label.dicht { color: #6b7280; }
    .planblok { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; }
    .planblok-kop { padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .planblok-kop h2 { margin: 0; font-size: 16px; }
    .planscroll { overflow-x: auto; }
    .plantabel { width: 100%; min-width: 1100px; border-collapse: collapse; font-size: 13px; }
    .plantabel th { text-align: left; font-weight: 600; color: #4b5563; font-size: 12px; padding: 9px 8px; border-bottom: 1px solid #e5e7eb; background: #f9fafb; }
    .plantabel td { padding: 6px 8px; border-bottom: 1px solid #eef0f3; vertical-align: middle; }
    .plantabel .getal { text-align: right; white-space: nowrap; }
    .plantabel .wk { text-align: center; width: 64px; }
    .plantabel .wk.nu { background: #eff6ff; }
    .plantabel .klus .klant { font-weight: 500; }
    .plantabel tfoot td { background: #f9fafb; font-size: 12px; font-weight: 600; }
    .plantabel tfoot .tekort { color: #b91c1c; } .plantabel tfoot .ruimte { color: #166534; }
    .wkcel { width: 52px; box-sizing: border-box; text-align: center; padding: 4px; border: 1px solid #e5e7eb; border-radius: 6px; font: inherit; background: #fff; }
    .wkcel:not(:placeholder-shown) { background: #dbeafe; color: #1e3a8a; font-weight: 600; border-color: #bfdbfe; }
    .wkcel.bezig { opacity: .5; } .wkcel.fout { border-color: #b91c1c; background: #fee2e2; }
    .lever { font-size: 11px; color: #b45309; font-weight: 600; margin-top: 2px; white-space: nowrap; }
    .telaat { padding: 2px 6px; border-radius: 5px; background: #fee2e2; color: #991b1b; font-size: 11px; font-weight: 600; }
    [data-gepland].gelijk { color: #166534; font-weight: 600; } [data-gepland].afwijkend { color: #92400e; font-weight: 600; }
    .melding-fout { color: #991b1b; }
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

    function sommen() {
        document.querySelectorAll('[data-som-benodigd]').forEach(function (td) {
            const w = td.dataset.somBenodigd;
            let som = 0;
            document.querySelectorAll('.wkcel[data-week="' + w + '"]').forEach(function (i) { som += getal(i.value); });
            td.textContent = toon(som);
            const idx = Array.from(td.parentNode.children).indexOf(td);
            const bes = parseFloat(td.closest('tfoot').rows[1].children[idx].dataset.beschikbaar);
            const over = td.closest('tfoot').rows[2].children[idx];
            over.textContent = toon(bes - som);
            over.classList.toggle('tekort', bes - som < 0); over.classList.toggle('ruimte', bes - som >= 0);
            const kaart = document.querySelector('[data-weekkaart="' + w + '"]');
            if (kaart) {
                kaart.querySelector('[data-benodigd]').textContent = toon(som);
                const p = bes > 0 ? som / bes * 100 : 0;
                const kleur = bes <= 0 ? 'dicht' : p >= 95 ? 'vol' : p >= 75 ? 'bezet' : 'rustig';
                const vul = kaart.querySelector('.wk-vul'); vul.className = 'wk-vul ' + kleur; vul.style.width = Math.min(100, Math.round(p)) + '%';
                const label = kaart.querySelector('.wk-label'); label.className = 'wk-label ' + kleur;
                label.textContent = { dicht: 'Geen mensen', vol: 'Vol', bezet: 'Goed bezet', rustig: 'Rustig' }[kleur];
            }
        });
    }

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

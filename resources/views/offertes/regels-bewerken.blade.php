{{-- Regels van een groep, bewerkbaar zoals in Gripp. Velden slaan vanzelf op bij verlaten. Verwacht: $offerte, $groep, $producten, $eenheden. --}}
@use('App\Support\Bedrag')
@php($euro = fn (int $c) => number_format($c / 100, 2, ',', '.'))
<div class="regellijst" data-groep="{{ $groep->id }}">
    @foreach ($groep->regels as $regel)
        <div class="rij @if ($regel->isLeeg()) leeg @endif" id="regel-{{ $regel->id }}"
             data-regel data-url="{{ route('offertes.regels.update', [$offerte->nummer, $regel->id]) }}">
            <div class="rij-tekst">
                <div class="rij-naam">{{ $regel->product_naam ?? 'Vrije regel' }}@if ($regel->product_nummer) <span class="zacht">({{ $regel->product_nummer }})</span>@endif</div>
                <textarea name="omschrijving" rows="1" class="stil" placeholder="Omschrijving…" aria-label="Omschrijving">{{ $regel->omschrijving }}</textarea>
            </div>
            <div class="rij-aantal">
                <input type="text" name="aantal" inputmode="decimal" aria-label="Aantal" value="{{ Bedrag::getal((string) $regel->aantal, 10) }}">
                <select name="eenheid" aria-label="Eenheid">
                    @foreach (collect($eenheden)->push($regel->eenheid)->filter()->unique() as $e)
                        <option value="{{ $e }}" @selected($e === $regel->eenheid)>{{ $e }}</option>
                    @endforeach
                </select>
            </div>
            <div class="rij-bedrag" data-ververs="regel-{{ $regel->id }}">
                <strong data-regel-totaal>{{ Bedrag::tekst($regel->totaalCent()) }}</strong>
                <div class="klein zacht">à {{ Bedrag::tekst($regel->verkoopprijs_cent) }}@if ((float) $regel->korting_procent != 0) <span class="korting">−{{ Bedrag::getal((string) $regel->korting_procent) }}%</span>@endif</div>
                @if ($regel->inkoopprijs_cent !== 0)
                    @php($inkoop = (int) round((float) $regel->aantal * $regel->inkoopprijs_cent))
                    <div class="klein zacht intern">Inkoop: {{ Bedrag::tekst($inkoop) }}<br>Marge: {{ Bedrag::tekst($regel->totaalCent() - $inkoop) }}@if ($regel->totaalCent() > 0) ({{ round(($regel->totaalCent() - $inkoop) / $regel->totaalCent() * 100) }}%)@endif</div>
                @endif
            </div>
            <div class="rij-acties">
                <button type="button" class="icoon" data-prijzen title="Prijzen en korting" aria-label="Prijzen en korting">✎</button>
                <button type="submit" class="icoon" form="dup-regel-{{ $regel->id }}" title="Regel dupliceren" aria-label="Regel dupliceren">⧉</button>
                <button type="submit" class="icoon" form="weg-regel-{{ $regel->id }}" title="Regel verwijderen" aria-label="Regel verwijderen">🗑</button>
            </div>
            <div class="rij-prijzen" hidden>
                <label>Verkoop € <input type="text" name="verkoop" inputmode="decimal" value="{{ $euro($regel->verkoopprijs_cent) }}"></label>
                <label>Inkoop € <input type="text" name="inkoop" inputmode="decimal" value="{{ $euro($regel->inkoopprijs_cent) }}"></label>
                <label>Korting % <input type="text" name="korting" inputmode="decimal" class="smal" value="{{ Bedrag::getal((string) $regel->korting_procent) }}"></label>
            </div>
            <div class="rij-melding" hidden></div>
        </div>
        <form id="dup-regel-{{ $regel->id }}" method="post" action="{{ route('offertes.regels.dupliceren', [$offerte->nummer, $regel->id]) }}" hidden>@csrf</form>
        <form id="weg-regel-{{ $regel->id }}" method="post" action="{{ route('offertes.regels.destroy', [$offerte->nummer, $regel->id]) }}" hidden
              data-bevestig="Regel '{{ $regel->product_naam ?? 'vrije regel' }}' verwijderen?">@csrf @method('delete')</form>
    @endforeach
</div>
<div class="regelknoppen">
    <form method="post" action="{{ route('offertes.regels.store', [$offerte->nummer, $groep->id]) }}" class="productform">
        @csrf
        <select name="product" aria-label="Product" required>
            <option value="">Product kiezen…</option>
            @foreach ($producten as $p)
                <option value="{{ $p->nummer }}">{{ $p->naam }} ({{ $p->nummer }})</option>
            @endforeach
        </select>
        <button type="submit" class="knop klein licht">+ Product</button>
    </form>
    <form method="post" action="{{ route('offertes.regels.store', [$offerte->nummer, $groep->id]) }}">
        @csrf
        <button type="submit" class="knop klein licht">+ Vrije regel</button>
    </form>
    <span class="zacht klein" data-opslaan-status></span>
</div>
@once
@push('stijl')
<style>
    .regellijst { display: flex; flex-direction: column; }
    .rij { display: grid; grid-template-columns: minmax(0, 1fr) 13.5rem 9.5rem 5.5rem; gap: 4px 12px; padding: 10px 12px 10px 28px; border-bottom: 1px solid #eef0f3; align-items: start; }
    .rij.leeg { background: #f6f7f9; }
    .rij:hover { background: #f8fbff; }
    .rij-naam { font-weight: 600; font-size: 14px; }
    textarea.stil { width: 100%; border: 1px solid transparent; background: transparent; resize: none; overflow: hidden; font-size: 12.5px; color: #4b5563; line-height: 1.45; padding: 2px 4px; margin-left: -5px; border-radius: 4px; font-family: inherit; }
    textarea.stil:hover { border-color: #e5e7eb; }
    textarea.stil:focus { border-color: #93c5fd; background: #fff; outline: none; }
    .rij-aantal { display: flex; gap: 6px; align-items: center; }
    .rij-aantal input { width: 6rem; text-align: right; padding: 5px 8px; font-size: 14px; border: 1px solid #f59e0b55; border-radius: 4px; }
    .rij-aantal select { width: 7rem; padding: 5px 6px; font-size: 13px; }
    .rij-bedrag { text-align: right; font-size: 14px; }
    .rij-bedrag .klein { font-size: 11.5px; }
    .korting { color: #b45309; }
    .rij-acties { display: flex; gap: 2px; justify-content: flex-end; opacity: .35; }
    .rij:hover .rij-acties, .rij:focus-within .rij-acties { opacity: 1; }
    .icoon { background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; width: 26px; height: 26px; cursor: pointer; font-size: 13px; line-height: 1; padding: 0; }
    .icoon:hover { border-color: #93c5fd; }
    .rij-prijzen { grid-column: 1 / -1; display: flex; gap: 14px; flex-wrap: wrap; font-size: 13px; background: #fff; border: 1px dashed #d1d5db; border-radius: 6px; padding: 8px 10px; }
    .rij-prijzen[hidden], .rij-melding[hidden] { display: none; }
    .rij-prijzen label { display: flex; align-items: center; gap: 6px; margin: 0; font-weight: normal; }
    .rij-prijzen input { width: 6.5rem; text-align: right; padding: 4px 6px; font-size: 13px; }
    .rij-prijzen input.smal { width: 4rem; }
    .rij-melding { grid-column: 1 / -1; color: #b91c1c; font-size: 12.5px; }
    .rij input.fout, .rij select.fout, .rij textarea.fout { border-color: #ef4444; background: #fef2f2; }
    .regelknoppen { display: flex; gap: 8px; flex-wrap: wrap; padding: 10px 16px; align-items: center; }
    .regelknoppen form { margin: 0; display: flex; gap: 8px; }
    .productform select { width: auto; max-width: 22rem; font-size: 14px; padding: .45rem .6rem; }
    @media (max-width: 760px) {
        .rij { grid-template-columns: minmax(0, 1fr) auto; padding-left: 12px; }
        .rij-aantal { grid-column: 1; } .rij-bedrag { grid-column: 2; grid-row: 1; } .rij-acties { grid-column: 2; }
    }
</style>
@endpush
@endonce
@once
@push('script')
<script>
(function () {
    var token = @json(csrf_token());
    var euro = new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' });
    var tekst = function (c) { return euro.format(c / 100).replace(/\u00a0/g, ' '); };

    // "1.234,5" / "0,75" / "39.5" → getal (of NaN).
    function getal(t) {
        t = String(t || '').replace(/[\s\u00a0€]/g, '');
        if (t === '') return 0;
        if (t.indexOf(',') >= 0) t = t.replace(/\./g, '').replace(',', '.');
        return /^-?\d+(\.\d+)?$/.test(t) ? parseFloat(t) : NaN;
    }
    // Afronden half-up (van nul af), zoals de server.
    function rond(x) { var s = x < 0 ? -1 : 1; return s * Math.round(Math.abs(x) + 1e-7); }

    // Zelfde rekenregel als Gripp: bruto per regel afronden, korting apart afronden.
    function regelTotaal(rij) {
        var veld = function (n) { return rij.querySelector('[name="' + n + '"]').value; };
        var aantal = getal(veld('aantal')), prijs = getal(veld('verkoop')), korting = getal(veld('korting'));
        if ([aantal, prijs, korting].some(isNaN)) return null;
        var bruto = rond(aantal * Math.round(prijs * 100));
        return bruto - rond(bruto * korting / 100);
    }

    // Live meerekenen tijdens het typen (de server rekent na het opslaan alles definitief na).
    function groepSom(g) {
        var som = 0;
        g.querySelectorAll('[data-regel]').forEach(function (r) { som += regelTotaal(r) || 0; });
        return som;
    }
    function herreken(rij) {
        var t = regelTotaal(rij);
        if (t !== null) rij.querySelector('[data-regel-totaal]').textContent = tekst(t);
        var groep = rij.closest('details.groep');
        groep.querySelector('[data-groep-prijs]').textContent = tekst(groepSom(groep));
        var excl = 0;
        document.querySelectorAll('details.groep:not([data-optie])').forEach(function (g) { excl += groepSom(g); });
        var vak = document.querySelector('[data-totaal-excl]');
        if (vak) vak.textContent = tekst(excl);
    }

    // Na opslaan: cijfers (groepkop, totalen, "Wat levert het op?") opnieuw van de server halen.
    var verversTimer;
    function ververs() {
        clearTimeout(verversTimer);
        verversTimer = setTimeout(function () {
            fetch(location.pathname, { headers: { 'Accept': 'text/html' } }).then(function (r) { return r.text(); }).then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                doc.querySelectorAll('[data-ververs]').forEach(function (nieuw) {
                    var oud = document.querySelector('[data-ververs="' + nieuw.dataset.ververs + '"]');
                    if (oud) oud.innerHTML = nieuw.innerHTML;
                });
            });
        }, 250);
    }

    var status = function (rij, t) { var s = rij.closest('details.groep').querySelector('[data-opslaan-status]'); if (s) s.textContent = t; };

    var bezig = 0, wachtend = null;
    function klaar() {
        bezig--;
        if (bezig === 0 && wachtend) { var f = wachtend; wachtend = null; f.requestSubmit(); }
    }
    // Eerst laten opslaan, dan pas dupliceren/verwijderen/toevoegen (anders gaat een wijziging verloren).
    document.addEventListener('submit', function (e) {
        if (bezig > 0) { e.preventDefault(); e.stopImmediatePropagation(); wachtend = e.target; }
    }, true);

    function opslaan(rij, veld) {
        var data = {}; data[veld.name] = veld.value;
        bezig++;
        status(rij, 'Opslaan…');
        fetch(rij.dataset.url, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(data)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); }).then(function (a) {
            var melding = rij.querySelector('.rij-melding');
            if (!a.ok) {
                veld.classList.add('fout');
                melding.textContent = a.j.errors ? Object.values(a.j.errors).flat().join(' ') : (a.j.message || 'Opslaan mislukt.');
                melding.hidden = false;
                status(rij, 'Niet opgeslagen');
                return;
            }
            veld.classList.remove('fout');
            if (!rij.querySelector('.fout')) melding.hidden = true;
            status(rij, 'Opgeslagen ✓');
            ververs();
        }).catch(function () { status(rij, 'Niet opgeslagen (geen verbinding?)'); veld.classList.add('fout'); }).finally(klaar);
    }

    function groei(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }

    document.querySelectorAll('[data-regel]').forEach(function (rij) {
        rij.querySelectorAll('input, select, textarea').forEach(function (veld) {
            veld.dataset.was = veld.value;
            veld.addEventListener('input', function () { if (veld.tagName === 'TEXTAREA') groei(veld); else herreken(rij); });
            veld.addEventListener('change', function () {
                if (veld.value === veld.dataset.was) return;
                veld.dataset.was = veld.value;
                opslaan(rij, veld);
            });
            // Enter in een getalveld = opslaan en door naar het volgende aantal.
            if (veld.tagName === 'INPUT') veld.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                veld.blur();
                var alle = Array.prototype.slice.call(document.querySelectorAll('[data-regel] [name="aantal"]'));
                var volgende = alle[alle.indexOf(rij.querySelector('[name="aantal"]')) + 1];
                if (volgende) { volgende.focus(); volgende.select(); }
            });
        });
        rij.querySelectorAll('textarea').forEach(groei);
        rij.querySelector('[data-prijzen]').addEventListener('click', function () {
            var p = rij.querySelector('.rij-prijzen');
            p.hidden = !p.hidden;
            if (!p.hidden) p.querySelector('input').focus();
        });
    });
    // Niet weggaan met iets dat nog opgeslagen moet worden.
    window.addEventListener('beforeunload', function (e) {
        var el = document.activeElement;
        var open = bezig > 0 || (el && el.dataset && el.dataset.was !== undefined && el.value !== el.dataset.was);
        if (open) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>
@endpush
@endonce

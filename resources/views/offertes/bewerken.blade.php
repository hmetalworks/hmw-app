{{-- Bewerken-stand zoals Gripp: vrij aanpassen, alles rekent live mee, pas bij "Opslaan" bewaard, "Annuleren" = alles zoals het was. --}}
@push('stijl')
<style>
    body:not(.bewerken) .alleen-bewerken { display: none !important; }
    body.bewerken .alleen-lezen { display: none !important; }
    #groepen .stil { border: 1px solid transparent; min-height: 0; margin-top: 0; margin-bottom: 0; box-shadow: none; background: transparent; padding: 2px 4px; font: inherit; color: inherit; width: 100%; border-radius: 4px; box-sizing: border-box; }
    #groepen textarea.stil { resize: none; overflow: hidden; line-height: 1.45; display: block; }
    #groepen select.stil:disabled { appearance: none; -webkit-appearance: none; opacity: 1; color: inherit; cursor: default; }
    body.bewerken #groepen .stil { cursor: text; }
    body.bewerken #groepen .stil:hover { border-color: #cbd5e1; background: #fff; }
    body.bewerken #groepen .stil:focus { border-color: #111; background: #fff; outline: none; box-shadow: 0 0 0 1px #111; }
    body.bewerken #groepen select.stil { cursor: pointer; border-color: #e5e7eb; background: #fff; }
    body.bewerken #groepen .c-aantal .stil, body.bewerken #groepen .groepaantal .stil { border-color: #fcd34d; background: #fff; }
    #groepen .getal { text-align: right; }
    body:not(.bewerken) #groepen .stil::placeholder { color: transparent; }
    .optie[hidden], #fouten[hidden] { display: none; }
    .rechts .regel > :last-child { white-space: nowrap; }
    #groepen .stil.fout { border-color: #ef4444 !important; background: #fef2f2 !important; }

    #groepen .groepnaam input.naam { font-weight: 600; font-size: 15px; margin-left: -5px; }
    .groepaantal { display: flex; align-items: center; gap: 4px; }
    #groepen .groepaantal input.stil { width: 3.6rem; text-align: center; font-weight: 600; }
    .pm { width: 22px; height: 22px; border-radius: 5px; border: 0; background: #111; color: #fff; font-weight: 700; cursor: pointer; line-height: 1; padding: 0; }
    body:not(.bewerken) .pm, body:not(.bewerken) .groepknoppen, body:not(.bewerken) .c-acties { display: none; }
    .groepknoppen { display: flex; gap: 4px; }
    #groepen [data-groep] .groepomschrijving { white-space: normal; padding-top: 8px; padding-bottom: 8px; }
    #groepen .groepomschrijving textarea { font-size: 13px; color: #374151; }
    .optievink { display: inline-flex; gap: 6px; align-items: center; font-size: 13px; font-weight: normal; margin-top: 6px; }
    .optievink input { width: auto; }

    .rij, .kolomkop { display: grid; grid-template-columns: minmax(0, 1fr) 4.8rem 5.6rem 6.6rem 4.4rem 7.2rem 1.8rem; gap: 4px 8px; padding: 8px 10px 8px 24px; align-items: start; }
    .kolomkop { font-size: 12px; color: var(--zacht); background: #f9fafb; border-bottom: 1px solid #eef0f3; padding-top: 6px; padding-bottom: 6px; }
    .kolomkop .r { text-align: right; }
    .rij { border-bottom: 1px solid #eef0f3; font-size: 14px; }
    .rij.leeg { background: #f6f7f9; color: #6b7280; }
    body.bewerken .rij:hover { background: #fafafa; }
    .rij-naam { font-weight: 600; }
    #groepen .c-tekst textarea { font-size: 12px; color: #6b7280; margin-left: -5px; }
    #groepen .c-eenheid select { font-size: 13px; }
    .c-prijs .ink { display: none; align-items: center; justify-content: flex-end; gap: 2px; font-size: 11px; color: var(--zacht); margin: 0; font-weight: normal; }
    body.intern-open .c-prijs .ink, body.bewerken .c-prijs .ink { display: flex; }
    .c-prijs .factor { display: none; align-items: center; justify-content: flex-end; gap: 2px; font-size: 11px; color: #92400e; margin: 0; font-weight: normal; }
    body.intern-open .c-prijs .factor, body.bewerken .c-prijs .factor { display: flex; }
    .c-prijs .factor[hidden] { display: none !important; }
    #groepen .c-prijs .factor input { width: 3.4rem; font-size: 11px; padding: 0 4px; color: #92400e; }
    #groepen .c-prijs .ink input { width: 4.4rem; font-size: 11px; padding: 0 4px; }
    .c-korting { display: flex; align-items: center; gap: 2px; }
    .c-totaal { text-align: right; padding-top: 3px; }
    .c-totaal .marge { display: none; font-size: 11px; }
    body.intern-open .c-totaal .marge { display: block; }
    .c-acties { display: flex; flex-direction: column; gap: 2px; opacity: .3; }
    .rij:hover .c-acties, .rij:focus-within .c-acties { opacity: 1; }
    .icoon { background: #fff; border: 1px solid #e3e6eb; border-radius: 6px; width: 24px; height: 24px; cursor: pointer; font-size: 12px; line-height: 1; padding: 0; }
    .icoon:hover { border-color: #111; }
    .regelknoppen { display: flex; gap: 8px; flex-wrap: wrap; padding: 10px 16px; align-items: center; }
    .regelknoppen select { width: auto; max-width: 22rem; font-size: 14px; padding: .45rem .6rem; }
    .opslaanbalk { position: sticky; bottom: 10px; z-index: 5; display: flex; gap: 8px; align-items: center; justify-content: flex-end; flex-wrap: wrap;
        background: #fff; border: 1px solid var(--rand); border-radius: 10px; padding: 10px 14px; box-shadow: 0 6px 20px rgba(15, 23, 42, .12); }
    .opslaanbalk [data-status] { margin-right: auto; }
    @media (max-width: 760px) {
        .rij { grid-template-columns: 1fr 1fr 1fr; padding-left: 12px; }
        .rij .c-tekst { grid-column: 1 / -1; }
        .kolomkop { display: none; }
    }
</style>
@endpush

@push('script')
<script>
(function () {
    var gegevens = JSON.parse(document.getElementById('bewerkgegevens').textContent);
    var token = @json(csrf_token());
    var bewerken = false, gewijzigd = false;
    var euro = new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' });
    var tekst = function (c) { return euro.format(c / 100).replace(/\u00a0/g, ' '); };
    var $$ = function (sel, in_) { return Array.prototype.slice.call((in_ || document).querySelectorAll(sel)); };
    var groepenVak = document.getElementById('groepen');

    // "1.234,5" / "0,75" / "39.5" → getal (of NaN).
    function getal(t) {
        t = String(t == null ? '' : t).replace(/[\s\u00a0€]/g, '');
        if (t === '') return 0;
        if (t.indexOf(',') >= 0) t = t.replace(/\./g, '').replace(',', '.');
        return /^-?\d+(\.\d+)?$/.test(t) ? parseFloat(t) : NaN;
    }
    function rond(x) { var s = x < 0 ? -1 : 1; return s * Math.round(Math.abs(x) + 1e-7); }
    function invoer(n, dec) { return Number(n.toFixed(dec == null ? 6 : dec)).toLocaleString('nl-NL', { useGrouping: false, maximumFractionDigits: dec == null ? 6 : dec }); }
    function geld(c) { return (c / 100).toLocaleString('nl-NL', { useGrouping: false, minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    var veld = function (el, naam) { return el.querySelector('[name="' + naam + '"]'); };

    // ---------- Live meerekenen (zelfde regels als Gripp en de server) ----------
    function regel(rij) {
        var aantal = getal(veld(rij, 'aantal').value), prijs = getal(veld(rij, 'verkoop').value);
        var korting = getal(veld(rij, 'korting').value), inkoop = getal(veld(rij, 'inkoop').value);
        if ([aantal, prijs, korting, inkoop].some(isNaN)) return null;
        var bruto = rond(aantal * Math.round(prijs * 100));
        var totaal = bruto - rond(bruto * korting / 100);
        var naam = (rij.querySelector('[data-naam]').textContent || '').toLowerCase();
        var arbeid = veld(rij, 'eenheid').value.toLowerCase() === 'uur' && (!rij.dataset.product || naam.indexOf('arbeid') === 0);
        return { aantal: aantal, totaal: totaal, inkoop: rond(aantal * Math.round(inkoop * 100)), btw: rond(totaal * parseInt(rij.dataset.btw || '21', 10) / 100), arbeid: arbeid };
    }
    function herreken() {
        var excl = 0, btw = 0;
        $$('[data-groep]', groepenVak).forEach(function (g) {
            var prijs = 0, uren = 0, gb = 0;
            $$('[data-regel]', g).forEach(function (rij) {
                var r = regel(rij);
                if (!r) return;
                prijs += r.totaal; gb += r.btw; if (r.arbeid) uren += r.aantal;
                rij.querySelector('[data-regel-totaal]').textContent = tekst(r.totaal);
                rij.querySelector('[data-marge]').innerHTML = r.inkoop ? 'Inkoop: ' + tekst(r.inkoop) + '<br>Marge: ' + tekst(r.totaal - r.inkoop) : '';
                rij.classList.toggle('leeg', r.aantal === 0);
            });
            g.querySelector('[data-groep-prijs]').textContent = tekst(prijs);
            g.querySelector('[data-uren]').textContent = invoer(uren, 2);
            var optie = veld(g, 'is_optie').checked;
            g.toggleAttribute('data-optie', optie);
            g.querySelector('[data-optie-label]').hidden = !optie;
            if (!optie) { excl += prijs; btw += gb; }
        });
        document.querySelector('[data-totaal-excl]').textContent = tekst(excl);
        document.querySelector('[data-totaal-btw]').textContent = tekst(btw);
        document.querySelector('[data-totaal-incl]').textContent = tekst(excl + btw);
    }
    function letters() {
        $$('[data-groep]', groepenVak).forEach(function (g, i) {
            var l = '', n = i + 1;
            while (n > 0) { var rest = (n - 1) % 26; l = String.fromCharCode(65 + rest) + l; n = Math.floor((n - 1) / 26); }
            g.querySelector('[data-letter]').textContent = l;
        });
    }
    function groei(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }
    function wijziging() { gewijzigd = true; status('Niet opgeslagen wijzigingen'); }
    function status(t) { $$('[data-status]').forEach(function (s) { s.textContent = t; }); }

    // ---------- Bewerken aan/uit ----------
    function bewerkbaar(in_, aan) {
        $$('input.stil, textarea.stil', in_).forEach(function (el) { el.readOnly = !aan; });
        $$('select.stil, input[name="is_optie"], input[name="regels_tonen"]', in_).forEach(function (el) { el.disabled = !aan; });
    }
    function start() {
        bewerken = true;
        document.body.classList.add('bewerken');
        bewerkbaar(groepenVak, true);
        $$('[data-groep]', groepenVak).forEach(function (g) { g.open = true; veld(g, 'aantal').dataset.vorig = veld(g, 'aantal').value; });
        $$('textarea.stil').forEach(groei);
        status(gegevens.concept ? 'Nieuwe ' + (gegevens.soort || 'offerte') + ': krijgt pas een nummer als je op Opslaan klikt. Annuleren laat niets achter.' : 'Bewerken: niets wordt bewaard tot je op Opslaan klikt.');
    }
    $$('[data-bewerken]').forEach(function (k) { k.addEventListener('click', start); });
    $$('[data-annuleren]').forEach(function (k) { k.addEventListener('click', function () {
        if (gewijzigd && !confirm(gegevens.concept ? 'Deze ' + (gegevens.soort || 'offerte') + ' niet aanmaken? Er wordt niets bewaard.' : 'Wijzigingen niet opslaan? Alles blijft zoals het was.')) return;
        gewijzigd = false;
        location.href = gegevens.terug;
    }); });
    if (gegevens.concept || new URLSearchParams(location.search).get('bewerken')) {
        history.replaceState(null, '', location.pathname + location.hash);
        start();
    }
    $$('textarea.stil').forEach(groei);

    // ---------- Typen ----------
    groepenVak.addEventListener('input', function (e) {
        if (!bewerken) return;
        if (e.target.tagName === 'TEXTAREA') groei(e.target);
        wijziging();
        if (e.target.name !== 'aantal' || !e.target.closest('summary')) herreken();
    });
    groepenVak.addEventListener('change', function (e) {
        if (!bewerken) return;
        wijziging();
        if (e.target.name === 'aantal' && e.target.closest('summary')) groepAantal(e.target.closest('[data-groep]'), getal(e.target.value));
        herreken();
    });
    // Factor (alleen bij regels met inkoop): prijs = inkoop × factor; prijs of inkoop wijzigen → factor rekent mee.
    function factorBij(rij, bron) {
        var inkoop = getal(veld(rij, 'inkoop').value), prijs = getal(veld(rij, 'verkoop').value);
        var vak = rij.querySelector('.factor'), factor = rij.querySelector('[data-factor]');
        if (!vak) return;
        vak.hidden = !(inkoop > 0);
        if (isNaN(inkoop) || inkoop <= 0) return;
        if (bron === factor) {
            var f = getal(factor.value);
            if (isNaN(f)) { factor.classList.add('fout'); return; }
            factor.classList.remove('fout');
            veld(rij, 'verkoop').value = geld(Math.round(inkoop * f * 100));
        } else if (!isNaN(prijs) && document.activeElement !== factor) {
            factor.value = invoer(prijs / inkoop, 2);
        }
    }
    groepenVak.addEventListener('input', function (e) {
        var rij = e.target.closest('[data-regel]');
        if (bewerken && rij && (e.target.matches('[data-factor]') || e.target.name === 'inkoop' || e.target.name === 'verkoop')) { factorBij(rij, e.target); herreken(); }
    });
    // Klik op een getal: hele getal geselecteerd, meteen overtypen (zoals Gripp).
    groepenVak.addEventListener('focusin', function (e) {
        var el = e.target;
        if (!bewerken || !el.matches('input.getal')) return;
        el.select();
        el.addEventListener('mouseup', function stop(m) { m.preventDefault(); el.removeEventListener('mouseup', stop); });
    });

    // Enter in een getalveld: door naar het volgende aantal.
    groepenVak.addEventListener('keydown', function (e) {
        if (!bewerken || e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        e.preventDefault();
        var alle = $$('[data-regel] [name="aantal"]', groepenVak);
        var i = alle.indexOf(e.target);
        e.target.dispatchEvent(new Event('change', { bubbles: true }));
        var volgende = alle[i + 1];
        if (volgende) { volgende.focus(); volgende.select(); } else { e.target.blur(); }
    });
    // Klikken/typen in de kop van een groep mag hem niet in- of uitklappen.
    groepenVak.addEventListener('click', function (e) {
        if (bewerken && e.target.closest('summary') && e.target.closest('input, textarea, select, button')) e.preventDefault();
    });
    groepenVak.addEventListener('keyup', function (e) {
        if (e.target.closest('summary') && e.target.tagName === 'INPUT') e.preventDefault();
    });

    // ---------- Groepsaantal: regels schalen mee, zoals Gripp (regels zijn totalen voor de hele groep) ----------
    function groepAantal(g, nieuw) {
        var invoerVeld = veld(g, 'aantal');
        var oud = getal(invoerVeld.dataset.vorig || invoerVeld.value);
        if (isNaN(nieuw) || nieuw <= 0) { invoerVeld.classList.add('fout'); return; }
        invoerVeld.classList.remove('fout');
        if (!isNaN(oud) && oud > 0 && oud !== nieuw) {
            $$('[data-regel]', g).forEach(function (rij) {
                var a = getal(veld(rij, 'aantal').value);
                if (!isNaN(a)) veld(rij, 'aantal').value = invoer(a * nieuw / oud);
            });
        }
        invoerVeld.value = invoer(nieuw);
        invoerVeld.dataset.vorig = invoerVeld.value;
        wijziging(); herreken();
    }

    // ---------- Knoppen (ook voor nieuw toegevoegde regels en groepen) ----------
    function kopieSelects(van, naar) {
        var a = $$('select', van), b = $$('select', naar);
        a.forEach(function (s, i) { b[i].value = s.value; });
    }
    function nieuweRij(r) {
        var rij = document.getElementById('sjabloon-rij').content.firstElementChild.cloneNode(true);
        rij.dataset.product = r.product_nummer || '';
        rij.dataset.btw = r.btw || 21;
        rij.dataset.kopie = r.kopie_van || '';
        rij.querySelector('[data-naam]').textContent = r.product_naam || 'Vrije regel';
        if (r.product_nummer) {
            var nr = document.createElement('span'); nr.className = 'zacht'; nr.textContent = ' (' + r.product_nummer + ')';
            rij.querySelector('.rij-naam').appendChild(nr);
        }
        veld(rij, 'omschrijving').value = r.omschrijving || '';
        veld(rij, 'aantal').value = invoer(getal(String(r.aantal).replace('.', ',')));
        var eenheid = veld(rij, 'eenheid');
        if (!$$('option', eenheid).some(function (o) { return o.value === r.eenheid; })) {
            var o = document.createElement('option'); o.value = o.textContent = r.eenheid; eenheid.appendChild(o);
        }
        eenheid.value = r.eenheid || 'stuks';
        veld(rij, 'verkoop').value = geld(r.verkoop || 0);
        veld(rij, 'inkoop').value = geld(r.inkoop || 0);
        veld(rij, 'korting').value = invoer(getal(String(r.korting || '0').replace('.', ',')), 2);
        bewerkbaar(rij, true);
        factorBij(rij, null);
        return rij;
    }
    groepenVak.addEventListener('click', function (e) {
        var knop = e.target.closest('button');
        if (!knop || !bewerken) return;
        var g = knop.closest('[data-groep]'), rij = knop.closest('[data-regel]');
        if (knop.matches('[data-min], [data-plus]')) {
            var huidig = getal(veld(g, 'aantal').value);
            var nieuw = knop.matches('[data-plus]') ? Math.floor(huidig) + 1 : Math.ceil(huidig) - 1;
            if (nieuw >= 1) groepAantal(g, nieuw);
        } else if (knop.matches('[data-dupliceer-regel]')) {
            var kopie = rij.cloneNode(true);
            kopieSelects(rij, kopie);
            kopie.dataset.kopie = rij.dataset.id || rij.dataset.kopie || '';
            kopie.dataset.id = '';
            rij.after(kopie);
            $$('textarea', kopie).forEach(groei);
        } else if (knop.matches('[data-verwijder-regel]')) {
            rij.remove();
        } else if (knop.matches('[data-dupliceer-groep]')) {
            var kopieG = g.cloneNode(true);
            kopieSelects(g, kopieG);
            veld(kopieG, 'is_optie').checked = veld(g, 'is_optie').checked;
            veld(kopieG, 'regels_tonen').checked = veld(g, 'regels_tonen').checked;
            kopieG.removeAttribute('id');
            kopieG.dataset.id = '';
            $$('[data-regel]', kopieG).forEach(function (r) { r.dataset.kopie = r.dataset.id || r.dataset.kopie || ''; r.dataset.id = ''; });
            g.after(kopieG);
            $$('textarea', kopieG).forEach(groei);
            letters();
        } else if (knop.matches('[data-verwijder-groep]')) {
            if (!confirm('Groep ' + g.querySelector('[data-letter]').textContent + ' "' + veld(g, 'naam').value + '" met alle regels verwijderen?')) return;
            g.remove();
            letters();
        } else if (knop.matches('[data-product-toevoegen]')) {
            var keuze = g.querySelector('[data-productkeuze]');
            if (keuze.value === '') { keuze.focus(); return; }
            var nieuweRegel = nieuweRij(gegevens.producten[keuze.value]);
            g.querySelector('.regellijst').appendChild(nieuweRegel);
            veld(nieuweRegel, 'aantal').focus(); veld(nieuweRegel, 'aantal').select();
        } else if (knop.matches('[data-vrije-regel]')) {
            var vrij = nieuweRij({ aantal: '1', eenheid: 'stuks', verkoop: 0, inkoop: 0, korting: '0', btw: 21 });
            g.querySelector('.regellijst').appendChild(vrij);
            veld(vrij, 'omschrijving').focus();
        } else {
            return;
        }
        wijziging(); herreken();
    });
    var groepKnop = document.querySelector('[data-groep-toevoegen]');
    groepKnop && groepKnop.addEventListener('click', function () {
        var pakket = gegevens.pakketten[document.querySelector('[data-nieuwe-groep-pakket]').value];
        var g = document.getElementById('sjabloon-groep').content.firstElementChild.cloneNode(true);
        var naamVeld = document.querySelector('[data-nieuwe-groep-naam]');
        veld(g, 'naam').value = naamVeld.value;
        naamVeld.value = '';
        g.dataset.pakket = pakket ? pakket.nummer : '';
        (pakket ? pakket.regels : []).forEach(function (r) { g.querySelector('.regellijst').appendChild(nieuweRij(r)); });
        bewerkbaar(g, true);
        veld(g, 'aantal').dataset.vorig = '1';
        groepenVak.appendChild(g);
        var leeg = groepenVak.querySelector('[data-geen-groepen]'); if (leeg) leeg.remove();
        letters(); wijziging(); herreken();
        $$('textarea', g).forEach(groei);
        veld(g, 'naam').focus();
    });

    // ---------- Opslaan ----------
    function verzamel() {
        return { groepen: $$('[data-groep]', groepenVak).map(function (g) {
            return {
                id: g.dataset.id || null,
                naam: veld(g, 'naam').value,
                omschrijving: g.querySelector('.groepomschrijving [name="omschrijving"]').value,
                aantal: veld(g, 'aantal').value,
                is_optie: veld(g, 'is_optie').checked,
                regels_tonen: veld(g, 'regels_tonen').checked,
                pakket_nummer: g.dataset.pakket || null,
                regels: $$('[data-regel]', g).map(function (rij) {
                    return {
                        id: rij.dataset.id || null, kopie_van: rij.dataset.kopie || null, product_nummer: rij.dataset.product || null,
                        omschrijving: veld(rij, 'omschrijving').value, aantal: veld(rij, 'aantal').value, eenheid: veld(rij, 'eenheid').value,
                        verkoop: veld(rij, 'verkoop').value, inkoop: veld(rij, 'inkoop').value, korting: veld(rij, 'korting').value
                    };
                })
            };
        }) };
    }
    function toonFouten(fouten) {
        var vak = document.getElementById('fouten');
        $$('.stil.fout').forEach(function (el) { el.classList.remove('fout'); });
        var groepen = $$('[data-groep]', groepenVak);
        var regels = [];
        Object.keys(fouten).forEach(function (pad) {
            var d = pad.split('.'), g = groepen[d[1]], el = null;
            if (g && d[2] === 'regels') { var rij = $$('[data-regel]', g)[d[3]]; el = rij && veld(rij, d[4]); }
            else if (g) { el = veld(g, d[2]); }
            if (el) el.classList.add('fout');
            regels.push(fouten[pad].join ? fouten[pad].join(' ') : fouten[pad]);
        });
        vak.innerHTML = '<strong>Niet opgeslagen.</strong> ' + regels.map(function (t) { return '<div>' + t.replace(/</g, '&lt;') + '</div>'; }).join('');
        vak.hidden = false;
        vak.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    var bezig = false;
    $$('[data-opslaan]').forEach(function (k) { k.addEventListener('click', function () {
        if (bezig) return;
        bezig = true; status('Opslaan…');
        fetch(gegevens.opslaan, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(verzamel())
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); }).then(function (a) {
            bezig = false;
            if (a.ok) { gewijzigd = false; location.href = a.j.url || gegevens.terug; return; }
            status('Niet opgeslagen');
            toonFouten(a.j.errors || { fout: [a.j.message || ('Opslaan mislukt (' + a.status + ').')] });
        }).catch(function () {
            bezig = false; status('Niet opgeslagen: geen verbinding? Je wijzigingen staan nog op het scherm, probeer opnieuw.');
        });
    }); });
    window.addEventListener('beforeunload', function (e) { if (bewerken && gewijzigd) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endpush

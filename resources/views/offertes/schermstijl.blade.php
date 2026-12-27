{{-- Opmaak en knoppen van het offerte- en opdrachtscherm (groepen, totalen, "Wat levert het op?"). --}}
@push('stijl')
<style>
    .kruimel { font-size: 13px; color: var(--zacht); margin-bottom: .75rem; }
    .nognummer { display: inline-block; padding: 0 8px; border-radius: 999px; background: #fef3c7; color: #92400e; font-weight: 600; }
    .offertekop { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .offertekop h1 { margin: 0; font-size: 26px; }
    .offertekop p { margin: 4px 0 0; }
    .knoppen { display: flex; gap: 8px; flex-wrap: wrap; }
    .knop[disabled] { opacity: .5; cursor: not-allowed; }
    .gripp { font-size: 13px; padding: .4rem .7rem; border-radius: 6px; display: inline-block; }
    .gripp.goed { background: #dcfce7; color: #166534; }
    .fout-blok { background: #fee2e2; color: #991b1b; }
    .gripp[hidden] { display: none; }
    .tweekoloms { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; margin-top: 18px; }
    .links { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 12px; }
    .rechts { flex: 1 1 300px; min-width: 280px; display: flex; flex-direction: column; gap: 14px; }
    .groepenkop { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .groepenkop h2 { margin: 0; font-size: 16px; }
    details.groep { background: #fff; border: 1px solid var(--rand); border-radius: 10px; overflow: hidden; }
    details.groep > summary { list-style: none; cursor: pointer; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 16px; background: #fafbfc; }
    details.groep[open] > summary { border-bottom: 1px solid var(--rand); }
    details.groep > summary::-webkit-details-marker { display: none; }
    .pijl::before { content: "▸"; display: inline-block; width: 14px; color: #374151; }
    details[open] > summary .pijl::before { content: "▾"; }
    .letter { width: 26px; height: 26px; border-radius: 6px; background: #111; color: #fff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
    .klein-letter { width: 22px; height: 22px; font-size: 12px; }
    .groepnaam { flex: 1 1 260px; min-width: 0; }
    .groepnaam .naam { font-weight: 600; font-size: 15px; }
    .klein { font-size: 12px; }
    .cijfers { display: flex; gap: 18px; font-size: 13px; flex-wrap: wrap; }
    .cijfers > div { text-align: right; }
    .optie { display: inline-block; padding: 1px 8px; border-radius: 999px; border: 1px solid #b45309; background: #fffbeb; color: #92400e; font-weight: 600; }
    .bol { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #9ca3af; }
    .bol.groen { background: #22c55e; } .bol.donkergroen { background: #15803d; } .bol.oranje { background: #f59e0b; } .bol.rood { background: #ef4444; }
    .groepomschrijving { padding: 10px 16px 10px 58px; font-size: 13px; color: #374151; line-height: 1.5; border-bottom: 1px solid #eef0f3; white-space: pre-line; }
    table.regels { font-size: 13px; min-width: 860px; }
    table.regels th { background: #f9fafb; font-size: 12px; }
    table.regels th:first-child, table.regels td:first-child { padding-left: 28px; }
    table.regels td.omschrijving { color: #374151; white-space: pre-line; }
    .linkknop { background: none; border: 0; padding: 0; color: #111; font-weight: 600; text-decoration: underline; cursor: pointer; font: inherit; }
    .klein-kaart { padding: 16px; border-radius: 12px; }
    .klein-kaart h2 { font-size: 15px; }
    .opbrengstregel { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #eef0f3; font-size: 13px; }
    .som { display: flex; flex-direction: column; gap: 6px; padding-top: 10px; font-size: 14px; }
    .regel { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; font-size: 14px; }
    .optieregel { font-size: 12px; color: #92400e; background: #fffbeb; border-radius: 6px; padding: 6px 8px; }
    .optietekst { color: #92400e; font-size: 13px; }
    .negatief { color: #b91c1c; }
    .groepknoppen { display: flex; gap: 4px; }
    .groepknoppen .icoon { display: inline-flex; align-items: center; justify-content: center; text-decoration: none; color: inherit; }
    .groepform { display: flex; gap: 8px; flex-wrap: wrap; }
    .groepform input { flex: 1 1 14rem; width: auto; }
    .groepform select { flex: 1 1 14rem; width: auto; }
    .intern { display: none; }
    body.intern-open .intern { display: revert; }
    details.opbrengst > summary { list-style: none; cursor: pointer; font-weight: 600; font-size: 15px; }
    details.opbrengst > summary::-webkit-details-marker { display: none; }
    details.opbrengst[open] > summary { margin-bottom: 8px; }
    .nowrap { white-space: nowrap; }
    .voorgevormd { white-space: pre-line; font-size: 13px; }
</style>
@endpush

@push('script')
<script>
    document.querySelectorAll('[data-alles]').forEach(function (knop) {
        knop.addEventListener('click', function () {
            var open = knop.dataset.alles === 'open';
            document.querySelectorAll('details.groep').forEach(function (d) { d.open = open; });
        });
    });
    // "Wat levert het op?" standaard dicht; open/dicht onthouden op deze computer.
    (function () {
        var blok = document.getElementById('opbrengst');
        if (!blok) return;
        var zet = function () { document.body.classList.toggle('intern-open', blok.open); };
        try { blok.open = localStorage.getItem('hmw-opbrengst-open') === '1'; } catch (e) {}
        zet();
        blok.addEventListener('toggle', function () {
            zet();
            try { localStorage.setItem('hmw-opbrengst-open', blok.open ? '1' : '0'); } catch (e) {}
        });
    })();
    // Bevestigen bij verwijderen.
    document.querySelectorAll('form[data-bevestig]').forEach(function (form) {
        form.addEventListener('submit', function (e) { if (!confirm(form.dataset.bevestig)) e.preventDefault(); });
    });
    document.querySelectorAll('[data-lege-regels]').forEach(function (knop) {
        knop.addEventListener('click', function () {
            var lijst = knop.closest('table').querySelector('.lege-regels');
            lijst.hidden = !lijst.hidden;
            knop.textContent = lijst.hidden ? 'tonen' : 'verbergen';
        });
    });
</script>
@endpush

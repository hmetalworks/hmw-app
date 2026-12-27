@push('stijl')
<style>
    /* Stap 4: klokken op de telefoon. Grote knoppen, weinig tekst (ontwerp "Klokken"). */
    main.klok { max-width: 26rem; margin: 1rem auto; padding: 0 .75rem; }
    .klokkop .nr { font-size: 13px; color: var(--zacht); }
    .klokkop h1 { margin: 2px 0; font-size: 24px; line-height: 1.2; }
    .klokkop p { margin: 0; font-size: 13px; color: var(--zacht); }
    /* Groot en goed leesbaar (handschoenen, geen bril), maar rustig: geen speelgoedknoppen. */
    .groteknop { display: flex; align-items: center; justify-content: center; gap: 12px; width: 100%; border: 0; border-radius: 12px; color: #fff;
        font: 700 22px Inter, system-ui, sans-serif; letter-spacing: .04em; cursor: pointer; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,.12); }
    .groteknop svg { width: 22px; height: 22px; fill: currentColor; flex: none; }
    .groteknop:active { filter: brightness(.92); }
    .groteknop.start { background: #15803d; height: 96px; margin-top: 1.5rem; }
    .groteknop.stop { background: #b91c1c; height: 80px; margin-top: .75rem; }
    .groteknop.pauze { background: #fff; color: var(--zwart); border: 1.5px solid #c5cbd3; height: 60px; font-size: 19px; margin-top: .75rem; box-shadow: none; }
    .groteknop.waterjet { background: #1d4ed8; height: 60px; font-size: 19px; margin-top: .75rem; }
    .groteknop.verder { background: var(--zwart); height: 60px; font-size: 19px; margin-top: 1.25rem; }
    a.groteknop, a.groteknop:visited { color: #fff; text-decoration: none; }
    a.groteknop.pauze, a.groteknop.pauze:visited { color: var(--zwart); }
    .uitleg { text-align: center; font-size: 14px; color: var(--zacht); margin-top: .75rem; }
    .teller { background: #fff; border: 1px solid var(--rand); border-radius: 16px; padding: 14px 16px; text-align: center; margin-top: 1rem; }
    .teller .waterjetregel { margin-top: 8px; padding-top: 8px; border-top: 1px solid #eef0f3; font-size: 15px; color: #1d4ed8; }
    .teller .tijd { font-size: 52px; font-weight: 700; letter-spacing: -1px; font-variant-numeric: tabular-nums; }
    .teller .klein, .klokkaart .klein { font-size: 13px; color: var(--zacht); }
    .klokkaart { background: #fff; border: 1px solid var(--rand); border-radius: 16px; padding: 14px 16px; margin-top: 1rem; font-size: 15px; }
    .klokkaart .rij { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
    .klokkaart .rij span:first-child { color: var(--zacht); }
    .waarschuwing { box-shadow: inset 3px 0 0 #d97706; }
    .gestopt { display: flex; align-items: center; gap: 12px; font-size: 22px; font-weight: 700; margin-top: 1rem; }
    .gestopt .vink { width: 52px; height: 52px; border-radius: 50%; background: #dcfce7; color: #16a34a; font-size: 28px; display: flex; align-items: center; justify-content: center; }
</style>
@endpush

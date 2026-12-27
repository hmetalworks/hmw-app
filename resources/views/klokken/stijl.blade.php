@push('stijl')
<style>
    /* Stap 4: klokken op de telefoon. Grote knoppen, weinig tekst (ontwerp "Klokken"). */
    main.klok { max-width: 26rem; margin: 1rem auto; padding: 0 .75rem; }
    .klokkop .nr { font-size: 13px; color: var(--zacht); }
    .klokkop h1 { margin: 2px 0; font-size: 24px; line-height: 1.2; }
    .klokkop p { margin: 0; font-size: 13px; color: var(--zacht); }
    .groteknop { display: block; width: 100%; border: 0; border-radius: 22px; color: #fff; font: 700 34px Inter, system-ui, sans-serif; cursor: pointer; text-align: center; }
    .groteknop:active { filter: brightness(.9); }
    .groteknop.start { background: #16a34a; height: 200px; margin-top: 1.5rem; }
    .groteknop.stop { background: #dc2626; height: 120px; margin-top: 1.25rem; }
    .groteknop.pauze { background: #fff; color: var(--zwart); border: 2px solid #cfd4db; height: 72px; font-size: 22px; margin-top: 1.25rem; }
    .groteknop.verder { background: var(--zwart); height: 64px; font-size: 20px; margin-top: 1.25rem; }
    a.groteknop, a.groteknop:visited { color: #fff; line-height: 64px; text-decoration: none; }
    .uitleg { text-align: center; font-size: 14px; color: var(--zacht); margin-top: .75rem; }
    .teller { background: #fff; border: 1px solid var(--rand); border-radius: 20px; padding: 20px; text-align: center; margin-top: 1.25rem; }
    .teller .tijd { font-size: 56px; font-weight: 700; letter-spacing: -1px; font-variant-numeric: tabular-nums; }
    .teller .klein, .klokkaart .klein { font-size: 13px; color: var(--zacht); }
    .klokkaart { background: #fff; border: 1px solid var(--rand); border-radius: 16px; padding: 14px 16px; margin-top: 1rem; font-size: 15px; }
    .klokkaart .rij { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
    .klokkaart .rij span:first-child { color: var(--zacht); }
    .waarschuwing { box-shadow: inset 3px 0 0 #d97706; }
    .gestopt { display: flex; align-items: center; gap: 12px; font-size: 22px; font-weight: 700; margin-top: 1rem; }
    .gestopt .vink { width: 52px; height: 52px; border-radius: 50%; background: #dcfce7; color: #16a34a; font-size: 28px; display: flex; align-items: center; justify-content: center; }
</style>
@endpush

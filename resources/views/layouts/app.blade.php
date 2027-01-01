<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titel', 'Start') – {{ config('app.name') }}</title>
    {{-- Op het beginscherm zetten (iPhone: Safari › Delen › Zet op beginscherm): opent schermvullend als een app. --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icoon-180.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="HMW">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="preload" href="/fonts/inter.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        /* Huisstijl H.Metalworks: zwart-wit zoals het briefpapier; kleur alleen voor status en signalen. */
        @font-face { font-family: Inter; src: url('/fonts/inter.woff2') format('woff2'); font-weight: 400 700; font-display: swap; }
        @font-face { font-family: 'Exo 2'; src: url('/fonts/exo2-700.woff2') format('woff2'); font-weight: 700; font-display: swap; }
        :root { --zwart: #111; --blauw: #111; --rand: #e3e6eb; --tekst: #16202c; --zacht: #5b6676; --grond: #f6f7f9; --hover: #f2f3f5; --fout: #b91c1c; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Inter, "Segoe UI", system-ui, sans-serif; font-size: 14px; background: var(--grond); color: var(--tekst); }
        a { color: var(--zwart); text-decoration: none; }
        a:hover { text-decoration: underline; }
        a:visited { color: var(--zwart); }
        main p a, main td a, main li a { font-weight: 600; }
        .schil { display: flex; flex-wrap: wrap; min-height: 100vh; }
        aside.zijbalk { flex: 0 0 220px; background: #0b0b0b; padding: 18px 12px; display: flex; flex-direction: column; gap: 18px; }
        .merk { display: flex; align-items: center; gap: 10px; padding: 4px 8px; color: #fff; font-family: 'Exo 2', Inter, sans-serif; font-weight: 700; font-size: 17px; letter-spacing: .02em; }
        .merk:hover, .merk:visited { color: #fff; text-decoration: none; }
        .merk svg { width: 26px; height: 30px; fill: #fff; flex: none; }
        .merk small { display: block; font-family: Inter, sans-serif; font-size: 11px; font-weight: 500; letter-spacing: 0; color: #8b95a1; }
        nav.menu { display: flex; flex-direction: column; gap: 2px; }
        nav.menu .groep { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #7d8896; padding: 12px 10px 6px; }
        nav.menu a { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 6px; color: #c9d1dc; font-size: 14px; }
        nav.menu a:visited { color: #c9d1dc; }
        nav.menu a svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 1.8; flex: none; }
        nav.menu a:hover { background: #1a1a1a; color: #fff; text-decoration: none; }
        nav.menu a.actief { background: #222; color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #fff; }
        .wie { margin-top: auto; padding: 12px; border-radius: 6px; background: #1a1a1a; color: #c9d1dc; font-size: 12px; line-height: 1.5; }
        .wie strong { color: #fff; display: block; }
        .wie button { margin-top: 8px; background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.35); border-radius: 6px; padding: .3rem .7rem; cursor: pointer; font-size: 12px; font-family: inherit; }
        .wie button:hover { background: #fff; color: #111; }
        .wie form { margin: 0; }
        .schil > main { flex: 999 1 560px; min-width: 0; }
        /* Medewerker (telefoon): smalle kop, geen menu. */
        .schil.telefoon { flex-direction: column; }
        .schil.telefoon aside.zijbalk { flex: none; flex-direction: row; align-items: center; justify-content: space-between; padding: 8px 12px; gap: 10px; }
        .schil.telefoon nav.menu { display: none; }
        .schil.telefoon .wie { margin: 0; padding: 0; background: transparent; display: flex; align-items: center; gap: 10px; }
        .schil.telefoon .wie strong { display: inline; font-weight: 500; }
        .schil.telefoon .wie .rol { display: none; }
        .schil.telefoon .wie button { margin: 0; }
        .schil.telefoon > main { flex: none; }
        /* Telefoon (alle rollen): smalle balk; menu en uitloggen achter de menuknop. */
        .menuknop { display: none; background: transparent; border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: 6px; padding: .35rem .7rem; font: 600 14px Inter, sans-serif; cursor: pointer; }
        @media (max-width: 800px) {
            .schil { flex-direction: column; }
            .schil > main { flex: none; }
            aside.zijbalk { flex: none; flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; padding: 8px 12px; gap: 8px; }
            .schil:not(.telefoon) .menuknop { display: inline-block; }
            .schil:not(.telefoon) aside.zijbalk nav.menu, .schil:not(.telefoon) aside.zijbalk .wie { display: none; flex-basis: 100%; }
            .schil:not(.telefoon) aside.zijbalk.open nav.menu { display: flex; }
            .schil:not(.telefoon) aside.zijbalk.open .wie { display: block; margin-top: 0; }
            nav.menu .groep { padding-top: 8px; }
            .schil > main { width: 100%; max-width: 100%; }
        }
        main { max-width: 30rem; margin: 8vh auto; padding: 0 1rem; }
        main.breed { max-width: 60rem; margin-top: 2rem; }
        main.vol { max-width: 1500px; margin: 0; padding: 24px 32px; }
        @media (max-width: 800px) { main.vol { padding: 16px 12px; } }
        .kaart { background: #fff; border: 1px solid var(--rand); border-radius: 8px; padding: 1.5rem; }
        h1 { margin: 0 0 1rem; font-family: 'Exo 2', Inter, sans-serif; font-size: 1.75rem; font-weight: 700; }
        h2 { margin: 0 0 .5rem; font-size: 1.05rem; font-weight: 700; }
        p { line-height: 1.5; }
        .zacht { color: var(--zacht); }
        label { display: block; font-weight: 600; margin: 1rem 0 .35rem; }
        input[type=text], input[type=email], input[type=password], input[type=date], input[type=search], input[type=tel], input[type=number] { width: 100%; padding: .55rem .7rem; font-size: 14px; font-family: inherit; border: 1px solid #cfd4db; border-radius: 6px; background: #fff; color: var(--tekst); }
        select, textarea { width: 100%; padding: .55rem .7rem; font-size: 14px; border: 1px solid #cfd4db; border-radius: 6px; background: #fff; font-family: inherit; color: var(--tekst); }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--zwart); outline-offset: 0; border-color: var(--zwart); }
        .knop { display: inline-block; width: 100%; margin-top: 1.25rem; padding: .65rem 1rem; font-size: 14px; font-weight: 600; font-family: inherit; color: #fff; background: var(--zwart); border: 1px solid var(--zwart); border-radius: 6px; cursor: pointer; text-align: center; }
        .knop:hover { background: #333; text-decoration: none; }
        a.knop, a.knop:visited { color: #fff; }
        .knop[disabled] { opacity: .45; cursor: not-allowed; }
        .knop.klein { width: auto; margin: 0; padding: .45rem .9rem; }
        .knop.licht, a.knop.licht, a.knop.licht:visited { background: #fff; color: var(--zwart); border: 1px solid #cfd4db; }
        .knop.licht:hover { background: var(--hover); border-color: #aab2bd; }
        .knop.gevaar { background: #fff; color: var(--fout); border-color: #e8b4b4; }
        .knop.gevaar:hover { background: var(--fout); color: #fff; border-color: var(--fout); }
        .gevarenzone { margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--rand); }
        .gevarenzone h2 { font-size: .95rem; }
        .fout { color: var(--fout); margin: .4rem 0 0; font-size: .95rem; }
        .melding { background: #fff; border: 1px solid var(--rand); border-left: 0; box-shadow: inset 3px 0 0 #2e9150; border-radius: 6px; padding: .6rem .9rem; margin-bottom: 1rem; }
        .qr { text-align: center; margin: 1rem 0; }
        .geheim { font-family: ui-monospace, monospace; letter-spacing: .05em; background: #f3f4f6; padding: .5rem; border-radius: 6px; text-align: center; word-break: break-all; }
        .codes { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; font-family: ui-monospace, monospace; font-size: 1.1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .6rem .75rem; border-bottom: 1px solid #eef0f3; vertical-align: top; }
        th { font-size: 12px; color: var(--zacht); font-weight: 600; background: #fafbfc; border-bottom-color: var(--rand); }
        tbody tr:last-child td { border-bottom: 0; }
        tr.uit td { color: var(--zacht); }
        tr.klikbaar { cursor: pointer; }
        tr.klikbaar:hover td { background: var(--hover); }
        tr.klikbaar a:hover { text-decoration: none; }
        td.nr { font-weight: 700; white-space: nowrap; }
        .label { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: var(--zacht); white-space: nowrap; }
        .label::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #9aa4b1; }
        .label.uit { color: var(--zacht); }
        .kop { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .kop h1 { margin: 0; }
        .vinkje { display: flex; gap: .5rem; align-items: center; font-weight: 600; margin-top: 1rem; }
        .vinkje input { width: 1.1rem; height: 1.1rem; accent-color: var(--zwart); }
        .blok { margin-top: 1.5rem; }
        .tabel-scroll { overflow-x: auto; }
        td.getal, th.getal { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .codes span { background: #f3f4f6; border-radius: 6px; padding: .4rem; text-align: center; }
        /* Status: alleen een gekleurd bolletje */
        .status-concept::before { background: #9aa4b1; }
        .status-verzonden { color: #1d4f8a; } .status-verzonden::before { background: #2f6fbf; }
        .status-akkoord { color: #1f6b3a; } .status-akkoord::before { background: #2e9150; }
        .status-afgewezen { color: #991b1b; } .status-afgewezen::before { background: #c63c3c; }
        /* Zoek- en filterbalk */
        .zoekbalk { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: center; }
        .zoekbalk input[type=search] { flex: 1 1 20rem; width: auto; }
    .tabbladen { display: flex; gap: 0; margin-bottom: 1rem; border-bottom: 1px solid var(--rand); }
    .tabbladen a { display: flex; flex-direction: column; padding: .5rem 1.1rem .6rem; color: var(--zacht); border: 1px solid transparent; border-bottom: 0; border-radius: 6px 6px 0 0; background: #eef0f3; margin-right: 2px; min-width: 6rem; }
    .tabbladen a strong { font-size: 1.35rem; font-weight: 600; color: var(--tekst); }
    .tabbladen a:hover { text-decoration: none; color: var(--tekst); }
    .tabbladen a.aan { background: #fff; border-color: var(--rand); border-top: 2px solid var(--tekst); margin-bottom: -1px; color: var(--tekst); }
        .filters { display: flex; gap: 6px; flex-wrap: wrap; }
        .filters a { padding: .5rem .8rem; border: 1px solid var(--rand); background: #fff; border-radius: 6px; color: var(--zacht); }
        .filters a:hover { text-decoration: none; border-color: #aab2bd; color: var(--tekst); }
        .filters a.aan { background: var(--zwart); border-color: var(--zwart); color: #fff; font-weight: 600; }
        .kaart.tabel { padding: 0; overflow: hidden; }
        .bladeren { display: flex; gap: 1rem; justify-content: center; align-items: center; }
    </style>
    @stack('stijl')
</head>
<body>
@auth
<div class="schil{{ auth()->user()->rol->value === 'medewerker' ? ' telefoon' : '' }}">
    <aside class="zijbalk">
        <a class="merk" href="{{ route('start') }}" aria-label="Start">
            <svg viewBox="0 0 1792 2069" aria-hidden="true"><path d="M0 517 895 0l897 517v388h-362V725L1075 520v385H715V520L360 725v180H0zM0 1162h360v181l355 205v-386h360v386l355-205v-181h362v424l-897 483L0 1586z"/></svg>
            <span>H.METALWORKS<small>{{ str_contains(config('app.name'), 'test') ? 'testomgeving' : 'app' }}</small></span>
        </a>
        <button type="button" class="menuknop" aria-expanded="false" onclick="var a=this.closest('aside');a.classList.toggle('open');this.setAttribute('aria-expanded',a.classList.contains('open'))">☰ Menu</button>
        @php
            $rol = auth()->user()->rol->value;
            $ico = [
                'offertes' => '<path d="M6 3h9l3 3v15H6z"/><path d="M9 11h6M9 15h6"/>',
                'opdrachten' => '<path d="M9 4h6v3H9z"/><path d="M9 5H6v16h12V5h-3M9 12l2 2 4-4"/>',
                'materiaalprijzen' => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 12l9 4 9-4M3 17l9 4 9-4"/>',
                'relaties' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5M16 11a3 3 0 1 0 0-6M21 20c0-2-1-4-4-5"/>',
                'planning' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
                'verdeling' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5M14 15.5c3 0 6 1.5 6 4.5"/>',
                'verkoopfacturen' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
                'inkoopfacturen' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M12 7v7M9 11l3 3 3-3"/>',
                'uren' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
                'gebruikers' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
                'controle' => '<path d="M4 12l5 5L20 6"/>',
                'instellingen' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>',
            ];
            $item = fn ($route, $naam, $ico) => '<a href="'.route($route.'.index').'"'.(request()->routeIs($route.'.*') ? ' class="actief" aria-current="page"' : '').'><svg viewBox="0 0 24 24" aria-hidden="true">'.$ico.'</svg>'.$naam.'</a>';
        @endphp
        <nav class="menu" aria-label="Hoofdmenu">
            @if ($rol === 'kantoor')
                <div class="groep">Verkoop</div>
                {!! $item('offertes', 'Offertes', $ico['offertes']) !!}
                {!! $item('opdrachten', 'Opdrachten', $ico['opdrachten']) !!}
                {!! $item('planning', 'Planning', $ico['planning']) !!}
                {!! $item('verdeling', 'Verdeling', $ico['verdeling']) !!}
                {!! $item('uren', 'Uren controleren', $ico['uren']) !!}
                {!! $item('verkoopfacturen', 'Verkoopfacturen', $ico['verkoopfacturen']) !!}
                {!! $item('inkoopfacturen', 'Inkoopfacturen', $ico['inkoopfacturen']) !!}
                @if (Route::has('relaties.index')) {!! $item('relaties', 'Relaties', $ico['relaties']) !!} @endif
                {!! $item('materiaalprijzen', 'Materiaalprijzen', $ico['materiaalprijzen']) !!}
            @endif
            @if ($rol === 'werkplaats')
                <div class="groep">Werkplaats</div>
                {!! $item('opdrachten', 'Opdrachten', $ico['opdrachten']) !!}
                {!! $item('planning', 'Planning', $ico['planning']) !!}
                {!! $item('verdeling', 'Verdeling', $ico['verdeling']) !!}
                {!! $item('uren', 'Uren controleren', $ico['uren']) !!}
            @endif
            @if (in_array($rol, ['kantoor', 'werkplaats'], true))
                <div class="groep">Beheer</div>
                {!! $item('gebruikers', 'Gebruikers', $ico['gebruikers']) !!}
            @endif
            @if ($rol === 'kantoor')
                {!! $item('controle', 'Controle', $ico['controle']) !!}
                {!! $item('instellingen', 'Instellingen', $ico['instellingen']) !!}
            @endif
        </nav>
        <div class="wie">
            <strong>Ingelogd: {{ auth()->user()->name }}</strong><span class="rol">{{ auth()->user()->rol->label() }}</span>
            <form method="post" action="{{ route('uitloggen') }}">
                @csrf
                <button type="submit">Uitloggen</button>
            </form>
        </div>
    </aside>
@endauth
<main class="@yield('mainklasse')">
    @if (session('melding'))
        <div class="melding">{{ session('melding') }}</div>
    @endif
    @yield('inhoud')
</main>
@auth
</div>
@endauth
<script>
    // Klik ergens op een rij met data-href: open die pagina (de link in de rij blijft voor toetsenbord en nieuw tabblad).
    document.addEventListener('click', function (e) {
        var rij = e.target.closest('tr[data-href]');
        if (!rij || e.target.closest('a, button, input, select, textarea, label') || window.getSelection().toString()) return;
        if (e.ctrlKey || e.metaKey) { window.open(rij.dataset.href); } else { window.location = rij.dataset.href; }
    });
</script>
@stack('script')
</body>
</html>

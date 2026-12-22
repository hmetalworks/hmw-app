<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titel', 'Start') – {{ config('app.name') }}</title>
    <style>
        :root { --blauw: #1e3a5f; --rand: #e5e7eb; --tekst: #1f2937; --zacht: #6b7280; --fout: #b91c1c; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f4f5f7; color: var(--tekst); }
        header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .75rem 1.25rem; background: var(--blauw); color: #fff; }
        header .naam { font-weight: 600; }
        header nav { display: flex; gap: 1.25rem; align-items: center; }
        header a { color: #fff; text-decoration: none; }
        header a:hover { text-decoration: underline; }
        header .wie { font-size: .9rem; opacity: .9; }
        header form { margin: 0; }
        header button { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.5); border-radius: 6px; padding: .35rem .75rem; cursor: pointer; }
        main { max-width: 30rem; margin: 8vh auto; padding: 0 1rem; }
        main.breed { max-width: 60rem; margin-top: 2rem; }
        .kaart { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.1); padding: 1.75rem; }
        h1 { margin: 0 0 1rem; font-size: 1.4rem; }
        h2 { margin: 0 0 .5rem; font-size: 1.1rem; }
        p { line-height: 1.5; }
        .zacht { color: var(--zacht); }
        label { display: block; font-weight: 600; margin: 1rem 0 .35rem; }
        input[type=text], input[type=email], input[type=password] { width: 100%; padding: .7rem .8rem; font-size: 1.05rem; border: 1px solid #cbd5e1; border-radius: 8px; }
        input:focus { outline: 2px solid var(--blauw); outline-offset: 1px; }
        .knop { display: inline-block; width: 100%; margin-top: 1.25rem; padding: .8rem; font-size: 1.05rem; font-weight: 600; color: #fff; background: var(--blauw); border: 0; border-radius: 8px; cursor: pointer; text-align: center; text-decoration: none; }
        .fout { color: var(--fout); margin: .4rem 0 0; font-size: .95rem; }
        .melding { background: #eef2ff; border-radius: 8px; padding: .6rem .8rem; margin-bottom: 1rem; }
        .qr { text-align: center; margin: 1rem 0; }
        .geheim { font-family: ui-monospace, monospace; letter-spacing: .05em; background: #f3f4f6; padding: .5rem; border-radius: 6px; text-align: center; word-break: break-all; }
        .codes { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; font-family: ui-monospace, monospace; font-size: 1.1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .6rem .5rem; border-bottom: 1px solid var(--rand); vertical-align: top; }
        th { font-size: .85rem; color: var(--zacht); font-weight: 600; }
        tr.uit td { color: var(--zacht); }
        .label { display: inline-block; padding: .1rem .5rem; border-radius: 999px; font-size: .8rem; background: #e0e7ff; color: #3730a3; }
        .label.uit { background: #f3f4f6; color: var(--zacht); }
        .kop { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem; }
        .kop h1 { margin: 0; }
        .knop.klein { width: auto; margin: 0; padding: .5rem 1rem; font-size: .95rem; }
        .knop.licht { background: #fff; color: var(--blauw); border: 1px solid var(--blauw); }
        select, textarea { width: 100%; padding: .7rem .8rem; font-size: 1.05rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-family: inherit; }
        .vinkje { display: flex; gap: .5rem; align-items: center; font-weight: 600; margin-top: 1rem; }
        .vinkje input { width: 1.2rem; height: 1.2rem; }
        .blok { margin-top: 1.5rem; }
        .tabel-scroll { overflow-x: auto; }
        td.getal, th.getal { text-align: right; white-space: nowrap; }
        .codes span { background: #f3f4f6; border-radius: 6px; padding: .4rem; text-align: center; }
    </style>
</head>
<body>
@auth
    <header>
        <nav>
            <a class="naam" href="{{ route('start') }}">{{ config('app.name') }}</a>
            @if (in_array(auth()->user()->rol->value, ['kantoor', 'werkplaats'], true))
                <a href="{{ route('gebruikers.index') }}">Gebruikers</a>
            @endif
            @if (auth()->user()->rol->value === 'kantoor')
                <a href="{{ route('controle.index') }}">Controle</a>
            @endif
        </nav>
        <span class="wie">{{ auth()->user()->name }} · {{ auth()->user()->rol->label() }}</span>
        <form method="post" action="{{ route('uitloggen') }}">
            @csrf
            <button type="submit">Uitloggen</button>
        </form>
    </header>
@endauth
<main class="@yield('mainklasse')">
    @if (session('melding'))
        <div class="melding">{{ session('melding') }}</div>
    @endif
    @yield('inhoud')
</main>
</body>
</html>

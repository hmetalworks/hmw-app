{{-- Tabbladen met aantallen (zoals Gripp). Nodig: $tabbladen (sleutel => naam), $aantallen, $actief, $link (fn sleutel => url). --}}
<nav class="tabbladen" aria-label="{{ $label ?? 'Tabbladen' }}">
    @foreach ($tabbladen as $t => $naam)
        <a href="{{ $link($t) }}" @class(['aan' => $actief === $t]) @if ($actief === $t) aria-current="page" @endif>
            <span>{{ $naam }}</span><strong>{{ $aantallen[$t] }}</strong></a>
    @endforeach
</nav>

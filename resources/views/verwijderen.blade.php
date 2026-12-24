{{-- Apart blok onderaan een wijzigpagina: rood, met bevestiging. $actie, $vraag, $knop, optioneel $uitleg en $geblokkeerd. --}}
<section class="gevarenzone">
    <h2>Verwijderen</h2>
    @error('verwijderen')<p class="fout">{{ $message }}</p>@enderror
    @if (! empty($geblokkeerd))
        <p class="zacht">{{ $geblokkeerd }}</p>
    @else
        <p class="zacht">{{ $uitleg ?? 'Dit kan niet ongedaan worden gemaakt. Het verwijderen komt 60 dagen in het logboek bij Controle.' }}</p>
        <form method="post" action="{{ $actie }}" onsubmit="return confirm(this.dataset.vraag)" data-vraag="{{ $vraag }}">
            @csrf
            @method('delete')
            <button type="submit" class="knop klein gevaar">{{ $knop }}</button>
        </form>
    @endif
</section>

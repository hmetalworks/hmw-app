{{-- Regels van een groep invullen (offerte uit de app). Verwacht: $offerte, $groep, $producten, $eenheden. --}}
@php($euro = fn (int $c) => number_format($c / 100, 2, ',', ''))
<form method="post" action="{{ route('offertes.regels.update', [$offerte->nummer, $groep->id]) }}" class="regelsform">
    @csrf
    @method('put')
    <div class="tabel-scroll">
    <table class="regels bewerken">
        <thead><tr>
            <th>Regel</th><th>Omschrijving</th><th class="getal">Aantal</th><th>Eenheid</th>
            <th class="getal intern">Inkoop €</th><th class="getal">Verkoop €</th><th class="getal">Korting %</th><th class="getal">Totaal</th>
            <th title="Verwijderen">✕</th>
        </tr></thead>
        <tbody>
        @foreach ($groep->regels as $regel)
            @php($n = "regels[{$regel->id}]")
            <tr @class(['leeg' => $regel->isLeeg()])>
                <td><strong>{{ $regel->product_naam ?? 'Vrije regel' }}</strong></td>
                <td><textarea name="{{ $n }}[omschrijving]" rows="2" aria-label="Omschrijving">{{ old("regels.{$regel->id}.omschrijving", $regel->omschrijving) }}</textarea></td>
                <td class="getal"><input type="text" inputmode="decimal" class="smal" name="{{ $n }}[aantal]" aria-label="Aantal" value="{{ old("regels.{$regel->id}.aantal", \App\Support\Bedrag::getal((string) $regel->aantal, 10)) }}"></td>
                <td>
                    <select name="{{ $n }}[eenheid]" aria-label="Eenheid">
                        @foreach (collect($eenheden)->push($regel->eenheid)->filter()->unique() as $e)
                            <option value="{{ $e }}" @selected($e === $regel->eenheid)>{{ $e }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="getal intern"><input type="text" inputmode="decimal" class="smal" name="{{ $n }}[inkoop]" aria-label="Inkoopprijs" value="{{ old("regels.{$regel->id}.inkoop", $euro($regel->inkoopprijs_cent)) }}"></td>
                <td class="getal"><input type="text" inputmode="decimal" class="smal" name="{{ $n }}[verkoop]" aria-label="Verkoopprijs" value="{{ old("regels.{$regel->id}.verkoop", $euro($regel->verkoopprijs_cent)) }}"></td>
                <td class="getal"><input type="text" inputmode="decimal" class="smaller" name="{{ $n }}[korting]" aria-label="Korting" value="{{ old("regels.{$regel->id}.korting", \App\Support\Bedrag::getal((string) $regel->korting_procent)) }}"></td>
                <td class="getal"><strong>{{ \App\Support\Bedrag::tekst($regel->totaalCent()) }}</strong></td>
                <td><input type="checkbox" name="verwijder[]" value="{{ $regel->id }}" aria-label="Regel verwijderen" title="Aanvinken en opslaan om te verwijderen"></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="regelknoppen"><button type="submit" class="knop klein">Regels opslaan</button></div>
</form>
<div class="regelknoppen">
    <form method="post" action="{{ route('offertes.regels.store', [$offerte->nummer, $groep->id]) }}">
        @csrf
        <button type="submit" class="knop klein licht">+ Vrije regel</button>
    </form>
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
</div>
<p class="zacht klein regeluitleg">Eerst "Regels opslaan" voordat je een regel toevoegt, anders gaan niet-opgeslagen wijzigingen verloren. Regels met aantal 0 tellen niet mee.</p>
@once
@push('stijl')
<style>
    table.bewerken td { vertical-align: top; padding: 6px 6px; }
    table.bewerken textarea { font-size: 13px; padding: 4px 6px; min-width: 16rem; }
    table.bewerken input.smal { width: 6.5rem; font-size: 13px; padding: 4px 6px; text-align: right; }
    table.bewerken input.smaller { width: 4rem; font-size: 13px; padding: 4px 6px; text-align: right; }
    table.bewerken select { font-size: 13px; padding: 4px 6px; width: auto; }
    table.bewerken tr.leeg td { background: #fafafa; }
    .regelknoppen { display: flex; gap: 8px; flex-wrap: wrap; padding: 8px 16px; align-items: center; }
    .regelknoppen form { margin: 0; display: flex; gap: 8px; }
    .productform select { width: auto; max-width: 22rem; font-size: 14px; padding: .45rem .6rem; }
    .regeluitleg { padding: 0 16px 10px; margin: 0; }
</style>
@endpush
@endonce

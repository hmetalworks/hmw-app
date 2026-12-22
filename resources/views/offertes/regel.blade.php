<tr>
    <td><strong>{{ $regel->product_naam ?? '—' }}</strong></td>
    <td class="omschrijving">{{ $regel->omschrijving }}</td>
    <td class="getal">{{ $regel->aantalTekst() }} {{ $regel->eenheid }}</td>
    <td class="getal intern">{{ \App\Support\Bedrag::tekst($regel->inkoopprijs_cent) }}</td>
    <td class="getal">{{ \App\Support\Bedrag::tekst($regel->verkoopprijs_cent) }}</td>
    <td class="getal">@if ((float) $regel->korting_procent != 0) <span style="color:#b45309">−{{ \App\Support\Bedrag::getal((string) $regel->korting_procent) }}%</span> @else <span class="zacht">—</span> @endif</td>
    <td class="getal"><strong>{{ \App\Support\Bedrag::tekst($regel->totaalCent()) }}</strong></td>
</tr>

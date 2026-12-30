{{-- Eén groep als regel op de offerte-PDF. --}}
@use('App\Support\Bedrag')
<tr>
    <td style="width:88mm"><div class="naam">{{ $g['naam'] }}</div>@if ($g['omschrijving'])<div class="oms">{!! nl2br(e($g['omschrijving'])) !!}</div>@endif</td>
    <td class="a">{{ Bedrag::getal((string) $g['aantal'], 4) }} stuks</td>
    <td class="n p">{{ Bedrag::tekst($g['prijs_per_stuk']) }}</td>
    <td class="n t">{{ Bedrag::tekst($g['totaal']) }}@if ($g['optie'])<div class="grijs" style="font-weight:normal; font-size:7pt">incl. btw {{ Bedrag::tekst($g['incl']) }}</div>@endif</td>
</tr>
@foreach ($g['regels'] ?? [] as $r)
<tr class="detail">
    <td style="padding-left:4mm">{{ $r['naam'] }}@if ($r['omschrijving'])<div class="oms">{!! nl2br(e($r['omschrijving'])) !!}</div>@endif</td>
    <td class="a">{{ Bedrag::getal($r['aantal'], 4) }} {{ $r['eenheid'] }}</td>
    <td class="n p">{{ Bedrag::tekst($r['prijs']) }}@if ($r['korting'])<div class="grijs" style="font-size:7pt">-{{ Bedrag::getal($r['korting']) }}%</div>@endif</td>
    <td class="n t" style="font-weight:normal">{{ Bedrag::tekst($r['totaal']) }}</td>
</tr>
@endforeach

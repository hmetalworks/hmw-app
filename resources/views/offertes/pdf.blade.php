@use('App\Support\Bedrag')
@php
    $euro = fn (int $c) => Bedrag::tekst($c);
    $stuks = fn ($a) => Bedrag::getal((string) $a, 4).' stuks';
    $alleenOpties = empty($vast) && ! empty($opties);
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<title>Offerte {{ $offerte->nummer }}</title>
<style>
    @font-face { font-family: 'Roboto'; font-weight: normal; src: url('{{ $fonts }}/Roboto-Light.ttf') format('truetype'); }
    @font-face { font-family: 'Roboto'; font-weight: bold; src: url('{{ $fonts }}/Roboto-Medium.ttf') format('truetype'); }
    @font-face { font-family: 'Russo One'; font-weight: normal; src: url('{{ $fonts }}/RussoOne-Regular.ttf') format('truetype'); }
    @page { margin: 54mm 18mm 30mm 18mm; }
    body { font-family: 'Roboto'; font-size: 8.5pt; color: #222; line-height: 1.3; }
    #achtergrond { position: fixed; top: -54mm; left: -18mm; width: 210mm; height: 297mm; z-index: -1; }
    strong, b, th { font-weight: bold; }
    .grijs { color: #777; }
    h1 { font-family: 'Russo One'; font-weight: normal; font-size: 17pt; text-align: center; margin: -6mm 0 0; letter-spacing: .5pt; }
    .onderwerp { text-align: center; font-size: 9.5pt; margin: 0 0 4mm; }
    .lijn { border-top: .6pt solid #bbb; margin: 0 0 3mm; }
    .kop { width: 100%; border-collapse: collapse; margin-bottom: 7mm; }
    .kop td { vertical-align: top; padding: 0; }
    .label { font-size: 6pt; letter-spacing: .8pt; text-transform: uppercase; color: #888; }
    .aan { font-size: 9pt; line-height: 1.35; }
    .vak { background: #f0f0f0; width: 78mm; padding: 2.5mm 3mm; }
    .vak table { width: 100%; border-collapse: collapse; }
    .vak td { padding: 1.2mm 0; font-size: 8.5pt; }
    .vak td.label { font-size: 6pt; vertical-align: middle; }
    .vak td.w { text-align: right; }
    table.regels { width: 100%; border-collapse: collapse; }
    table.regels th { background: #1a1a1a; color: #fff; font-size: 6pt; letter-spacing: .8pt; text-transform: uppercase; padding: 2mm 3mm; text-align: right; }
    table.regels th.o { text-align: left; }
    table.regels td { padding: 3mm; vertical-align: top; border-bottom: .6pt solid #ddd; }
    table.regels tr { page-break-inside: avoid; }
    table.regels td.n { text-align: right; white-space: nowrap; }
    table.regels td.a { white-space: nowrap; }
    table.regels td.p { color: #777; }
    table.regels td.t { font-weight: bold; }
    .naam { font-weight: bold; font-size: 8.5pt; }
    .oms { color: #777; margin-top: .8mm; }
    .totalen { width: 100%; border-collapse: collapse; margin-top: 3mm; page-break-inside: avoid; }
    .totalen td { padding: 1.3mm 3mm; text-align: right; }
    .totalen .hoofd td { background: #f0f0f0; font-size: 9.5pt; padding: 2.5mm 3mm; border-top: 1.2pt solid #1a1a1a; }
    .totalen .klein td { color: #999; font-size: 8pt; }
    .optiekop { font-weight: bold; font-size: 9pt; margin-bottom: 2mm; }
    table.regels .a { width: 18mm; text-align: center; }
    table.regels .p { width: 20mm; }
    table.regels .t { width: 22mm; }
    .slot { margin-top: 9mm; page-break-inside: avoid; }
    .slot p { margin: 0 0 2.5mm; }
    .teken { width: 100%; border-collapse: collapse; margin-top: 6mm; }
    .teken td { width: 50%; vertical-align: top; padding: 0; }
    .handtekening { height: 17mm; margin: 2mm 0 3mm; }
    .handtekening img { height: 15mm; }
</style>
</head>
<body>
<img id="achtergrond" src="{{ $achtergrond }}" alt="">

<h1>OFFERTE</h1>
<p class="onderwerp">{{ $offerte->onderwerp }}</p>
<div class="lijn"></div>

<table class="kop">
    <tr>
        <td class="aan">
            <div class="label">Aan</div>
            @foreach ($aan as $r) {{ $r }}<br> @endforeach
        </td>
        <td style="width:84mm; padding-top: 4mm">
            <div class="vak"><table>
                <tr><td class="label">Offertenummer</td><td class="w">{{ $offerte->nummer }}</td></tr>
                <tr><td class="label">Datum</td><td class="w">{{ $offerte->datum->format('d-m-Y') }}</td></tr>
                @if ($offerte->klantreferentie)<tr><td class="label">Uw referentie</td><td class="w">{{ $offerte->klantreferentie }}</td></tr>@endif
                <tr><td class="label">Geldig tot</td><td class="w">{{ $offerte->geldig_dagen }} dagen na datum</td></tr>
            </table></div>
        </td>
    </tr>
</table>

@foreach (array_filter([['regels' => $vast, 'kop' => null], ['regels' => $opties, 'kop' => $alleenOpties ? 'Kies uw optie' : 'Opties (niet in het totaal)']], fn ($b) => ! empty($b['regels'])) as $blok)
    {{-- Kop + eerste regel blijven bij elkaar (geen losse kop onderaan een pagina); de rest mag doorlopen. --}}
    <div style="page-break-inside: avoid; @if ($blok['kop']) margin-top: 6mm; @endif">
        @if ($blok['kop'])<div class="optiekop">{{ $blok['kop'] }}</div>@endif
        <table class="regels">
            <thead><tr><th class="o" style="width:88mm">Omschrijving</th><th class="a">Aantal</th><th class="p">Prijs</th><th class="t">Totaal</th></tr></thead>
            <tbody>@include('offertes.pdf-regel', ['g' => $blok['regels'][0]])</tbody>
        </table>
    </div>
    @if (count($blok['regels']) > 1)
        <table class="regels"><tbody>
            @foreach (array_slice($blok['regels'], 1) as $g) @include('offertes.pdf-regel', ['g' => $g]) @endforeach
        </tbody></table>
    @endif
    @if (! $blok['kop'])
        <table class="totalen">
            <tr class="hoofd"><td style="width:60%; background:none; border:none"></td><td>Totaal exclusief btw</td><td style="width:26mm"><strong>{{ $euro($totalen['excl']) }}</strong></td></tr>
            <tr class="klein"><td></td><td>{{ $btwLabel }}</td><td>{{ $euro($totalen['btw']) }}</td></tr>
            <tr class="klein"><td></td><td>Totaal inclusief btw</td><td>{{ $euro($totalen['incl']) }}</td></tr>
        </table>
    @endif
@endforeach

<div class="slot">
    <p>Deze offerte is {{ $offerte->geldig_dagen }} dagen geldig. Alle genoemde prijzen zijn in euro’s exclusief btw, tenzij anders vermeld, en omvatten
        alleen de werkzaamheden genoemd in deze offerte en de bijbehorende specificatie. Ondergetekende heeft de algemene
        voorwaarden gelezen en begrepen, en gaat akkoord met deze voorwaarden.</p>
    <p>Wij vertrouwen erop u hiermee een passende offerte te hebben gedaan en zien uw reactie graag tegemoet.</p>
    <table class="teken">
        <tr>
            <td>Met vriendelijke groet
                <div class="handtekening">@if ($handtekening)<img src="{{ $handtekening }}" alt="">@endif</div>
                H. Metal Works B.V.<br>{{ $ondertekenaar }}</td>
            <td>Voor akkoord
                <div class="handtekening"></div>
                {{ $offerte->relatie_naam }}<br>{{ $offerte->contactpersoon_naam }}</td>
        </tr>
    </table>
</div>
</body>
</html>

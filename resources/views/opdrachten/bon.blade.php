@use('App\Support\Bedrag')
{{-- Opdrachtbon (A4, print): NERGENS prijzen of bedragen. --}}
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<title>Opdrachtbon {{ $opdracht->nummer }}</title>
<style>
    @font-face { font-family: 'Roboto'; font-weight: normal; src: url('{{ $fonts }}/Roboto-Light.ttf') format('truetype'); }
    @font-face { font-family: 'Roboto'; font-weight: bold; src: url('{{ $fonts }}/Roboto-Medium.ttf') format('truetype'); }
    @page { margin: 12mm 13mm 14mm 13mm; }
    body { font-family: 'Roboto'; font-size: 9.5pt; color: #111; line-height: 1.35; }
    b, strong { font-weight: bold; }
    .kop { width: 100%; border-collapse: collapse; }
    .kop td { vertical-align: top; padding: 0; }
    .week { width: 22mm; height: 22mm; background: #0f172a; color: #fff; text-align: center; border-radius: 2.5mm; }
    .week .w { font-size: 7.5pt; letter-spacing: 1pt; padding-top: 3mm; }
    .week .n { font-size: 28pt; font-weight: bold; line-height: 1; }
    .titel { padding-left: 4mm !important; }
    .titel .nr { font-size: 9.5pt; color: #4b5563; }
    .titel .naam { font-size: 17pt; font-weight: bold; line-height: 1.15; }
    .titel .klant { font-size: 12.5pt; margin-top: .5mm; }
    .qr { width: 26mm; text-align: center; font-size: 6.5pt; color: #4b5563; }
    .qr img { width: 24mm; height: 24mm; }
    .gegevens { width: 100%; border-collapse: collapse; margin-top: 5mm; border: .6pt solid #d1d5db; }
    .gegevens td { padding: 1.4mm 3mm; vertical-align: top; }
    .gegevens td.l { font-weight: bold; width: 28mm; }
    .groep { margin-top: 4mm; border: .8pt solid #111; border-radius: 1.5mm; page-break-inside: avoid; }
    .groepkop { background: #0f172a; color: #fff; padding: 1.6mm 3mm; font-weight: bold; }
    .groepkop span { float: right; }
    .groepoms { padding: 2mm 3mm; font-size: 10pt; line-height: 1.4; }
    .vak { margin-top: 4mm; border: .6pt solid #9ca3af; border-radius: 1.5mm; page-break-inside: avoid; }
    .vak .k { background: #f3f4f6; padding: 1.3mm 3mm; font-size: 8.5pt; font-weight: bold; border-bottom: .6pt solid #9ca3af; }
    .vak .b { padding: 2mm 3mm; font-size: 8.5pt; color: #4b5563; }
    .hokje { display: inline-block; width: 3mm; height: 3mm; border: .7pt solid #111; vertical-align: -0.5mm; margin-left: 2mm; }
    .voet { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 7pt; color: #6b7280; border-top: .6pt solid #e5e7eb; padding-top: 1.5mm; }
    .voet span { float: right; }
</style>
</head>
<body>
<div class="voet">Geprint {{ now()->format('d-m-Y') }} · geen prijzen op de bon<span>H. Metal Works</span></div>

<table class="kop"><tr>
    <td style="width:22mm">
        <div class="week"><div class="w">WEEK</div><div class="n">{{ $week ?? '–' }}</div></div>
    </td>
    <td class="titel">
        <div class="nr">Opdracht {{ $opdracht->nummer }}</div>
        <div class="naam">{{ $opdracht->relatie_naam ?: 'Geen klant' }}</div>
        <div class="klant">{{ $opdracht->onderwerp }}</div>
    </td>
    <td class="qr"><img src="{{ $qr }}" alt=""><br>Scan om te klokken</td>
</tr></table>

<table class="gegevens">
    <tr><td class="l">Leverdatum</td><td>{{ $opdracht->leverdatum ? $opdracht->leverdatum->locale('nl')->isoFormat('dd DD-MM-YYYY') : '—' }}</td>
        <td class="l">Contactpersoon</td><td>{{ $contact ?: '—' }}</td></tr>
    <tr><td class="l">Uren</td><td>{{ $uren !== null ? Bedrag::getal($uren).' uur' : 'Nacalculatie' }}</td>
        <td class="l">Telefoon</td><td>{{ $telefoon ?: '—' }}</td></tr>
    <tr><td class="l">{{ $opdracht->montage_datum ? 'Montage' : '' }}</td><td><strong>{{ $opdracht->montage_datum ? ucfirst($opdracht->montageTekst()) : '' }}</strong></td>
        <td class="l">Referentie</td><td>{{ $opdracht->klantreferentie ?: '—' }}</td></tr>
</table>

@foreach ($groepen as $g)
    <div class="groep">
        <div class="groepkop">{{ $g['letter'] }} · {{ $g['naam'] }}<span>{{ Bedrag::getal((string) $g['aantal'], 4) }}×</span></div>
        @if ($g['omschrijving'])<div class="groepoms">{!! nl2br(e($g['omschrijving'])) !!}</div>@endif
    </div>
@endforeach

<div class="vak"><div class="k">Materiaal intern</div><div class="b" style="height:30mm">Extern materiaal gebruikt?&nbsp;&nbsp; <span class="hokje"></span> Ja&nbsp;&nbsp;&nbsp; <span class="hokje"></span> Nee</div></div>
<div class="vak"><div class="k">Overig / opmerkingen</div><div class="b" style="height:24mm"></div></div>
<div class="vak"><div class="k">Uren (alleen als klokken niet lukt)</div><div class="b" style="height:16mm"></div></div>
</body>
</html>

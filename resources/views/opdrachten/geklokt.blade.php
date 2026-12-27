{{-- Stap 4a: geklokte uren op de opdracht (kantoor en werkplaats; geen bedragen). --}}
@php $klokregels = $opdracht->klokregels()->with('user', 'correcties.user', 'waterjet', 'fotos')->get(); $waterjet = $klokregels->sum(fn ($k) => $k->waterjetMinuten()); @endphp
<section class="kaart klein-kaart geklokt">
    <h2>Geklokt <span class="zacht">· {{ \App\Support\Bedrag::getal($klokregels->sum(fn ($k) => $k->minuten()) / 60) }} uur{{ $waterjet ? ' · waterjet '.$waterjet.' min' : '' }}</span></h2>
    @if ($klokregels->isEmpty())
        <p class="zacht klein">Nog niet geklokt. Scan de QR-code op de opdrachtbon met de telefoon om te klokken.</p>
    @else
        <table class="kloktabel">
            <thead><tr><th>Wie</th><th>Datum</th><th>Tijd</th><th class="getal">Uren</th><th class="getal">Waterjet</th></tr></thead>
            <tbody>
            @foreach ($klokregels as $k)
                <tr><td>{{ $k->user->name }}</td>
                    <td class="nowrap">{{ $k->start->locale('nl')->isoFormat('dd DD-MM') }}</td>
                    <td class="nowrap">{{ $k->start->format('H:i') }} – @if ($k->isLopend())<strong>loopt</strong>@else{{ $k->stop->format($k->stop->isSameDay($k->start) ? 'H:i' : 'd-m H:i') }}@endif</td>
                    <td class="getal nowrap">{{ \App\Support\Bedrag::getal($k->minuten() / 60) }}</td>
                    <td class="getal">{!! $k->waterjet->map(fn ($w) => '<span class="nowrap">'.e($w->tekst()).'</span>')->implode('<br>') !!}</td></tr>
                @if ($k->opmerking || $k->fotos->isNotEmpty())
                    <tr class="opmerking"><td colspan="5">
                        @if ($k->opmerking)<div class="tekst">“{{ $k->opmerking }}”</div>@endif
                        @if ($k->fotos->isNotEmpty())
                            <div class="minifotos">@foreach ($k->fotos as $f)<a href="{{ route('klokken.foto', $f) }}" target="_blank" rel="noopener"><img src="{{ route('klokken.foto', $f) }}" alt="Foto" loading="lazy"></a>@endforeach</div>
                        @endif
                    </td></tr>
                @endif
                @foreach ($k->correcties as $c)
                    <tr class="correctie"><td colspan="5">Aangepast {{ $c->created_at->format('d-m H:i') }} door {{ $c->user->name }}: was {{ $c->oud_start->format('H:i') }}–{{ $c->oud_stop?->format('H:i') ?? 'loopt' }}@if ($c->reden) · {{ $c->reden }}@endif</td></tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
        <p class="zacht klein">Pauzes (10:00–10:20, 13:00–13:30) zijn eraf.</p>
    @endif
</section>
<style>
    .geklokt .kloktabel { font-size: 13px; margin-top: 6px; }
    .geklokt .kloktabel th, .geklokt .kloktabel td { padding: .4rem .5rem; }
    .geklokt .getal { text-align: right; }
    .geklokt tr.opmerking td { padding-top: 0; font-size: 13px; }
    .geklokt tr.opmerking .tekst { white-space: pre-line; background: #f6f7f9; border-radius: 8px; padding: 6px 10px; }
    .geklokt .minifotos { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .geklokt .minifotos img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; border: 1px solid var(--rand); }
    .geklokt tr.correctie td { font-size: 12px; color: #b45309; padding-top: 0; }
    .geklokt .klein { font-size: 12px; }
    .geklokt.klein-kaart { padding: 16px; border-radius: 12px; }
</style>

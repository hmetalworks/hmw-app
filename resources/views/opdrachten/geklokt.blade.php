{{-- Stap 4a: geklokte uren op de opdracht (kantoor en werkplaats; geen bedragen). --}}
@php $klokregels = $opdracht->klokregels()->with('user')->get(); @endphp
<section class="kaart klein-kaart geklokt">
    <h2>Geklokt <span class="zacht">· {{ \App\Support\Bedrag::getal($klokregels->sum(fn ($k) => $k->minuten()) / 60) }} uur</span></h2>
    @if ($klokregels->isEmpty())
        <p class="zacht klein">Nog niet geklokt. Scan de QR-code op de opdrachtbon met de telefoon om te klokken.</p>
    @else
        <table class="kloktabel">
            <thead><tr><th>Wie</th><th>Datum</th><th>Tijd</th><th class="getal">Uren</th></tr></thead>
            <tbody>
            @foreach ($klokregels as $k)
                <tr><td>{{ $k->user->name }}</td>
                    <td class="nowrap">{{ $k->start->locale('nl')->isoFormat('dd DD-MM') }}</td>
                    <td class="nowrap">{{ $k->start->format('H:i') }} – @if ($k->isLopend())<strong>loopt</strong>@else{{ $k->stop->format($k->stop->isSameDay($k->start) ? 'H:i' : 'd-m H:i') }}@endif</td>
                    <td class="getal nowrap">{{ \App\Support\Bedrag::getal($k->minuten() / 60) }}</td></tr>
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
    .geklokt .klein { font-size: 12px; }
    .geklokt.klein-kaart { padding: 16px; border-radius: 12px; }
</style>

@extends('layouts.app')
@section('titel', 'Herstelcodes')
@section('inhoud')
<div class="kaart">
    <h1>Bewaar je herstelcodes</h1>
    <p>Ben je je telefoon kwijt, dan kun je met een van deze codes inloggen. Elke code werkt één keer.</p>
    <p><strong>Je ziet ze maar één keer.</strong> Zet ze in je wachtwoordmanager of print ze en bewaar ze veilig.</p>
    <div class="codes">
        @foreach ($codes as $code)
            <span>{{ $code }}</span>
        @endforeach
    </div>
    <a class="knop" href="{{ route('start') }}">Ik heb ze bewaard, verder</a>
</div>
@endsection

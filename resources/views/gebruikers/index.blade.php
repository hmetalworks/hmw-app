@extends('layouts.app')
@section('titel', 'Gebruikers')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <div class="kop">
        <h1>Gebruikers</h1>
        <a class="knop klein" href="{{ route('gebruikers.create') }}">+ Nieuwe gebruiker</a>
    </div>
    <div class="tabel-scroll">
    <table>
        <thead>
            <tr>
                <th>Naam</th>
                <th>Inloggen met</th>
                <th>Rol</th>
                <th>Soort</th>
                <th>Notitie</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @foreach ($gebruikers as $g)
            <tr class="{{ $g->actief ? '' : 'uit' }}">
                <td>{{ $g->name }}</td>
                <td>{{ $g->inlognaam() }}</td>
                <td>{{ $g->rol->label() }}</td>
                <td>{{ $g->soort?->label() }}</td>
                <td>{{ $g->notitie }}</td>
                <td>
                    @if ($g->actief)
                        <span class="label status-akkoord">Actief</span>
                    @else
                        <span class="label uit">Uitgezet</span>
                    @endif
                </td>
                <td>
                    @if (auth()->user()->magBeheren($g))
                        <a href="{{ route('gebruikers.edit', $g) }}">Wijzigen</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection

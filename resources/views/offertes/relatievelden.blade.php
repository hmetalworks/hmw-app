{{-- Relatie + contactpersoon (offerte en opdracht). $doc = offerte/opdracht of null. --}}
        <label for="relatie">Relatie</label>
        <input type="text" id="relatie" name="relatie" list="relaties" value="{{ old('relatie', $doc ? $doc->relatie_naam.($doc->relatie?->klantnummer ? ' ('.$doc->relatie->klantnummer.')' : '') : '') }}" autocomplete="off" placeholder="Begin te typen…" required>
        <datalist id="relaties">
            @foreach (\App\Models\Relatie::where('actief', true)->orderBy('naam')->get(['id', 'naam', 'klantnummer']) as $r)
                <option value="{{ $r->naam }}{{ $r->klantnummer ? ' ('.$r->klantnummer.')' : '' }}" data-id="{{ $r->id }}"></option>
            @endforeach
        </datalist>
        @error('relatie') <p class="fout">{{ $message }}</p> @enderror

        <label for="contactpersoon_id">Contactpersoon (t.a.v.)</label>
        <select id="contactpersoon_id" name="contactpersoon_id" data-url="{{ $contactUrl ?? route('offertes.contactpersonen', '__ID__') }}" data-gekozen="{{ old('contactpersoon_id', $doc?->contactpersoon_id) }}">
            <option value="">— eerst een relatie kiezen —</option>
        </select>


@once
@push('script')
<script>
    (function () {
        var invoer = document.getElementById('relatie');
        var keuze = document.getElementById('contactpersoon_id');
        var laatste = null;
        function laad() {
            var optie = Array.prototype.find.call(document.querySelectorAll('#relaties option'), function (o) { return o.value === invoer.value; });
            var id = optie ? optie.dataset.id : null;
            if (id === laatste) return;
            laatste = id;
            keuze.innerHTML = '<option value="">' + (id ? '— geen —' : '— eerst een relatie kiezen —') + '</option>';
            if (!id) return;
            fetch(keuze.dataset.url.replace('__ID__', id), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (lijst) {
                    lijst.forEach(function (c) {
                        var o = document.createElement('option');
                        o.value = c.id; o.textContent = c.naam;
                        keuze.appendChild(o);
                    });
                    if (keuze.dataset.gekozen && lijst.some(function (c) { return String(c.id) === keuze.dataset.gekozen; })) {
                        keuze.value = keuze.dataset.gekozen;
                    } else if (lijst.length === 1) {
                        keuze.value = lijst[0].id;
                    }
                });
        }
        invoer.addEventListener('change', laad);
        invoer.addEventListener('input', laad);
        laad();
    })();
</script>
@endpush
@endonce

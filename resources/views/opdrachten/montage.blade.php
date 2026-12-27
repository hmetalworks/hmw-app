{{-- Montage op een vaste dag: direct opslaan (Kantoor en Werkplaats, ook bij opdrachten uit Gripp). --}}
<div class="montagevak" data-montage-url="{{ route('opdrachten.montage', $opdracht->nummer) }}">
    <span class="zacht klein">Montage op</span>
    <div class="montagevelden">
        <input type="date" name="montage_datum" value="{{ $opdracht->montage_datum?->toDateString() }}" aria-label="Montagedatum">
        <input type="time" name="montage_tijd" value="{{ $opdracht->montage_tijd }}" aria-label="Tijd" @unless ($opdracht->montage_datum) disabled @endunless>
        <span class="montagestatus zacht klein" aria-live="polite"></span>
    </div>
</div>
@pushOnce('stijl')
<style>
    .montagevelden { display: flex; gap: 6px; align-items: center; }
    .montagevelden input { font: inherit; font-size: 14px; padding: 2px 6px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; }
    .montagevelden input[type=time] { width: 6.5em; }
</style>
@endPushOnce
@pushOnce('script')
<script>
document.querySelectorAll('[data-montage-url]').forEach(function (vak) {
    const datum = vak.querySelector('[name=montage_datum]'), tijd = vak.querySelector('[name=montage_tijd]'), status = vak.querySelector('.montagestatus');
    async function bewaar() {
        tijd.disabled = !datum.value;
        if (!datum.value) { tijd.value = ''; }
        status.textContent = 'opslaan…';
        try {
            const antw = await fetch(vak.dataset.montageUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: JSON.stringify({ montage_datum: datum.value || null, montage_tijd: tijd.value || null }) });
            const d = await antw.json();
            status.textContent = antw.ok ? 'opgeslagen' : (d.message || 'Opslaan mislukt.');
        } catch (e) { status.textContent = 'Opslaan mislukt.'; }
    }
    datum.addEventListener('change', bewaar);
    tijd.addEventListener('change', bewaar);
});
</script>
@endPushOnce

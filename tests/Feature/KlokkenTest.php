<?php

namespace Tests\Feature;

use App\Klokken\Pauzes;
use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 4a: klokken met de telefoon (QR → start → stop), pauzes eraf, uren op de opdracht. */
class KlokkenTest extends TestCase
{
    use RefreshDatabase;

    private User $piet;

    private Opdracht $walsen;

    private Opdracht $trolley;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 08:57');
        $this->piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $this->walsen = Opdracht::create(['nummer' => 20000, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
        $this->trolley = Opdracht::create(['nummer' => 20001, 'relatie_naam' => 'Voorbeeld Staal B.V.', 'onderwerp' => 'Trolley', 'datum' => '2027-01-06']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_pauzes_gaan_eraf(): void
    {
        $t = fn ($s) => Carbon::parse($s);
        $this->assertSame(20, Pauzes::minuten($t('2027-01-12 08:57'), $t('2027-01-12 12:12')));
        $this->assertSame(175, Pauzes::gewerkt($t('2027-01-12 08:57'), $t('2027-01-12 12:12')));
        $this->assertSame(10, Pauzes::minuten($t('2027-01-12 10:10'), $t('2027-01-12 11:00')), 'halve pauze');
        $this->assertSame(0, Pauzes::minuten($t('2027-01-12 14:00'), $t('2027-01-12 16:00')));
        $this->assertSame(50, Pauzes::minuten($t('2027-01-12 07:30'), $t('2027-01-12 16:00')), 'hele dag: 20 + 30');
        $this->assertSame(100, Pauzes::minuten($t('2027-01-12 07:30'), $t('2027-01-13 16:00')), 'vergeten te stoppen: twee dagen');
        $this->assertSame(20, Pauzes::minuten($t('2027-01-15 07:30'), $t('2027-01-15 13:30')), 'vrijdag alleen koffie');
    }

    /** Specificatie 03, test 5: QR scannen → starten → stoppen → uren staan op de juiste opdracht. */
    public function test_qr_start_stop_uren_op_juiste_opdracht(): void
    {
        $this->als($this->piet)->get('/k/20000')->assertOk()->assertSee('Walsen koker')->assertSee('START')->assertDontSee('STOP');
        $this->als($this->piet)->post(route('klokken.start', 20000))->assertRedirect(route('klokken.opdracht', 20000));
        $this->assertSame(1, Klokregel::lopend()->where('opdracht_id', $this->walsen->id)->where('user_id', $this->piet->id)->count());

        $this->als($this->piet)->get('/k/20000')->assertOk()->assertSee('STOP')->assertSee('bezig sinds 08:57')->assertDontSee('START');
        $this->als($this->piet)->get(route('medewerker.start'))->assertSee('Bezig sinds 08:57')->assertSee('20000 · Walsen koker');

        $this->travelTo('2027-01-12 12:12');
        $klok = Klokregel::first();
        $this->als($this->piet)->post(route('klokken.stop'))->assertRedirect(route('klokken.gestopt', $klok));
        $this->als($this->piet)->get(route('klokken.gestopt', $klok))->assertOk()
            ->assertSee('08:57 – 12:12 · 2,92 u')->assertSee('20 min');

        $this->assertSame(175, $this->walsen->fresh()->geklokteMinuten());
        $this->assertSame(0, $this->trolley->fresh()->geklokteMinuten());
        $this->assertNull($this->piet->lopendeKlok());
    }

    public function test_start_op_andere_opdracht_stopt_de_vorige(): void
    {
        $this->als($this->piet)->post(route('klokken.start', 20000));
        $this->travelTo('2027-01-12 09:30');
        $this->als($this->piet)->get('/k/20001')->assertSee('Je klok loopt nog op')->assertSee('START');
        $this->als($this->piet)->post(route('klokken.start', 20001));
        $this->als($this->piet)->post(route('klokken.start', 20001)); // dubbel getikt

        $this->assertSame(2, Klokregel::count());
        $this->assertSame(33, $this->walsen->fresh()->geklokteMinuten());
        $this->assertSame($this->trolley->id, $this->piet->lopendeKlok()->opdracht_id);
    }

    public function test_pauze_en_verder(): void
    {
        $this->als($this->piet)->post(route('klokken.start', 20000));
        $this->als($this->piet)->get('/k/20000')->assertSee('PAUZE');
        $this->travelTo('2027-01-12 09:57');
        $this->als($this->piet)->post(route('klokken.pauze'))->assertRedirect(route('klokken.opdracht', 20000));
        $this->assertNull($this->piet->lopendeKlok());
        $this->als($this->piet)->get('/k/20000')->assertSee('pauze sinds 09:57')->assertSee('VERDER')->assertSee('1 u');
        $this->als($this->piet)->get(route('medewerker.start'))->assertSee('Pauze sinds 09:57');

        $this->travelTo('2027-01-12 10:30');
        $this->als($this->piet)->post(route('klokken.start', 20000));
        // Teller telt door vanaf wat er vandaag al op deze opdracht staat (1 uur), niet vanaf 0.
        $this->als($this->piet)->get('/k/20000')->assertSee('Vandaag op deze opdracht')->assertSee('"basis":3600', false)->assertSee('>1:00:00<', false);
        $this->assertSame($this->walsen->id, $this->piet->lopendeKlok()->opdracht_id);
        $this->assertNull($this->piet->gepauzeerdeKlok());

        $this->travelTo('2027-01-12 11:00');
        $this->als($this->piet)->post(route('klokken.pauze'));
        $this->als($this->piet)->post(route('klokken.klaar'))->assertRedirect();
        $this->assertNull($this->piet->gepauzeerdeKlok());
        $this->als($this->piet)->get('/k/20000')->assertSee('START');
        // 08:57–09:57 (60) + 10:30–11:00 (30); vaste koffiepauze viel in de eigen pauze, dus niet dubbel eraf.
        $this->assertSame(90, $this->walsen->fresh()->geklokteMinuten());
        $this->als($this->piet)->get(route('klokken.gestopt', Klokregel::latest('id')->first()))->assertSee('Vandaag op deze opdracht')->assertSee('1,5 u');
    }

    /** Stap 4b: waterjet-tijd tussendoor, meerdere keren; zichtbaar na stop en bij de opdracht. */
    public function test_waterjet_tijd(): void
    {
        $this->als($this->piet)->get(route('klokken.waterjet'))->assertRedirect(route('start')); // klok loopt niet
        $this->als($this->piet)->post(route('klokken.start', 20000));
        $this->als($this->piet)->get('/k/20000')->assertSee('WATERJET-TIJD')->assertDontSee('Waterjet vandaag');
        $this->als($this->piet)->get(route('klokken.waterjet'))->assertOk()->assertSee('Waterjet-tijd')->assertSee('+15');

        $opslaan = fn (array $g) => $this->als($this->piet)->post(route('klokken.waterjet.opslaan'), $g);
        $opslaan(['minuten' => 0, 'materiaal' => 'RVS', 'dikte' => '3'])->assertSessionHasErrors('minuten');
        $opslaan(['minuten' => 12])->assertSessionHasErrors(['materiaal', 'dikte']);
        $opslaan(['minuten' => 12, 'materiaal' => 'Koper', 'dikte' => '3'])->assertSessionHasErrors('materiaal');
        $opslaan(['minuten' => 12, 'materiaal' => 'RVS', 'dikte' => 'anders', 'dikte_anders' => ''])->assertSessionHasErrors('dikte');
        $opslaan(['minuten' => 12, 'materiaal' => 'RVS', 'dikte' => '3'])->assertRedirect(route('klokken.opdracht', 20000))
            ->assertSessionHas('melding', '12 min · RVS 3 mm waterjet toegevoegd.');
        // Tweede keer: materiaal en dikte van de vorige keer staan klaar.
        $this->als($this->piet)->get(route('klokken.waterjet'))->assertSee('value="RVS" checked', false)->assertSee('value="3" checked', false);
        $opslaan(['minuten' => 25, 'materiaal' => 'Staal', 'dikte' => 'anders', 'dikte_anders' => '25,5']);
        $this->assertSame('25.5', \App\Models\Waterjettijd::latest('id')->first()->dikte_mm);
        $this->als($this->piet)->get(route('klokken.waterjet'))->assertSee('value="anders" checked', false)->assertSee('value="25,5"', false);
        $this->als($this->piet)->get('/k/20000')->assertSee('Waterjet vandaag')->assertSee('37 min')->assertSee('12 min · RVS 3 mm')
            ->assertSee('25 min · Staal 25,5 mm')->assertSee('STOP');
        $this->assertNotNull($this->piet->lopendeKlok(), 'klok loopt door');

        $this->travelTo('2027-01-12 09:30');
        $this->als($this->piet)->post(route('klokken.stop'));
        $this->als($this->piet)->get(route('klokken.gestopt', Klokregel::first()))->assertSee('Waterjet vandaag')->assertSee('12 min · RVS 3 mm');
        $this->assertSame(37, $this->walsen->fresh()->waterjetMinuten());
        $this->assertSame(0, $this->trolley->fresh()->waterjetMinuten());

        $iwan = User::factory()->werkplaats()->create();
        $this->als($iwan)->get(route('opdrachten.show', 20000))->assertSee('waterjet 37 min')->assertSee('12 min · RVS 3 mm')->assertDontSee('€');
        $this->als($this->piet)->get(route('klokken.mijn'))->assertSee('waterjet 25 min · Staal 25,5 mm');
        $opslaan(['minuten' => 5, 'materiaal' => 'RVS', 'dikte' => '3'])->assertRedirect(route('medewerker.start'));
        $this->assertSame(37, $this->walsen->fresh()->waterjetMinuten());
    }

    /** Blok Geklokt: geklokt tegenover gecalculeerd, per persoon, opmerkingen apart. */
    public function test_blok_geklokt_tegenover_gecalculeerd(): void
    {
        $this->walsen->groepen()->create(['naam' => 'Walsen', 'volgorde' => 1, 'aantal' => 1])->regels()->create(['product_naam' => 'Arbeid', 'omschrijving' => 'Arbeid', 'aantal' => '10', 'eenheid' => 'uur', 'verkoopprijs_cent' => 6500, 'inkoopprijs_cent' => 0, 'korting_procent' => 0, 'btw_procent' => 21, 'volgorde' => 1]);
        Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30', 'stop' => '2027-01-11 10:00', 'opmerking' => 'Kokers zijn op.']);
        $iwan = User::factory()->werkplaats()->create();
        $this->als($iwan)->get(route('opdrachten.show', 20000))->assertSee('/ 10</span> u', false)->assertSee('van gecalculeerd')
            ->assertSee('Opmerkingen')->assertSee('Kokers zijn op.')->assertSee('Alle regels tonen (1)')->assertDontSee('€');
    }

    /** Stap 4d: Mijn dag toont de opdrachten waaraan de medewerker gekoppeld is, met Start. */
    public function test_mijn_dag_met_eigen_opdrachten(): void
    {
        $this->als($this->piet)->get(route('medewerker.start'))->assertOk()->assertDontSee('Jouw opdrachten')->assertSee('QR-code');

        $this->walsen->update(['leverdatum' => '2027-01-20']);
        $this->trolley->update(['leverdatum' => '2027-01-14']);
        $this->walsen->medewerkers()->attach($this->piet->id);
        $this->trolley->medewerkers()->attach($this->piet->id);
        $afgerond = Opdracht::create(['nummer' => 20002, 'onderwerp' => 'Oude klus', 'datum' => '2027-01-01', 'gearchiveerd_op' => now()]);
        $afgerond->medewerkers()->attach($this->piet->id);
        Opdracht::create(['nummer' => 20003, 'onderwerp' => 'Klus van een ander', 'datum' => '2027-01-01']);

        $this->als($this->piet)->get(route('medewerker.start'))->assertSee('Jouw opdrachten')
            ->assertSeeInOrder(['Trolley', 'Walsen koker'])->assertDontSee('Oude klus')->assertDontSee('Klus van een ander')
            ->assertSee(route('klokken.start', 20001));

        // Start vanaf Mijn dag; de lopende opdracht staat bovenaan, niet nog eens in de lijst.
        $this->als($this->piet)->post(route('klokken.start', 20001))->assertRedirect(route('klokken.opdracht', 20001));
        $pagina = $this->als($this->piet)->get(route('medewerker.start'))->assertSee('Bezig sinds')->assertSee('Die stoppen en hier beginnen?');
        $this->assertSame(1, substr_count($pagina->getContent(), 'Trolley'));
    }

    public function test_geklokte_uren_bij_de_opdracht_zonder_bedragen_voor_werkplaats(): void
    {
        Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30', 'stop' => '2027-01-11 16:00']);
        Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-12 07:30']);

        $iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $this->als($iwan)->get(route('opdrachten.show', 20000))->assertOk()
            ->assertSee('Geklokt')->assertSee('Piet Test')->assertSee('loopt')->assertSee('9,12 u')->assertDontSee('€');
        $this->als(User::factory()->kantoor()->create())->get(route('opdrachten.show', 20000))->assertOk()
            ->assertSee('Geklokt')->assertSee('7:30 – 16:00', false);
    }

    public function test_alleen_eigen_gestopt_en_niet_op_afgeronde_opdracht(): void
    {
        $ander = User::factory()->medewerker()->create();
        $klok = Klokregel::create(['user_id' => $ander->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-12 07:30', 'stop' => '2027-01-12 08:00']);
        $this->als($this->piet)->get(route('klokken.gestopt', $klok))->assertNotFound();

        $this->walsen->update(['gearchiveerd_op' => now()]);
        $this->als($this->piet)->get('/k/20000')->assertSee('afgerond')->assertDontSee('START');
        $this->als($this->piet)->post(route('klokken.start', 20000))->assertRedirect(route('klokken.opdracht', 20000));
        $this->als($this->piet)->post(route('klokken.stop'))->assertRedirect(route('start'));
    }
}

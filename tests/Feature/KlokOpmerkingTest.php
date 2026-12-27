<?php

namespace Tests\Feature;

use App\Models\Klokfoto;
use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Stap 4c: opmerking en foto's na stop; Stefan en Iwan zien ze bij de opdracht. */
class KlokOpmerkingTest extends TestCase
{
    use RefreshDatabase;

    private User $piet;

    private Klokregel $klok;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-12 12:15');
        $this->piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $opdracht = Opdracht::create(['nummer' => 20000, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
        $this->klok = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $opdracht->id, 'start' => '2027-01-12 08:57', 'stop' => '2027-01-12 12:12']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_opmerking_en_foto_na_stop_zichtbaar_bij_de_opdracht(): void
    {
        $this->als($this->piet)->get(route('klokken.gestopt', $this->klok))->assertOk()->assertSee('Opmerking')->assertSee('Foto toevoegen');

        $this->als($this->piet)->post(route('klokken.opmerking', $this->klok), [
            'opmerking' => 'Ringen 200 cm iets ovaal, nog 1× nawalsen.',
            'fotos' => [UploadedFile::fake()->image('ring.jpg', 1600, 1200)],
        ])->assertRedirect(route('medewerker.start'))->assertSessionHas('melding');

        $foto = Klokfoto::sole();
        Storage::disk('local')->assertExists($foto->pad);
        $this->assertStringStartsWith('klokfotos/20000/', $foto->pad);
        $this->assertSame('Ringen 200 cm iets ovaal, nog 1× nawalsen.', $this->klok->fresh()->opmerking);

        $iwan = User::factory()->werkplaats()->create();
        $this->als($iwan)->get(route('opdrachten.show', 20000))->assertSee('Ringen 200 cm iets ovaal')->assertSee(route('klokken.foto', $foto));
        $this->als(User::factory()->kantoor()->create())->get(route('opdrachten.show', 20000))->assertSee('Ringen 200 cm iets ovaal');
        $this->als($iwan)->get(route('klokken.foto', $foto))->assertOk();
        $this->als($this->piet)->get(route('klokken.foto', $foto))->assertOk();
        $this->als(User::factory()->medewerker()->create())->get(route('klokken.foto', $foto))->assertForbidden();
        $this->als($this->piet)->get(route('klokken.mijn'))->assertSee('opmerking');

        // Weghalen kan door de medewerker zelf.
        $this->als($this->piet)->delete(route('klokken.foto.weg', $foto))->assertRedirect(route('klokken.gestopt', $this->klok));
        Storage::disk('local')->assertMissing($foto->pad);
        $this->assertSame(0, Klokfoto::count());
    }

    public function test_leeg_mag_en_controles(): void
    {
        $this->als($this->piet)->post(route('klokken.opmerking', $this->klok), ['opmerking' => ''])->assertRedirect(route('medewerker.start'));
        $this->assertNull($this->klok->fresh()->opmerking);

        $this->als($this->piet)->from(route('klokken.gestopt', $this->klok))->post(route('klokken.opmerking', $this->klok), [
            'fotos' => [UploadedFile::fake()->create('lijst.pdf', 100, 'application/pdf')],
        ])->assertSessionHasErrors('fotos.0');
        $this->als($this->piet)->from(route('klokken.gestopt', $this->klok))->post(route('klokken.opmerking', $this->klok), [
            'fotos' => array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 6)),
        ])->assertSessionHasErrors('fotos');

        $ander = User::factory()->medewerker()->create();
        $this->als($ander)->post(route('klokken.opmerking', $this->klok), ['opmerking' => 'niet van mij'])->assertForbidden();
        $this->travelTo('2027-01-20 08:00');
        $this->als($this->piet)->post(route('klokken.opmerking', $this->klok), ['opmerking' => 'te laat'])->assertForbidden();
    }
}

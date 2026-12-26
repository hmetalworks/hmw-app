<?php

namespace Tests\Feature;

use App\Materiaal\Prijsoverzicht;
use App\Models\Logregel;
use App\Models\Materiaalprijs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class MateriaalprijzenTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kantoor = User::factory()->kantoor()->create();
        $this->travelTo(now()->setDate(2026, 12, 26));
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Excel zoals het script hem maakt (verzonnen rijen). $gedeeld: teksten via sharedStrings, zoals na opslaan in Excel. */
    private function excel(bool $gedeeld = false, array $tabbladen = ['Platen', 'Profielen']): string
    {
        $inhoud = [
            'Platen' => [
                ['PLATEN  -  Prijs per kg (excl. BTW)'],
                ['Bijgewerkt op  26-12-2026  08:06  |  Bron: orderbevestigingen Fisher Edelstaal & MCB'],
                ['Materiaal', 'Omschrijving', 'Dimensies', 'Dikte (mm)', 'e / kg', 'Datum', 'Leverancier', 'Ordernr'],
                ['  RVS 304'],
                ['RVS 304', 'Plaat 3000x1500x3 2b folie', '3000x1500x3,', 3, 3.23, 46345, 'Fisher Edelstaal', 'VK-2618113'],
                ['RVS 304', 'Rvs pl 304 kgw 2B', '3000x1500x3', 3, 3.2512, null, 'MCB', '0003816711'],
                ['RVS 304', 'Plaat 2000x1000x1 2b', '2000x1000x1', 1, 3.22, 45803, 'Fisher Edelstaal', 'VK-2509147'],
                ['  RVS 316L'],
                ['RVS 316L', 'Plaat 316L 3000x1500x1,5', '3000x1500x1,5', 1.5, 5.4, 46300, 'Fisher Edelstaal', 'VK-2645018'],
            ],
            'Profielen' => [
                ['PROFIELEN  -  Prijs per meter (excl. BTW)'],
                ['Bijgewerkt op  26-12-2026  08:06'],
                ['Materiaal', 'Omschrijving', 'Dimensies', 'Dikte (mm)', 'e / m', 'Datum', 'Leverancier', 'Ordernr'],
                ['  Staal'],
                ['    Kokers'],
                ['Staal', 'Koker 40x40x3 S235', '40x40x3', 3, 4.1, 46200, 'MCB', '0003700001'],
                ['    Hoekprofielen'],
                ['Staal', 'Hoekstaal 30x30x3', '30x30x3', null, 2.4798, 46200, 'MCB', '0003700002'],
            ],
        ];
        $teksten = [];
        $cel = function ($w, string $ref) use ($gedeeld, &$teksten) {
            if ($w === null) {
                return '';
            }
            if (is_int($w) || is_float($w)) {
                return "<c r=\"{$ref}\" t=\"n\"><v>{$w}</v></c>";
            }
            $w = htmlspecialchars($w, ENT_XML1);
            if ($gedeeld) {
                $teksten[] = $w;

                return "<c r=\"{$ref}\" t=\"s\"><v>".(count($teksten) - 1).'</v></c>';
            }

            return "<c r=\"{$ref}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$w}</t></is></c>";
        };
        $pad = tempnam(sys_get_temp_dir(), 'prijs').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($pad, ZipArchive::CREATE);
        $bladen = $rels = '';
        foreach ($tabbladen as $i => $naam) {
            $n = $i + 1;
            $rijen = '';
            foreach ($inhoud[$naam] ?? $inhoud['Platen'] as $r => $rij) {
                $rijen .= '<row r="'.($r + 1).'">'.implode('', array_map(fn ($w, $k) => $cel($w, chr(65 + $k).($r + 1)), $rij, array_keys($rij))).'</row>';
            }
            $zip->addFromString("xl/worksheets/sheet{$n}.xml", '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rijen.'</sheetData></worksheet>');
            $bladen .= "<sheet xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\" name=\"{$naam}\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $rels .= "<Relationship Id=\"rId{$n}\" Type=\"worksheet\" Target=\"".($i === 0 ? '/xl/' : '')."worksheets/sheet{$n}.xml\"/>";
        }
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets>'.$bladen.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>');
        if ($gedeeld) {
            $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .implode('', array_map(fn ($t) => "<si><t xml:space=\"preserve\">{$t}</t></si>", $teksten)).'</sst>');
        }
        $zip->close();

        return $pad;
    }

    private function upload(string $pad, string $naam = 'Prijsoverzicht.xlsx'): UploadedFile
    {
        return new UploadedFile($pad, $naam, null, null, true);
    }

    public function test_excel_lezen_zoals_het_script_hem_maakt(): void
    {
        foreach ([false, true] as $gedeeld) {
            $gelezen = Prijsoverzicht::lees($this->excel($gedeeld));
            $this->assertSame('Bijgewerkt op 26-12-2026 08:06', $gelezen['bijgewerkt']);
            $this->assertCount(6, $gelezen['rijen']);
            $this->assertSame(['soort' => 'plaat', 'materiaal' => 'RVS 304', 'groep' => null, 'omschrijving' => 'Plaat 3000x1500x3 2b folie',
                'dimensies' => '3000x1500x3', 'dikte_mm' => 3.0, 'prijs' => 3.23, 'datum' => '2026-11-19', 'leverancier' => 'Fisher Edelstaal',
                'ordernummer' => 'VK-2618113'], $gelezen['rijen'][0]);
            $this->assertNull($gelezen['rijen'][1]['datum']);
            $this->assertSame(3.2512, $gelezen['rijen'][1]['prijs']);
            $this->assertSame(['Kokers', 'Hoekprofielen'], [$gelezen['rijen'][4]['groep'], $gelezen['rijen'][5]['groep']]);
            $this->assertSame(['profiel', null], [$gelezen['rijen'][5]['soort'], $gelezen['rijen'][5]['dikte_mm']]);
        }
    }

    public function test_inlezen_vervangt_alles_en_scherm_toont_de_prijzen(): void
    {
        Materiaalprijs::create(['soort' => 'plaat', 'materiaal' => 'Oud', 'omschrijving' => 'Verdwijnt', 'prijs' => 1]);
        $this->als($this->kantoor)->get(route('materiaalprijzen.index'))->assertOk()->assertSee('Verdwijnt');

        $this->als($this->kantoor)->post(route('materiaalprijzen.inlezen'), ['bestand' => $this->upload($this->excel())])
            ->assertRedirect(route('materiaalprijzen.index'))->assertSessionHas('melding', '6 materiaalprijzen ingelezen.');
        $this->assertSame(6, Materiaalprijs::count());
        $this->assertSame('materiaalprijzen ingelezen', Logregel::sole()->actie);

        $this->als($this->kantoor)->get(route('materiaalprijzen.index'))->assertOk()
            ->assertDontSee('Verdwijnt')
            ->assertSee('Bijgewerkt op 26-12-2026 08:06')
            ->assertSeeInOrder(['Platen (€ / kg)', 'Profielen (€ / m)'])
            ->assertSeeInOrder(['1 mm', 'Plaat 2000x1000x1 2b', '1,5 mm', '3 mm', 'Plaat 3000x1500x3 2b folie', 'Rvs pl 304 kgw 2B']) // per dikte, goedkoopste eerst
            ->assertSeeInOrder(['Kokers', 'Koker 40x40x3 S235', 'Hoekprofielen', 'Hoekstaal 30x30x3'])
            ->assertSee('€ 3,23')->assertSee('€ 3,2512')->assertSee('€ 5,40')->assertSee('€ 2,4798')
            ->assertSee('3000x1500x3</td>', false) // komma aan het eind weg
            ->assertSee('data-zoek="rvs 316l  plaat 316l 3000x1500x1,5 3000x1500x1,5 fisher edelstaal vk-2645018"', false)
            ->assertSee('data-dikte="1.5"', false)
            ->assertSeeInOrder(['26-05-2025', '&gt; 1 jaar'], false) // ouder dan een jaar
            ->assertSeeInOrder(['19-11-2026', 'nieuw'])
            ->assertSee('onbekend')
            ->assertSee('href="https://haanmetal.sharepoint.com/sites/algemeen/_layouts/15/search.aspx/siteall?q=%22VK-2618113%22"', false);
    }

    public function test_foute_bestanden_veranderen_niets(): void
    {
        Materiaalprijs::create(['soort' => 'plaat', 'materiaal' => 'RVS 304', 'omschrijving' => 'Blijft', 'prijs' => 1]);
        $geenExcel = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($geenExcel, 'geen excel');

        $this->als($this->kantoor)->post(route('materiaalprijzen.inlezen'), ['bestand' => $this->upload($geenExcel)])
            ->assertSessionHasErrors(['bestand' => 'Niet ingelezen: Dit is geen Excel-bestand (.xlsx).']);
        $this->als($this->kantoor)->post(route('materiaalprijzen.inlezen'), ['bestand' => $this->upload($this->excel(tabbladen: ['Platen']))])
            ->assertSessionHasErrors(['bestand' => 'Niet ingelezen: Tabblad "Profielen" niet gevonden in de Excel.']);
        $this->als($this->kantoor)->post(route('materiaalprijzen.inlezen'), ['bestand' => $this->upload($this->excel(), 'prijzen.pdf')])
            ->assertSessionHasErrors(['bestand' => 'Kies een Excel-bestand (.xlsx).']);
        $this->als($this->kantoor)->post(route('materiaalprijzen.inlezen'), [])->assertSessionHasErrors('bestand');

        $this->assertSame(['Blijft'], Materiaalprijs::pluck('omschrijving')->all());
    }

    public function test_leeg_scherm_en_alleen_kantoor(): void
    {
        $this->als($this->kantoor)->get(route('materiaalprijzen.index'))->assertSee('Nog geen materiaalprijzen');
        $this->als($this->kantoor)->get(route('offertes.index'))->assertSee(route('materiaalprijzen.index'));
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('materiaalprijzen.index'))->assertForbidden();
            $this->als($gebruiker)->post(route('materiaalprijzen.inlezen'), ['bestand' => $this->upload($this->excel())])->assertForbidden();
        }
        $this->assertSame(0, Materiaalprijs::count());
    }
}

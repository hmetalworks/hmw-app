# 02 Offertes – specificatie versie 1

HMW app · versie 1 · 18-12-2026
Ontwerp: HMW app – concept, schermen "Offerte 18454 – groepen (pakket 19)" en "Materiaalprijzen".

## Doel
Offertes maken zoals nu in Gripp, maar overzichtelijker, en met per groep zichtbaar wat een klus oplevert. Versie 1 doet bewust niet meer dan nodig is. Elk onderdeel wordt getest met echte Gripp-offertes, en de bedragen moeten exact gelijk zijn aan Gripp.

## Versie 1 – wat het moet kunnen

### Offerte (kop)
- Relatie, contactpersoon, klantreferentie, onderwerp, datum, geldigheid.
- Status: concept, verzonden, akkoord, afgewezen.
- Offertenummer: de app heeft een eigen reeks vanaf **20000** (besloten 22-12-2026), gedeeld met opdrachten. Offerte → opdracht en opdracht → offerte houden hetzelfde nummer. Zo botsen nummers nooit met Gripp (nu rond 18480), ook niet als Gripp er een tijd naast draait. Oude Gripp-offertes houden hun eigen nummer.
- **Dupliceren:** elke offerte (ook een oude uit Gripp) kopiëren naar een nieuwe offerte of opdracht met nieuw nummer, datum vandaag, status concept, alle groepen/regels/opties mee; relatie en contactpersoon direct te wijzigen. Prijzen blijven zoals in de oude offerte. De oude offerte verandert niet.

### Groepen
- Een nieuwe groep start altijd met pakket 19 "A-Opdracht / offerte calculeren": Arbeid, Inkoop calculatie, Materiaal calculatie, Waterjet snijden, Waterjet starttarief, Beitswater, Correctie definitieve prijs.
- Een groep kan ook starten met een ander pakket.
- Per groep: naam, beknopte omschrijving voor de klant, en het aantal.
- Groepen kun je in- en uitklappen. Er zijn ook knoppen "Alles inklappen" en "Alles uitklappen".
- Een ingeklapte groep toont prijs, wat er overblijft, het bedrag per werkuur en een kleurbolletje.
- Een groep kun je kopiëren, bijvoorbeeld met een ander aantal.
- Vinkje **Optie**: een optiegroep telt niet mee in het totaal. Op de PDF staat zo'n groep apart, met "optioneel" erbij. Bij akkoord kun je het vinkje omzetten.

### Regels
- Regels toevoegen (vrije regel of product), aanpassen en verwijderen.
- Per regel: product, omschrijving, aantal, eenheid, inkoopprijs, verkoopprijs, korting %, totaal.
- In de omschrijving van de arbeidsregel staat de urenopbouw.
- Regels met aantal 0 zijn ingeklapt ("x lege regels verborgen · tonen").
- Een pakket wordt als kopie in de offerte gezet. Pas je later een pakket aan, dan veranderen bestaande offertes niet.

### Wat levert het op?
- Per groep en voor de hele offerte (zonder opties):
  - offerteprijs
  - min de kosten voor materiaal, inkoop en machine (inkoopprijzen van de regels; waterjet tegen € 1,00/min)
  - = wat er overblijft voor loon en winst
  - gedeeld door de arbeidsuren = **bedrag per werkuur**
- Daarna: min loonkosten (arbeidsuren × kostprijs per werkuur, Instellingen, start € 53) = **winst**.
- **Graadmeter** voor de hele offerte (zonder opties), € 0 – € 200 per werkuur:
  - score = (prijs − inkoop materiaal − uitbesteed werk − waterjet) ÷ arbeidsuren; arbeidsuren = de Arbeid-regels (ook zzp);
  - rood onder € 80, oranje € 80–120, groen € 120–150, donkergroen boven € 150;
  - boven € 200 blijft de meter vol, met het echte getal erbij;
  - erbij: hoeveel euro de klus boven of onder € 120 per uur zit;
  - minder dan 2 arbeidsuren: geen meter, alleen het bedrag dat overblijft;
  - alle grenzen aan te passen bij Instellingen.
- Per groep een bolletje in dezelfde kleuren.

### Prijs
- Rekenregel (zoals Gripp): per regel aantal × prijs afronden op centen, daarna de korting apart afronden en aftrekken; de afgeronde regels optellen. Btw per regel afronden.
- Totaal excl. btw, btw 21%, totaal incl. btw.
- De regel "Correctie definitieve prijs" blijft voorlopig, zoals in Gripp. Prijs typen in plaats van een correctieregel komt in versie 2.

### PDF en versturen
- PDF in de huisstijl, gelijk aan het Gripp-sjabloon. Op de achterkant de Metaalunievoorwaarden.
- Versturen per mail vanuit de app, met de vaste handtekening.
- Verzonden PDF's worden bewaard bij de offerte.

### Akkoord → opdracht
- Bij akkoord wordt de offerte één op één een opdracht: dezelfde groepen en regels, zonder de opties die niet gekozen zijn.
- Het aantal arbeidsuren gaat mee naar de planning.

### Materiaalprijzen (opzoeken)
- Bevat dezelfde gegevens als Prijsoverzicht.xlsx: tabblad Platen (€/kg) en Profielen (€/m), met materiaal, omschrijving, afmeting, dikte, prijs, datum, leverancier en ordernummer.
- Eén zoekbalk over alles, bijvoorbeeld "316 3mm" of "VK-2645018".
- Filterknoppen per materiaal. Rijen gegroepeerd per dikte.
- Prijzen ouder dan 1 jaar krijgen een label, nieuwe prijzen ook.
- Vinkje **Vast**: deze prijs wordt niet overschreven door een nieuwe orderbevestiging.
- Wordt gevuld zoals nu met prijsoverzicht_generator.py: uit orderbevestigingen van Fisher, MCB en Douma.
- Export naar Excel blijft mogelijk.
- In versie 1 alleen opzoeken. Gekoppeld aan offerteregels wordt het in versie 2.

## Versie 2 (later, niet nu bouwen)
- Materiaalregel rekent uit een maat (bijv. 1,25 m, of plaat L × B × dikte) het gewicht en de prijs uit, met de prijs uit Materiaalprijzen.
- Prijs typen in plaats van een correctieregel, met de afwijking zichtbaar.
- Pakketten in pakketten, bijvoorbeeld "Aanrijbeveiliging 3 m".
- Bij een herhaalorder: "Prijzen bijwerken naar actueel".
- Vergelijken met nacalculaties (werkelijk per werkuur).
- Waarschuwing bij een vaste prijs als de marge door een hogere inkoop te klein wordt.

## Testen (moet kloppen voor oplevering)
0. Alle offertes uit Gripp (alle jaren) narekenen: totaal excl. en incl. btw tot op de cent gelijk aan Gripp (Controle › offertes).
1. Offerte 18454 nabouwen: groep A € 1.798,96 (over € 1.405,36, € 117 per werkuur) en groep B € 16.010,38 (aantal 17). Gripp toont bij de groepen € 1.798,95 en € 16.010,39, maar rekent het offertetotaal met afgeronde regels; de app doet dat overal, zodat de groepen optellen tot het totaal. Hele offerte € 35.365,46 excl. en € 42.792,26 incl. btw. Met B als optie telt B niet mee.
2. Nog 5 recente offertes nabouwen, met korting, nul-regels en meerdere groepen. De totalen zijn gelijk aan Gripp, tot op de cent.
3. Een offerte omzetten naar een opdracht: alle regels gaan mee en de uren komen in de planning.
4. Zoeken in Materiaalprijzen geeft dezelfde rijen als de Excel.

## Afspraken
- Kleine stappen: 2a oude offertes inzien (met het rekenwerk en "Wat levert het op?"), 2b offertes maken en wijzigen, 2c PDF, 2d mail, 2e materiaalprijzen; akkoord → opdracht in stap 3.
- Stefan stapt helemaal over van Gripp. Tot dan haalt de app elke nacht de offertes uit Gripp (alleen lezen). Alle oude offertes, van alle jaren, blijven in de app in te zien.

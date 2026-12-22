# 03 Opdrachten – specificatie versie 1

HMW app · versie 1 · 18-12-2026
Ontwerp: HMW app – concept, schermen "Opdracht 18472 – nacalculatie" en "Opdrachtbon (A4, print)".

## Doel
Een opdracht is het hart van de app: calculeren, plannen, klokken, nacalculeren en factureren. Er zijn geen statussen. Een opdracht is open, of gefactureerd en gearchiveerd.

## Aanmaken
- Vanuit een offerte bij akkoord: groepen en regels gaan één op één mee, behalve opties die niet gekozen zijn.
- Direct, zonder offerte. Dat kunnen Stefan en Iwan (op de werkplaats-pc).
- Nummers: offertes en opdrachten delen één reeks, in de app vanaf **20000** (zoals in Gripp één reeks). Oude Gripp-opdrachten houden hun nummer (HMW18xxx).
- Een opdracht uit een offerte houdt **hetzelfde nummer** als de offerte.
- Andersom kan ook: van een opdracht een offerte maken, met **hetzelfde nummer**.
- **Dupliceren** naar een nieuwe offerte of een nieuwe opdracht geeft een **nieuw nummer**.

## Kop
- Relatie, contactpersoon (met telefoon), klantreferentie, naam, leverdatum.
- Geplande werkweek(en) en uren, die komen uit de Planning (zie 01).
- Medewerkers (de werkplaats wordt standaard gekoppeld).
- Link naar de HMW-map met tekeningen.
- **Factureren op**: Vaste prijs / Nacalculatie / In delen.

## Calculeren in de opdracht
- Precies hetzelfde als in de offerte (zie 02): groepen op basis van pakket 19, regels toevoegen en verwijderen, in- en uitklappen, lege regels verborgen, wat het oplevert per groep.
- Het is vaak de enige calculatie, omdat Stefan veel direct in opdrachten calculeert. Het moet dus net zo snel werken als bij een offerte.
- Meer- en minderwerk voegt Stefan zelf toe als regels. Daar is geen apart systeem voor.

## Uren
- Uren worden geklokt op de **hele opdracht**, niet per groep of regel.
- Klokken gaat met de telefoon, op twee manieren:
  - **Mijn dag**: de app opent met de klussen waarop Iwan de medewerker vandaag heeft ingedeeld (zie Verdeling), elk met een grote **Start**-knop.
  - **QR-code** op de opdrachtbon scannen, voor een klus die niet op zijn planning staat.
- Daarna een grote **Stop**-knop.
- Terwijl de klok loopt kan de medewerker op elk moment **waterjet-tijd toevoegen** (minuten, grote knoppen +1/+5/+15 of typen). Dat mag meerdere keren. Het komt in de nacalculatie bij de regel Waterjet snijden.
- Na stop kan de medewerker een **opmerking** toevoegen (typen, inspreken of foto). Stefan en Iwan zien die bij de opdracht, en bij factureren.
- Pauzes (10:00–10:20, 13:00–13:30) gaan er automatisch af. Vergeten te stoppen: Iwan past het aan.
- Iwan controleert en keurt de uren elke ochtend goed (zie 05).

## Inkoop
- Inkoopfacturen worden niet aan opdrachten gekoppeld. In de nacalculatie telt het gecalculeerde materiaal en de gecalculeerde inkoop.

## Nacalculatie
- Gepland tegenover werkelijk: arbeid (uren) en waterjet (minuten). Materiaal en inkoop zoals gecalculeerd.
- Bij **Nacalculatie** maakt de app een voorstel voor de factuur: goedgekeurde uren × tarief + waterjet-minuten × tarief + materiaal en inkoop uit de calculatie. Stefan past dat aan vóór het factureren.
- Bij **Vaste prijs** laat de nacalculatie alleen zien of de klus binnen de begroting bleef (wat het werkelijk opleverde per werkuur).

### Graadmeter (zelfde meter als bij de offerte)
- Twee meters naast elkaar: score met de **gecalculeerde uren** en score met de **geklokte uren**.
- Score = (verkoopprijs − inkoop materiaal − uitbesteed werk − waterjet) ÷ arbeidsuren. Uren van zzp'ers tellen als arbeidsuren (hun kosten niet als inkoop).
- Kleuren en grenzen uit Instellingen (start: rood < € 80, oranje € 80–120, groen € 120–150, donkergroen > € 150; meter tot € 200, daarboven vol met het echte getal).
- Erbij: hoeveel euro de klus boven of onder het doel (€ 120 per uur) zit.
- Minder dan 2 arbeidsuren: geen meter, alleen het bedrag dat overblijft.

## Factureren en archiveren
- Vaste prijs: factuur = het calculatiebedrag.
- Nacalculatie: factuur = het voorstel, na aanpassing door Stefan.
- In delen: aanbetaling (%) of per levering. Het restant gaat bij oplevering. Al gefactureerde delen worden afgetrokken.
- Na versturen van de (laatste) factuur wordt de opdracht automatisch gearchiveerd. Terugzetten kan.
- Facturen gaan door naar Informer (hoofdstuk Facturen).

## Weergave en rechten
- **Kantoor** (Stefan): alles.
- **Werkplaats** (Iwan, werkplaats-pc): opdracht aanmaken, gereed melden, calculatieregels zien zonder prijzen, planning, verdelen, uren controleren, opdrachtbon printen. Geen prijzen, geen nacalculatie in euro's, geen factureren.

## Opdrachtbon (A4, print)
- Groot weeknummer, opdrachtnummer, naam, klant.
- Leverdatum, contactpersoon + telefoon, klantreferentie, medewerkers, geplande uren, map met tekeningen.
- QR-code om op deze opdracht te klokken.
- Per groep: naam, aantal en de omschrijving voor de klant.
- Vakken: Materiaal intern (extern gebruikt ja/nee), Overig / opmerkingen, Uren (reserve als klokken niet lukt).
- Geen prijzen.

## Testen (moet kloppen voor oplevering)
1. Offerte 18454 → opdracht: alle regels gaan mee, optie B niet (tenzij gekozen).
2. Opdracht 18472 direct aanmaken, nacalculatie met geklokte uren: het voorstel klopt met uren × € 85.
3. Uren van 5 afgeronde Gripp-opdrachten invoeren: de totalen zijn gelijk aan Gripp.
4. Werkplaats-weergave toont nergens een prijs (ook niet op de opdrachtbon).
5. QR scannen → starten → stoppen → uren staan op de juiste opdracht.

## Afspraken
- Kleine stappen: eerst aanmaken en calculeren, dan opdrachtbon, dan klokken, dan nacalculatie, dan factureren.

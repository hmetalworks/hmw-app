# Bouwplan HMW app

Elke stap: bouwen → automatische tests → testen uit de specificatie → Stefan keurt goed → volgende stap.

| Stap | Onderdeel | Specificatie | Klaar als |
|---|---|---|---|
| 1 | Basis: techniek, inloggen met rollen, data inladen | – | Stefan, Iwan en een medewerker kunnen inloggen; 44 producten, pakket 19, relaties en grootboeken staan erin |
| 1b | Brug: Gripp-verkoopfacturen elke nacht naar Informer | 04 | Facturen van januari 2027 staan juist in Informer (bedragen, btw, klant, nummer); Tim akkoord |
| 2 | Offertes: 2a inzien (alle jaren, uit Gripp), 2b maken/wijzigen, 2c PDF, 2d mail, 2e materiaalprijzen | 02 | Alle offertes + 18454 tot op de cent gelijk aan Gripp; 5 offertes nagebouwd |
| 3 | Opdrachten + opdrachtbon + **opdrachtbevestiging** (PDF, mailen naar de klant) | 03 | Offerte → opdracht; opdracht zonder offerte; bon zonder prijzen; opdrachtbevestiging mailen |
| 3b | Archief: oude offertes en opdrachten (alle jaren) inzien, met PDF uit Gripp | 02, 03 | Oude offerte/opdracht op nummer en klant te vinden, regels gelijk aan Gripp |
| 4 | Klokken (telefoon, QR, Mijn dag, waterjet, opmerking) | 03, 05 | Scannen → start → stop → uren op juiste opdracht |
| 5 | Uren controleren (Iwan) | 05 | Signalen, corrigeren met historie, goedkeuren |
| 6 | Planning en verdeling | 01 | Capaciteit per dag, klussen per week, verdelen |
| 7 | Verkoopfacturen + Informer | 04 | 5 Gripp-facturen gelijk; geboekt in Informer; betaalstatus terug |
| 8 | Inkoopfacturen | 04 | Uit mail, goedkeuren, naar Informer met bijlage |
| 9 | Homepagina Vandaag + materiaalprijzen | 05, 02 | Live bezig, klussen, briefing |
| 10 | Parallel draaien met Gripp (1 maand), dan overstappen | – | Stefan akkoord |

## Stap 1 – Basis ✔ goedgekeurd door Stefan (22-12-2026)
1. ~~Techniek kiezen en voorleggen aan Stefan (framework, database, hosting) – kort, met kosten per maand.~~ Klaar: zie `techniek.md`.
2. ~~Projectstructuur, tests en een testomgeving opzetten.~~ Klaar (21-12-2026): Laravel 13, tests in GitHub, automatisch uitrollen naar test.h-metalworks.nl.
3. ~~Inloggen met de drie rollen (Kantoor, Werkplaats, Medewerker).~~ Klaar (21-12-2026).
   - 3a. Inloggen, tweestapsverificatie voor Kantoor, afscherming per rol, ingelogd blijven per rol, accounts via commando.
   - 3b. Scherm Gebruikers: Kantoor en Werkplaats maken medewerkers aan, zetten wachtwoorden, zetten accounts uit.
4. ~~Datamodel~~ Klaar. Datamodel voor: relaties, contactpersonen, producten (met grootboek en btw), pakketten, grootboekrekeningen. Zie `datamodel.md`.
5. ~~Sync~~ Klaar. Sync vanuit Gripp (alleen lezen, elke nacht via een geplande taak, buiten werktijd): alleen wat sinds de vorige keer gewijzigd is. Inhoud: 2026-producten plus de producten uit de actieve pakketten, de actieve pakketten, alle relaties en contactpersonen, grootboekrekeningen. Gripp blijft leidend tot de overstap; daarna gaat de sync uit. Eigen Gripp-API-sleutel met alleen leesrechten, als geheim (niet in git).
6. ~~Controle~~ Klaar. Controle: aantallen kloppen met de export; pakket 19 heeft precies dezelfde regels en prijzen als in Gripp. In de app: pagina Controle (alleen Kantoor).

Daarna laten zien aan Stefan, pas na zijn akkoord door naar stap 1b.

## Stap 1b – Brug Gripp → Informer (besloten 21-12-2026)
Vanaf 1-1-2027 doet Informer de boekhouding (bank, btw, grootboek, inkoopfacturen). Verkoopfacturen worden
tot de overstap nog in Gripp gemaakt. De app haalt ze 's nachts op en boekt ze via de Informer-API in Informer.
Tot de brug werkt boekt Tim de Gripp-facturen met de hand. Het werk aan de Informer-koppeling wordt later
hergebruikt voor de facturen uit de app (stap 7).
1. Informer-API verkennen (testadministratie of alleen lezen) en voorstel aan Stefan en Tim.
2. Klanten (debiteuren) en verkoopfacturen van Gripp naar Informer, elke factuur één keer (geen dubbele boekingen).
3. Controle met Tim op de eerste facturen van januari; daarna automatisch elke nacht.

## Stap 2 – Offertes
- **2a Oude offertes inzien ✔ goedgekeurd door Stefan (22-12-2026).** Alle offertes uit Gripp (nachtelijke sync), rekenwerk gelijk aan Gripp tot op de cent (per regel afronden, korting apart), offertepagina zoals het ontwerp, "Wat levert het op?" standaard dicht met balkje (€/werkuur) en winst na loonkosten, Instellingen, opties uit de groepsnaam.
- **2b Offertes maken en wijzigen** (kleine stappen: 2b.1 nieuwe offerte + groep uit pakket, 2b.2 kop en groep wijzigen (relatie, contactpersoon, naam, omschrijving voor de klant, aantal), 2b.3 regels zoals in Gripp (op verzoek van Stefan, na een filmpje van Gripp): knop **Bewerken** → alles live meerekenen → **Opslaan** bewaart alles in één keer, **Annuleren** laat alles zoals het was (vrij "kloten" om te vergelijken). Per regel aantal, eenheid, prijs p.e. met inkoop eronder, korting en subtotaal op één regel; groepsaantal met − / + (regels schalen mee); groepsnaam, omschrijving voor de klant en vinkje Optie in de groep; regel en groep dupliceren/verwijderen; product of vrije regel toevoegen; groep uit pakket toevoegen, 2b.4 (Optie zat al in 2b.3) vervalt, 2b.4 factor bij productregels (prijs = inkoop × factor) en klik selecteert het hele getal, 2b.5 **dupliceren**: knop op elke offerte (ook oude uit Gripp) → nieuwe offerte, nieuw nummer, datum vandaag, concept, alles gelijk; naar opdracht volgt in stap 3, 2b.6 vijf offertes nabouwen): nieuwe offerte, groepen (pakket 19 of ander pakket), regels, groepsaantal, vinkje Optie, groep kopiëren, **offerte dupliceren** naar een nieuwe offerte met nieuw nummer. Nummers: eigen reeks vanaf 20000, dus geen botsing met Gripp.
- **2b.7 (afgesproken 22-12-2026, eerst doen — het verwijderen eerst samen met Stefan nog een keer nalopen, pas daarna bouwen):** *Dupliceren* en *+ Nieuwe offerte* krijgen pas een nummer bij **Opslaan**;
  **Annuleren** laat niets achter (geen offerte, geen verloren nummer). **Offerte verwijderen**: knop met bevestiging, alleen
  offertes uit de app (Gripp-archief niet), echt verwijderen. Nummers worden **niet** hergebruikt (een verstuurde 20012 mag nooit
  een tweede betekenis krijgen; gaten zijn bij offertes geen probleem; factuurnummers moeten wél doorlopend zijn en zijn nooit te verwijderen).
  *Gebouwd:* verwijderen in #32; nummer pas bij Opslaan op 26-12-2026 (tot dan is het een concept in de sessie, zonder nummer).
  Opdrachten verwijderen: zelfde regels, in stap 3.
- **2b.6 nagebouwd (26-12-2026):** vijf offertes uit Gripp via het scherm opnieuw ingevoerd (+ Nieuwe offerte, pakket 19 invullen,
  groepen erbij, opties aangevinkt): 18454 (4 groepen, 2 opties, kortingen), 18438 (4 groepen), 18432 (kortingen), 18422 (7 groepen,
  veel kommagetallen) en 18411 (6 groepen, allemaal opties). Alle vijf **tot op de cent gelijk** aan Gripp, excl. en incl. btw
  (Gripp telt opties mee in het totaal; de app toont het totaal zonder opties en de opties apart).
- **Relaties (24-12-2026):** overzicht en relatiekaart; nieuwe relatie krijgt het **eerstvolgende klantnummer na het hoogste
  Gripp-klantnummer** (afgesproken met Stefan). Relaties uit Gripp alleen inzien tot de app Gripp overneemt; relaties uit de app
  wijzigen, contactpersonen toevoegen/wijzigen/uitzetten. Geeft Gripp later hetzelfde nummer uit, dan houdt de app-relatie het
  nummer en meldt de sync het bij Controle. Verwijderen: eerst samen nalopen.
- **Nachtelijke backup naar voren:** moet er zijn vóórdat de app echt gebruikt wordt (echt verwijderd = weg zonder backup).
- 2c PDF · 2d mail · 2e materiaalprijzen.
- **2c.1 PDF bekijken (26-12-2026):** zelfde opmaak als het Gripp-sjabloon "Offerte kort" (Stefan: "erg blij met dit sjabloon"):
  briefpapier, kop OFFERTE, adresblok met grijs vak, per groep één regel (aantal, prijs per stuk, totaal), totalen, slotblok
  met handtekening. Afgesproken: **opties apart** onder "Opties (niet in het totaal)" met prijs excl. en incl. btw; is alles
  optie, dan "Kies uw optie" en geen totaal. Handtekening en naam bij Instellingen; de handtekening staat alleen op de server,
  niet in git. Metaalunievoorwaarden gaan als **bijlage** mee in de mail (met Stefan afgesproken, i.p.v. achterkant).
- **2d.1 Offerte mailen (26-12-2026):** scherm met aan/cc/onderwerp/tekst (NL of EN), bijlagen offerte-PDF + Metaalunievoorwaarden
  (NL of Engels). Verzenden via **Microsoft 365 (Graph)** vanaf info@, komt in Verzonden items. Verstuurde PDF bewaard bij de
  offerte, status concept → verzonden. **Testsite stuurt nooit naar klanten**: alles naar het testadres, met "[TEST]" erbij.
  Sleutels (MS_TENANT_ID, MS_CLIENT_ID, MS_CLIENT_SECRET) alleen als GitHub-geheim / .env.
- **2e.1 Materiaalprijzen (26-12-2026):** scherm zoals Prijsoverzicht.xlsx (Platen €/kg per dikte, goedkoopste eerst;
  Profielen €/m per soort profiel), één zoekbalk ("316 3mm", ordernummer), filter per materiaal, labels "> 1 jaar" en "nieuw"
  (30 dagen). Inlezen: Kantoor uploadt de Excel (uit SharePoint › Fisher en MCB extract), alles wordt vervangen. Prijzen niet in git.
  Ordernummer klikbaar: zoekt de orderbevestiging in SharePoint (Stefan, 26-12-2026). Later (als de ICT SharePoint-toegang
  geeft via Sites.Selected): elke ochtend vanzelf inlezen en het ordernummer opent de PDF direct. "Vast": versie 2.

## Stap 3 – Opdrachten
- Volgorde (afgesproken 26-12-2026): 3.1 opdrachten aanmaken en calculeren · 3.2 opdrachtbevestiging (PDF + mail) ·
  3.3 opdrachtbon (A4, zonder prijzen, QR) en werkplaatsweergave zonder prijzen · daarna 3b archief.
- **Nummers (Stefan, 26-12-2026):** één reeks voor offertes en opdrachten, zoals Gripp. Opdracht uit offerte 20012 heet ook 20012;
  een opdracht zonder offerte krijgt het volgende nummer (vanaf 20000). Uit een oude Gripp-offerte: het volgende nummer
  (Gripp zelf blijft onaangeroerd). Eén opdracht per offerte. Nummers worden niet hergebruikt.
- **3.1 (26-12-2026):** + Nieuwe opdracht (pakket 19) of **Akkoord → opdracht** op de offerte (alle groepen en regels, zonder
  de opties; bij Opslaan wordt de offerte akkoord). Calculeren precies als de offerte (zelfde scherm, rekenwerk tot op de cent,
  meer- en minderwerk = regels erbij). Kop: relatie, contactpersoon (met telefoon), klantreferentie, naam, leverdatum,
  map met tekeningen, factureren op (vaste prijs / nacalculatie / in delen), medewerkers (werkplaats standaard aangevinkt).
  Nummer pas bij Opslaan. Verwijderen zoals offertes. Voorlopig alleen Kantoor; de werkplaats krijgt in 3.3 de weergave zonder prijzen.
  Geplande weken/uren komen met de Planning (stap 6).
- **3.2 Opdrachtbevestiging (26-12-2026):** zelfde sjabloon als de offerte-PDF, kop OPDRACHTBEVESTIGING; kenmerken opdrachtnummer,
  datum (dag van bevestigen), uw referentie, onze offerte, leverdatum. Geen "voor akkoord"-handtekening van de klant. Slottekst volgt
  "factureren op" (bij nacalculatie: bedragen zijn een indicatie). Mailen zoals de offerte (vanaf info@, Metaalunievoorwaarden als
  bijlage, NL/EN, testsite mailt nooit klanten); verstuurde PDF bewaard bij de opdracht.
- **3.3a Opdrachtbon (26-12-2026):** A4 zoals het ontwerp, nergens prijzen. Groot weeknummer (tot de Planning er is: week van de
  leverdatum), gegevens, gecalculeerde uren, per groep naam/aantal/omschrijving (opties niet), vakken Materiaal intern, Overig,
  Uren. QR-code = vaste link /k/{nummer} om te klokken (klokken zelf: stap 4).
- **3.3b Werkplaats (26-12-2026):** menu Opdrachten voor de werkplaats: overzicht en opdracht zonder prijzen (groepen, omschrijving,
  regels met product, omschrijving en aantal; lege regels en opties niet), opdrachtbon printen, nieuwe opdracht aanmaken (meteen
  een nummer, pakket 19; kantoor calculeert daarna). Wijzigen, calculeren, verwijderen en bevestigen blijft Kantoor.
  Let op: omschrijvingen van regels ziet de werkplaats zoals ze getypt zijn. "Gereed melden" komt met de Planning.

## Stap 4 – Klokken (spec 03 Uren, 05)
In kleine stappen (afgesproken met Stefan, 27-12-2026):
- **4a Start en stop (27-12-2026):** QR op de bon → /k/{nummer} → grote Start; Bezig met teller en Stop; na stop wat er geklokt is.
  Pauzes gaan er automatisch af (10:00–10:20 en 13:00–13:30; vrijdag alleen koffie), ook als de klok over meerdere dagen liep.
  Starten op een andere opdracht stopt de klok die nog liep. Geklokte uren staan bij de opdracht (Kantoor en Werkplaats).
  Iedere rol mag klokken. Op een afgeronde opdracht kan niet geklokt worden.
  Pauze (Stefan, 27-12-2026): klok stopt; Verder start een nieuwe regel op dezelfde opdracht; of Klaar met deze opdracht.
  Mijn uren (Stefan, 27-12-2026): de medewerker wijzigt zijn eigen gestopte tijd van de laatste 7 dagen (zolang niet goedgekeurd,
  stap 5). Elke wijziging bewaard met de oude tijd, wie en wanneer (tabel klokcorrecties); te zien bij de opdracht.
- **4b Waterjet-tijd (27-12-2026):** terwijl de klok loopt minuten toevoegen (+1/+5/+15, −1/−5, Wis, typen), meerdere keren;
  per klokregel bewaard (tabel waterjettijden). Te zien bij Bezig, na stop, in Mijn uren en bij de opdracht. Voor de nacalculatie.
  Met materiaal (RVS, Staal, Alu, Overig) en dikte in mm (knoppen 1–5 mm, dikker via Anders), beide verplicht; vorige keuze van
  vandaag staat klaar; scherm past zonder scrollen (Stefan, 27-12-2026).
- **4c Opmerking na stop (27-12-2026):** typen (inspreken via de microfoon van het toetsenbord) en max. 5 foto's per keer klokken;
  foto's op de telefoon verkleind (max. 1600 px), bewaard in storage/app/private/klokfotos/{opdracht} (niet in git).
  Zichtbaar bij de opdracht (Kantoor en Werkplaats). Toevoegen/weghalen door de medewerker zelf binnen 7 dagen.
- **4d Mijn dag (27-12-2026):** open opdrachten waaraan de medewerker gekoppeld is (Medewerkers), vroegste leverdatum eerst,
  elk met Start; lopende/gepauzeerde klok bovenaan. Na stap 6 de klussen van vandaag zoals Iwan ze indeelde.

## Stap 5 – Uren controleren (spec 05)
- **5a Overzicht (27-12-2026):** menu Uren controleren (Werkplaats en Kantoor). Standaard de vorige werkdag; dag kiezen met ‹ › of
  datum. Per medewerker: totaal tegenover de werkdag (7,7 / 5,7 u), regels met tijd, opdracht, uren, waterjet, opmerking, aangepast.
  Signalen: klok niet gestopt, klok liep door naar een volgende dag, minder of meer dan de werkdag (marge 15 min), niet geklokt
  (actieve medewerkers), geklokt in het weekend. "Niet ingepland" komt met de planning. Feestdagen nog niet.
- **5b Corrigeren (28-12-2026):** vanuit Uren controleren: per regel Aanpassen (tijd en opdracht; bij een vergeten klok
  "Stop invullen"), Weghalen (zacht verwijderd, blijft bewaard) en per medewerker "+ Regel toevoegen" (van–tot of alleen
  uren: achter de laatste regel van die dag of vanaf 07:30, pauzes meegerekend). Elke correctie met wie,
  wanneer, de oude tijd en opdracht en een reden; zichtbaar in het overzicht en bij de opdracht. Zelfde controles als Mijn uren.
- **5c Goedkeuren per opdracht (besluit Stefan 27-12-2026):** niet dagelijks; het overzicht (5a) is om in te zien en te schakelen.
  Goedkeuren gebeurt aan het einde van de klus, bij het afmelden. Gebouwd (28-12-2026) als **Gereed melden** in het blok Geklokt
  (spec 04/05: Iwan meldt gereed = afmelden): kan niet zolang er een klok loopt; daarna liggen de uren vast (Mijn uren,
  Uren controleren 🔒, niet meer klokken). Heropenen kan. Alleen vastgelegde uren gaan naar de nacalculatie.
  "Klaar om te factureren" op de homepagina van Stefan komt met Vandaag/facturen.

## Stap 6 – Planning (afspraken)
- **6a Planning per werkweek** (spec 01 §3): klussenlijst (open opdrachten; te laat bovenaan, zonder leverdatum onderaan),
  calc / gepland / geklokt, per week uren invullen (slaat direct op), ▲ leverweek, weekkaarten Rustig / Goed bezet / Vol,
  onderaan Benodigd / Beschikbaar / Over. Beschikbaar = actieve medewerkers × werkdag tot 6b (capaciteit per dag) er is.
  Weeknummer op de opdrachtbon = eerste geplande week, anders de leverweek. Geen bedragen (Werkplaats).
- **6b Capaciteit per medewerker per dag** (spec 01 §3): eigen lijst met namen, nergens aan gekoppeld (geen inlog nodig,
  Stefan 27-12-2026); vast/zzp en notitie; standaard per weekdag (ma–do 7,7, vr 5,7 voorgevuld); per dag overtypen
  (geel = aangepast, leeg = terug naar standaard); dag dicht voor iedereen met omschrijving (klik op de dag); twee weken
  vanaf de eerste getoonde week. Weektotaal = Beschikbaar in de planning; week zonder capaciteit = Dicht (grijs).
- **6d Mijn week** (spec 01 §5): telefoon, alleen bekijken. Per dag (ma–vr) de klussen die Iwan bij je zette, met uren,
  leverdatum en montage(tijd) op die dag; "Vrij" (0 uur in de capaciteit) en "Dicht" (zaak dicht); knop Start klokken.
  Knop "Mijn week" op Mijn dag. Koppeling: in de capaciteit kun je per persoon een inlog kiezen (mag leeg blijven).
  Knop naar tekening/dossier volgt als het dossier er is.
- **6c Verdeling per medewerker** (spec 01 §4): menu Verdeling, per week. Links "Nog te verdelen" (geplande uren van de
  week min wat al bij iemand staat); per medewerker uit de capaciteit een kolom met balk ingepland / beschikbaar en
  "te veel ingepland". Slepen + aantal uur: de app zet de uren op de dagen met ruimte (montagedag eerst, dichte dagen
  overgeslagen); per dag aan te passen; weghalen = terug naar te verdelen. Knop "Verdelen over personeel" in de planning.
- Inzoomen (Stefan, 27-12-2026): tabel 1, 2 (standaard) of 5 weken; weekkaarten altijd 5, klik = inzoomen; kopregel blijft staan bij scrollen. Klussen in drie
  blokken: gepland in de getoonde weken / nog in te plannen (gepland < calc) / gepland in andere weken (ingeklapt), zodat een
  klus met een late leverdatum die al gemaakt wordt niet onderaan wegzakt.
- Leverdatum direct in de planning wijzigen (Stefan, 27-12-2026), ook als hij leeg is. Bij opdrachten uit Gripp wint de app:
  is de leverdatum in de app gewijzigd, dan laat de Gripp-sync hem met rust (verdwijnt vanzelf als Gripp eruit gaat).
- Montage op een vaste dag (Stefan, 27-12-2026): "Montage op" (datum, eventueel tijd) direct in te vullen op het
  opdrachtscherm (ook Gripp-opdrachten) en in de planning (+ montage); paars label 🔧 in de juiste week; op de bon.
  Vast bij de verdeling (6c) en zichtbaar op Mijn week (6d) volgen met die schermen.
- **Gripp-uren** (Stefan, 27-12-2026): sync-onderdeel `uren` haalt de in Gripp geschreven uren op van de opdrachten die
  in de app staan (eerste keer alles per opdracht, 25 per vraag; daarna alleen gewijzigde). Alleen datum en aantal uur,
  geen medewerkers. Telt mee bij Geklokt op de opdracht ("waarvan x u eerder in Gripp geschreven") en in de planning.
  In Gripp verwijderde uren worden (nog) niet opgemerkt.
- Opdrachten uit Gripp (Stefan, 27-12-2026): de nachtelijke sync haalt ook opdrachten op (de eerste keer de open opdrachten,
  daarna alles wat aangemaakt of gewijzigd is). Alleen inzien, zoals offertes uit Gripp; klokken, gereed melden, medewerkers
  en planning gebeuren in de app en blijven staan. Leverdatum = "Leverdatum" in Gripp (anders "Deadline").
- Weeknummer op de opdrachtbon (Stefan, 27-12-2026): de week waarin de opdracht gepland staat; niet gepland → week van de
  leverdatum; geen van beide → streepje. Tot de planning er is: altijd de week van de leverdatum.

## Facturen (afspraak Stefan, 30-12-2026, na overleg met Informer)
Informer start de boekhouding meteen in 2027 (beginbalans later). Volgorde, in kleine stappen:
- **a. Archief verkoopfacturen uit Gripp** (alle jaren, alleen inzien; menu Verkoopfacturen, alleen Kantoor). Sync-onderdeel
  `verkoopfacturen`: eerste keer alles, daarna nieuw of gewijzigd. Regels met grootboek en btw. Betaalstatus zoals Gripp hem
  kent (open, te laat, betaald). PDF-knop opent de Gripp-PDF (werkt zolang Gripp er is).
- **Relaties en contactpersonen wijzigbaar in de app** (Stefan, 30-12-2026: vanaf 2027 werkt hij in de app). De Gripp-sync
  voegt alleen nieuwe relaties en contactpersonen toe en overschrijft geen bestaande meer. Weghalen van een relatie of
  contactpersoon uit Gripp kan nog niet: die gaat op niet actief. Het opschonen gebeurt later in één keer, met een lijst
  met voorstellen waar Stefan uit kiest.
- **7a Factureren vanuit een opdracht** (31-12-2026): knop Factureren → voorbeeld → conceptfactuur in Informer
  (Informer geeft het nummer bij versturen). Rekent zoals Informer (per regel afgerond, aantal op 2 decimalen). Groep zonder
  "Regels tonen aan klant": één regel met het groepstotaal (niet deelbaar door het aantal: 1 × totaal, aantal in de tekst).
  Alles op 8000 "Omzet hoge btw" (Stefan: regels zijn bijna altijd verborgen; uitsplitsing arbeid/materiaal komt uit de app).
  Btw verlegd per relatie, per factuur aan te passen (moet in Informer aanstaan). Relatie wordt in Informer op naam gezocht
  of aangemaakt; de koppeling wordt bewaard. Geheimen: INFORMER_API_KEY en INFORMER_SECURITY_CODE.
- **7b Terughalen uit Informer** (01-01-2027): knop "Bijwerken uit Informer" (Verkoopfacturen en bij de opdracht) en
  `php artisan hmw:informer-bijwerken` (elk uur als de Laravel-cron op de server staat). Haalt van app-facturen het nummer
  (na versturen), datum, bedragen, regels en betaald/open op; een in Informer verwijderd concept verdwijnt uit de app.
  De factuur zelf openen = "Open in Informer" (de PDF staat daar).
- (vervallen) b. Brug: verkoopfacturen van 2027 uit Gripp naar Informer (eerst met Tim controleren, daarna automatisch).
- c. Archief inkoopfacturen en betaalstatus uit Informer.
- Later: vóór het opzeggen van Gripp alles exporteren naar SharePoint (Gripp-archief): XAF, PDF's, exportlijsten
  (bewaarplicht 7 jaar). De volledige Gripp-boekhouding hoeft niet in de app.

## Koppeling voor Claude (gewenst door Stefan, 22-12-2026)
Stefan doet veel via Claude (nu met Gripp, bijv. calculeren en bonnetjes inboeken). De app krijgt daarom een eigen
koppeling waarmee Claude offertes en opdrachten kan opzoeken, aanmaken en invullen, net als nu in Gripp.
Veilig: alleen met een eigen sleutel per gebruiker, dezelfde rechten als de rol, en alles wat Claude wijzigt is terug te zien.
Wanneer: nadat offertes maken af is (na 2b), als aparte kleine stap. Daarna vervangt dit de Gripp-koppeling in de skills.

## Planning (globaal, geen belofte)
Januari: stap 1 af, brug naar Informer, offertes. Februari: opdrachten, klokken, uren.
Maart: planning, facturen uit de app. April: parallel draaien en overstappen.
- **Verwijderen (24-12-2026, met Stefan nagelopen): flexibel.** Offertes uit de app in elke status (ook akkoord en verzonden);
  relaties uit de app zonder offertes; contactpersonen die op geen offerte staan (anders uitzetten). Gripp-gegevens nooit.
  Opdrachten (stap 3) ook, zelfs met geklokte uren (de uren van medewerkers niet kwijtraken). Facturen die in Informer
  geboekt zijn niet: creditfactuur. Nummers nooit opnieuw uitgegeven. Logboek bij Controle, regels 60 dagen bewaard.

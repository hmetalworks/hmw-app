# HMW app – afspraken voor Claude Code

Eigen "light" vervanger van Gripp voor **Haan Metal Works B.V.** (metaalbewerking, Rijsenhout).
Eigenaar: Stefan de Haan. Werkplaatschef: Iwan. Taal van de app en van alle communicatie: **Nederlands**.

## Wat de app doet
Offertes, opdrachten (calculatie, opdrachtbon, nacalculatie), uren klokken via telefoon (QR / Mijn dag),
planning en verdeling per werkweek, verkoop- en inkoopfacturen. Boekhouding, bank en btw blijven in
**Informer** (koppeling via de Informer-API, pas vanaf bouwstap 5).

De bouwtekening staat in:
- `docs/specificatie/01..05` – wat elk onderdeel moet kunnen, met testen.
- Ontwerp (schermen): artifact "HMW app – concept" (https://claude.ai/artifact/GeG7AmmCRGdB7EmpEquTXU).
- `docs/plan/` – het bouwplan per stap.

## Werkafspraken (belangrijk)
1. **Kleine stappen.** Eén onderdeel tegelijk. Geen grote sprongen. Herinner Stefan hieraan als hij te snel wil.
2. **Eerst vragen, dan doen.** Als Stefan een vraag stelt: beantwoorden en vragen of het gedaan moet worden.
3. **Testen voor "klaar".** Elk onderdeel heeft automatische tests én de testen uit de specificatie.
   Bedragen moeten **tot op de cent** gelijk zijn aan Gripp (bijv. offerte 18454).
4. **Stefan keurt goed.** Een stap is pas af als Stefan zegt dat het werkt. Daarna pas de volgende.
5. **Gripp blijft in gebruik** tot Stefan zegt dat de app het overneemt. Niets in Gripp wijzigen.
   Gripp-API alleen buiten werktijden gebruiken (ma–do 07:30–16:00, vr 07:30–13:30 niet), rustig (gedoseerd).
6. **Geen klant- of personeelsdata in git.** Importbestanden (Gripp-export) komen uit SharePoint
   (Algemeen › Haan Metal Works › Documenten › Claude › HMW app › Gripp-archief) en worden niet gecommit.
   Geheimen (API-sleutels, wachtwoorden) alleen in `.env`, nooit in de repository.
7. **Elke wijziging via een branch en pull request**, met een korte uitleg in het Nederlands.

## Rollen
- **Kantoor** (Stefan, en Tim de boekhouder): alles. Inloggen met **e-mailadres** + wachtwoord + **code uit een app**
  (tweestapsverificatie). Blijft 7 dagen ingelogd, daarna opnieuw met code.
- **Werkplaats** (Iwan, werkplaats-pc): opdrachten aanmaken, planning, verdeling, uren controleren,
  gereed melden, opdrachtbon printen. **Nergens prijzen of bedragen.** Inloggen met gebruikersnaam + wachtwoord,
  blijft 30 dagen ingelogd.
- **Medewerker** (personeel en zzp'ers, telefoon): Mijn dag, klokken, waterjet-tijd, opmerking. Inloggen met
  gebruikersnaam + wachtwoord, telefoon blijft 365 dagen ingelogd.
- Kantoor en Werkplaats maken medewerkers aan en zetten hun wachtwoord.
- Na 5 foute pogingen 15 minuten geblokkeerd. Accounts op de server: `php artisan hmw:gebruiker-aanmaken`,
  `hmw:wachtwoord-wijzigen`, `hmw:tweestaps-resetten` (cPanel › Terminal, in de map van de omgeving).

## Vaste gegevens
- Werktijden: ma–do 07:30–16:00 (7,7 u), vr 07:30–13:30 (5,7 u). Pauzes 10:00–10:20 en 13:00–13:30 (vr alleen koffie).
- Basis van elke groep: pakket 19 "A-Opdracht / offerte calculeren" (Arbeid, Inkoop calculatie,
  Materiaal calculatie, Waterjet snijden, Waterjet starttarief, Beitswater, Correctie definitieve prijs).
- Producten: alleen de 44 die in 2026 gebruikt zijn, met hun grootboek (omzet meestal 80000) en btw.
- Nummers: oude Gripp-nummers blijven (offertes/opdrachten 18xxx, verkoopfacturen 26xxx). Nieuwe offertes en opdrachten in de app delen een eigen reeks vanaf 20000; offerte ↔ opdracht houdt hetzelfde nummer, dupliceren geeft een nieuw nummer.
- Algemene voorwaarden: Metaalunievoorwaarden (achterkant van offerte en factuur).

## Techniek (besloten in stap 1.1, zie `docs/plan/techniek.md`)
- PHP 8.3 + Laravel + MySQL op de bestaande cPanel-hosting (Superspace); geen extra abonnementen.
- Web-app die op de werkplaats-pc, kantoor-pc en telefoon werkt (responsive).
- Eén database, met migraties. Geldbedragen als gehele centen (geen kommagetallen).
- Testomgeving naast productie.

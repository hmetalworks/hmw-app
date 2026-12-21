# Bouwplan HMW app

Elke stap: bouwen → automatische tests → testen uit de specificatie → Stefan keurt goed → volgende stap.

| Stap | Onderdeel | Specificatie | Klaar als |
|---|---|---|---|
| 1 | Basis: techniek, inloggen met rollen, data inladen | – | Stefan, Iwan en een medewerker kunnen inloggen; 44 producten, pakket 19, relaties en grootboeken staan erin |
| 2 | Offertes (groepen, pakket 19, optie, opbrengst, PDF, mail) | 02 | Offerte 18454 + 5 andere tot op de cent gelijk aan Gripp |
| 3 | Opdrachten + opdrachtbon | 03 | Offerte → opdracht; opdracht zonder offerte; bon zonder prijzen |
| 4 | Klokken (telefoon, QR, Mijn dag, waterjet, opmerking) | 03, 05 | Scannen → start → stop → uren op juiste opdracht |
| 5 | Uren controleren (Iwan) | 05 | Signalen, corrigeren met historie, goedkeuren |
| 6 | Planning en verdeling | 01 | Capaciteit per dag, klussen per week, verdelen |
| 7 | Verkoopfacturen + Informer | 04 | 5 Gripp-facturen gelijk; geboekt in Informer; betaalstatus terug |
| 8 | Inkoopfacturen | 04 | Uit mail, goedkeuren, naar Informer met bijlage |
| 9 | Homepagina Vandaag + materiaalprijzen | 05, 02 | Live bezig, klussen, briefing |
| 10 | Parallel draaien met Gripp (1 maand), dan overstappen | – | Stefan akkoord |

## Stap 1 – Basis (eerst dit)
1. ~~Techniek kiezen en voorleggen aan Stefan (framework, database, hosting) – kort, met kosten per maand.~~ Klaar: zie `techniek.md`.
2. ~~Projectstructuur, tests en een testomgeving opzetten.~~ Klaar (21-12-2026): Laravel 13, tests in GitHub, automatisch uitrollen naar test.h-metalworks.nl.
3. ~~Inloggen met de drie rollen (Kantoor, Werkplaats, Medewerker).~~ Klaar (21-12-2026).
   - 3a. Inloggen, tweestapsverificatie voor Kantoor, afscherming per rol, ingelogd blijven per rol, accounts via commando.
   - 3b. Scherm Gebruikers: Kantoor en Werkplaats maken medewerkers aan, zetten wachtwoorden, zetten accounts uit.
4. Datamodel voor: relaties, contactpersonen, producten (met grootboek en btw), pakketten, grootboekrekeningen. Zie `datamodel.md`.
5. Import uit de Gripp-export (JSON in SharePoint, niet in git): alleen 2026-producten, pakket 19 en de andere actieve pakketten, alle relaties en contactpersonen, grootboekrekeningen.
6. Controle: aantallen kloppen met de export; pakket 19 heeft precies dezelfde regels en prijzen als in Gripp.

Daarna laten zien aan Stefan, pas na zijn akkoord door naar stap 2.

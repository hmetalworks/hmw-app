# Techniek HMW app

Besloten in bouwstap 1.1 (19-12-2026). Doel: zo min mogelijk afhankelijk van partijen die steeds meer vragen.
Daarom draait de app op de webhosting die we al hebben, met gangbare open-source software die bij vrijwel
elke hoster draait.

## Keuzes

| Onderdeel | Keuze | Waarom |
|---|---|---|
| Hosting | Bestaande cPanel-hosting bij Superspace (pakket Pro) | Al betaald, **€0 extra**. Server in Amsterdam. |
| Taal / framework | **PHP 8.3 + Laravel** (nieuwste versie) | Gratis, open source, zeer gangbaar. Inloggen, rollen, migraties en tests zitten erin. Te verhuizen naar elke PHP-hoster. |
| Schermen | Laravel-pagina's (Blade), responsive | Werkt op werkplaats-pc, kantoor-pc en telefoon zonder losse telefoon-app. |
| Database | **MySQL/MariaDB**, eigen database (los van WordPress) | Zit in het pakket (99 databases). |
| Bedragen | Gehele centen (integer) | Tot op de cent gelijk aan Gripp. |
| PDF | **dompdf** | Offerte, factuur en opdrachtbon in de huisstijl, met Metaalunievoorwaarden als achterkant. |
| QR-codes | PHP-bibliotheek (bijv. bacon/qr-code) | Op de opdrachtbon, om te klokken. |
| Mail | **Microsoft Graph** (Microsoft 365, vanaf info@) | Met vaste handtekening; zoals de verlof-app. |
| Tests | **PHPUnit** (Laravel-standaard) | Automatische tests per onderdeel + de testen uit de specificatie. |
| Code | GitHub `hmetalworks/hmw-app` (privé) | Elke wijziging via branch en pull request. |

## Omgevingen

| Omgeving | Adres | Database |
|---|---|---|
| Productie | app.h-metalworks.nl → `~/hmw-app/public` | eigen database (nog aan te maken) |
| Test | test.h-metalworks.nl → `~/hmw-test/public` | `haanmeta_hmwtest` (nooit productiegegevens zonder akkoord) |

Subdomeinen aangemaakt in het Superspace-paneel (Domeinen); DNS bij Strato (A 109.71.54.24 en AAAA naar dezelfde server).

De app staat los van WordPress (eigen subdomein, eigen map, eigen database). Een lek in WordPress mag niet
bij offertes en facturen kunnen.

## Uitrollen
- Workflow `.github/workflows/uitrollen-test.yml`: bij elke samengevoegde pull request (push naar `main`)
  eerst de tests, daarna uitrollen naar `~/hmw-test` (test.h-metalworks.nl). Productie (app.) volgt later apart.
- Server: SSH-poort 2222, gebruiker haanmeta; de vingerafdruk van de serversleutel wordt bij elke uitrol gecontroleerd.
- `.env` op de server wordt bij elke uitrol opnieuw opgebouwd uit de GitHub-geheimen (`TEST_DB_PASSWORD`); alleen de app-sleutel blijft behouden. Wachtwoord wijzigen = geheim aanpassen en opnieuw uitrollen.
- GitHub-geheimen: `SSH_PRIVATE_KEY`, `SSH_PASSPHRASE`, `TEST_DB_PASSWORD`.
- GitHub bouwt de app (`composer install --no-dev`, tests draaien) en zet hem via SSH kant-en-klaar op de server.
  Bouwen gebeurt niet op de server (geheugenlimiet 768 MB).
- Geheimen (wachtwoorden, API-sleutels) alleen in `.env` op de server en in GitHub-secrets, nooit in de repository.

## Gripp-sync (stap 1.5)
- Commando `php artisan hmw:gripp-sync` haalt grootboek, producten, pakketten, relaties, contactpersonen, offertes (alle jaren, met groepen en regels) en opdrachten (de eerste keer de open opdrachten, daarna alles wat aangemaakt of gewijzigd is; met groepen en regels) uit Gripp.
  Alleen lezen (alleen `.get`-verzoeken), één kant op: Gripp is leidend tot de overstap.
- Weigert tijdens werktijd (ma–do 07:30–16:00, vr 07:30–13:30). Pauze van 1 seconde tussen verzoeken.
- Eerste keer alles; daarna alleen wat sinds de vorige keer aangemaakt of gewijzigd is (`--alles` haalt alles opnieuw).
  Grootboek en pakketten (klein) worden elke keer helemaal gelezen.
- Producten: wat in een actief pakket zit of sinds 1-1-2026 op een offerte/opdracht staat.
- Verwijderen in Gripp wordt niet overgenomen (zet in Gripp liever op inactief/gearchiveerd).
- Sleutel: GitHub-geheim `GRIPP_API_TOKEN` (alleen leesrechten), komt bij het uitrollen in `.env`.
- Elke nacht via cPanel › Cron Jobs, bijvoorbeeld 22:15:
  `cd ~/hmw-test && php artisan hmw:gripp-sync >> storage/logs/gripp-sync.log 2>&1`

## Back-up
- JetBackup van de hoster: elke nacht, bestanden en databases (staat al aan).
- Die back-ups staan op dezelfde server. Daarom ook een **eigen nachtelijke databaseback-up naar SharePoint**
  (Claude › HMW app), zodat die meegaat in de dagelijkse SSD-back-up.

## Beveiliging
- Alleen HTTPS (SSL-certificaat actief).
- Tweestapsverificatie voor Kantoor; ook voor cPanel zelf.
- Telefoons van medewerkers worden één keer gekoppeld (apparaat onthouden).
- Rollen Kantoor / Werkplaats / Medewerker, zie `CLAUDE.md`.

## Hostingcontrole (19-12-2026)

| Nodig | Aanwezig |
|---|---|
| PHP ≥ 8.2 | PHP **8.3** (omgezet van 8.1; website en verlof-app getest en werkend) |
| PHP-extensies | pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, curl, dom, fileinfo, bcmath, intl, gd, zip, opcache – aan |
| SSH / Terminal | Ja |
| Git Version Control | Ja |
| Cron-taken | Ja (Informer-betaalstatus, back-up) |
| Databases | 2 van 99 in gebruik |
| Schijfruimte | ca. 0,6 van 9,77 GB in gebruik |
| Back-up | JetBackup 5, dagelijks |
| Limieten | 768 MB geheugen, 20 gelijktijdige processen – ruim voor een paar gebruikers |

## Kosten
Geen extra maandkosten. Alleen de bestaande hosting (€144 per jaar excl. btw) en later Informer.

# Datamodel basisgegevens (stap 1.4)

Afgesproken met Stefan op 21-12-2026. Bedragen in **hele centen** (8500 = € 85,00), aantallen met 2 decimalen.
Elke tabel bewaart `gripp_id` (en waar het kan het Gripp-nummer), zodat de import en de controle naast Gripp kunnen.

| Tabel | Belangrijkste velden | Opmerking |
|---|---|---|
| `grootboekrekeningen` | nummer, naam, soort (balans/resultaat), debet/credit, categorie, actief | Alle rekeningen uit Gripp |
| `btw_tarieven` | code (hoog/laag/nul/verlegd), percentage, verlegd | Vaste lijst, staat er na de migratie |
| `eenheden` | naam (uur, stuks, prijs, m, sets, kilo, minuten) | Vaste lijst, staat er na de migratie |
| `producten` | nummer (Gripp), naam, omschrijving, eenheid, verkoop- en inkoopprijs, btw, omzetgrootboek | Geen inkoopgrootboek: inkoop wordt per factuur in Informer geboekt |
| `pakketten` | nummer (bijv. 19), naam, omschrijving, interne notitie, details verbergen | |
| `pakketregels` | volgorde, product, omschrijving, aantal, eenheid, verkoop- en inkoopprijs, korting % | Gaan mee weg met het pakket |
| `relaties` | klantnummer (loopt door vanaf Gripp), bedrijf/particulier, klant/leverancier/prospect, naam, één adres, apart factuuradres als dat nodig is, factuur per post/e-mail, KvK, btw, IBAN, betaaltermijnen | Niet verwijderen maar op inactief zetten |
| `contactpersonen` | relatie, naam, functie, afdeling, e-mail, telefoon, mobiel, tonen op relatiekaart | |

Bewust weggelaten uit Gripp: inkoopgrootboek per product, accountmanager, coördinaten van het adres,
taaksoort. Het postadres uit Gripp wordt bij de import het aparte factuuradres als het afwijkt
(12 relaties, meestal een postbus).

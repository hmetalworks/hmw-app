# 05 Uren controleren en homepagina Vandaag – specificatie versie 1

HMW app · versie 1 · 18-12-2026
Ontwerp: HMW app – concept, scherm "Vandaag (homepagina)". Het scherm voor uren controleren moet nog getekend worden.

## Uren controleren (Iwan, werkplaats-pc)
- Iwan controleert **elke ochtend** de uren van de vorige werkdag, en plant daarna (zie 01).
- Overzicht per medewerker per dag: start, stop, opdracht, uren, waterjet-minuten, opmerking.
- Signalen in het overzicht:
  - klok niet gestopt (nog aan het eind van de dag)
  - minder of meer uren dan de werkdag (7,7 u ma–do, 5,7 u vr)
  - geklokt op een opdracht die niet ingepland was
- Iwan of Stefan kan uren **corrigeren** (tijd, opdracht) en **goedkeuren**. Pas goedgekeurde uren tellen mee in de nacalculatie en voor factureren.
- Elke correctie wordt bewaard: wie, wanneer, wat was het.
- Uren tellen niet voor de loonadministratie. Daarvoor is geen export nodig.

### Zzp'ers
- Nu klokken zzp'ers (Renzo, JC) niet, omdat Gripp per gebruiker kost.
- In de eigen app kost een extra gebruiker niets. Zzp'ers kunnen dus ook klokken, als Stefan dat wil (Could, versie 2).

## Homepagina Vandaag

### Stefan (kantoor)
- Blokken: bezetting deze week, klaar om te factureren (gereed gemeld door Iwan), openstaand verkoop, te laat (na bank-sync), inkoop te controleren.
- **Nu bezig**: wie is op welke opdracht geklokt, sinds wanneer (live).
- **Klussen deze week**: geklokte uren tegenover geplande uren per opdracht. Groen &lt;85%, oranje 85–100%, rood erover.
- **Briefing van Claude**: dezelfde inhoud als de mails van **07:00 en 13:00**: Let op, To do (Microsoft To Do), agenda (Outlook).
- **Opmerkingen werkplaats**: laatste opmerkingen die medewerkers bij het stoppen hebben ingevuld.

### Iwan (werkplaats-pc)
- Dezelfde opzet, maar **zonder bedragen**: geen openstaand, geen facturen, geen briefing van Stefan.
- Wel: nu bezig, klussen deze week (uren), uren te controleren, opmerkingen, en knop **Gereed melden** per opdracht.

## Testen
1. Een vergeten stop verschijnt de volgende ochtend bij Iwan als signaal.
2. Correctie door Iwan wordt bewaard met de oude waarde.
3. Niet-goedgekeurde uren tellen niet mee in de nacalculatie.
4. Iwan ziet op zijn homepagina nergens een bedrag.
5. Gereed gemeld door Iwan → staat bij Stefan onder "Klaar om te factureren".

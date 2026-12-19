# Specificatie 01 – Planning en capaciteit

Versie 1 · 14 december 2026 · vastgesteld met Stefan
Ontwerp: HMW app – concept (schermen "Planning per werkweek", "Verdeling per medewerker", "Mijn week")
Referentie: Ontwerp/PLANNING HMW (oud, referentie).xlsm – de oude Excel-planning, werkte goed; deze versie is dezelfde gedachte in een modern, gekoppeld jasje.

## 1. Doel

- In één oogopslag zien of het druk is (per week: benodigd tegenover beschikbaar).
- Klussen plannen in werkweken, los van de leverdatum.
- Iwan verdeelt de klussen per week over het personeel en over de dagen, zodat medewerkers weten waar ze aan toe zijn.
- Capaciteit per medewerker per dag kunnen aanpassen (eerder weg, dagje vrij, zzp'er erbij).

## 2. Begrippen

- **Klus** = een opdracht uit de app (ordernummer, klant, omschrijving). Productie en montage worden NIET gescheiden; voor montage maakt Stefan zo nodig een aparte klus/regel aan.
- **Leverdatum** = de datum waarop de klant het nodig heeft. Komt uit de opdracht.
- **Werkweek** = de week (of weken) waarin HMW de klus wil maken. Staat los van de leverdatum (bijv. levering 2-1-2027, gepland in week 52).
- **Calculatie-uren** = de arbeidsuren uit de calculatie van de opdracht.
- **Geplande uren** = de uren die over werkweken verdeeld zijn.
- **Geklokte uren** = de werkelijk geschreven uren (uit Uren klokken).
- **Capaciteit** = beschikbare uren per medewerker per dag.

## 3. Scherm: Planning per werkweek (pc, Stefan en Iwan)

### Klussenlijst
- Eén lijst, gesorteerd op leverdatum: eerstvolgende bovenaan. Te late klussen helemaal bovenaan (label "te laat"), klussen zonder leverdatum onderaan.
- Kolommen: order, klant + omschrijving, leverdatum, calc-uren, geplande uren, geklokte uren, daarna een kolom per werkweek.
- In een weekcel vul je het aantal uur in dat in die week aan de klus wordt besteed. Een klus kan over meerdere weken verdeeld worden.
- De leverweek wordt in de juiste weekkolom gemarkeerd (▲ lever).
- Geplande uren groen als gelijk aan calc-uren, oranje als het afwijkt.
- Onderaan per week: Benodigd (som geplande uren), Beschikbaar (som capaciteit), Over (beschikbaar − benodigd, rood als negatief).

### Weekkaarten bovenaan
- Per week: balk benodigd/beschikbaar met label en kleur: Rustig (< 75%, groen), Goed bezet (75–95%, oranje), Vol (≥ 95%, rood).
- Weken waarin de zaak dicht is (capaciteit 0) worden grijs getoond.
- Bladeren met Eerder / Later.

### Capaciteit per medewerker per dag
- Per medewerker per dag een invulvak met uren; per week een totaal.
- Elke medewerker heeft een eigen standaard per weekdag (voorbeeld: ma–do 7,7 u, vr 5,7 u volgens de werktijden 07:30–16:00, vr tot 13:30, min pauzes). Stefan vult de standaarden zelf in.
- Overtypen bij eerder weg, vrij, enz. Afwijkingen van de standaard worden geel gemarkeerd.
- Feestdagen en weken dat de zaak dicht is: 0 voor iedereen, zelf in te stellen.
- Medewerkers toevoegen (vast personeel en zzp'ers) en verwijderen. Een medewerker heeft een soort: vast of zzp; eventueel een notitie (bijv. "montage", "start 4 jan").
- Weektotalen tellen automatisch door naar "Beschikbaar" in de planning.

## 4. Scherm: Verdeling per medewerker (pc, Iwan)

- Per week één scherm (bijv. "Verdeling week 52"), bladeren per week.
- Links: "Nog te verdelen" – uren uit de weekplanning die nog bij niemand staan.
- Per medewerker een kolom met capaciteitsbalk (ingepland / beschikbaar) en waarschuwing bij te veel ingepland.
- Iwan sleept klussen naar een medewerker. Een klus kan over meerdere mensen verdeeld worden (aantal uur kiezen).
- Per klus bij een medewerker: verdeling over de dagen van die week (ma t/m vr).
- Stefan: "Deze pagina is tot nu toe geweldig" – ontwerp aanhouden.

## 5. Scherm: Mijn week (telefoon, medewerker)

- Alleen bekijken: welke klussen deze week, met uren en leverdatum.
- Knop "Start klokken" (naar Uren klokken) en knop naar de tekening/dossier.
- Vrije dagen en feestdagen zichtbaar.
- Plannen gebeurt niet op de telefoon (te klein scherm).

## 6. Rechten

- Stefan: alles.
- Iwan (ingelogd op de werkplaats-pc): opdrachten aanmaken, planning en verdeling beheren. GEEN toegang tot facturen en boekhouding.
- Medewerkers: alleen Mijn week en Uren klokken.

## 7. Later / Could

- Koppeling met de verlofapp: goedgekeurd verlof zet de capaciteit van die dag automatisch op 0 (of halve dag). Bij voorkeur de verlofapp als onderdeel van de HMW app.

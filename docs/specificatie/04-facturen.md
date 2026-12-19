# 04 Facturen – specificatie versie 1

HMW app · versie 1 · 18-12-2026
Ontwerp: HMW app – concept, schermen "Verkoopfacturen" en "Inkoopfacturen".
Boekhouding: Informer (nog te bevestigen met Tim). De app is leidend voor offertes, opdrachten en verkoopfacturen. Informer is leidend voor de boekhouding, de bank en de btw.

## Verkoopfacturen

### Maken
- Vanuit een opdracht (zie 03): vaste prijs, nacalculatie of in delen.
- Ook een **losse factuur** zonder opdracht, voor een dienst of doorbelasting.
- **Creditfactuur** maken vanuit een bestaande factuur, geheel of gedeeltelijk.
- Alleen **Stefan** maakt en verstuurt facturen. Iwan kan een opdracht **gereed melden**. Die verschijnt dan op de homepagina van Stefan bij "Klaar om te factureren".

### Gegevens
- Factuurnummer loopt door vanaf het laatste Gripp-nummer (26xxx).
- Betalingstermijn: standaard 30 dagen. Je kunt die per klant instellen (bijv. CDS 60 dagen) en per factuur aanpassen.
- Regels nemen het grootboek en de btw over van het product (zie Grootboeken). Groepen en de omschrijving gaan mee van de opdracht.
- PDF in de huisstijl, gelijk aan het Gripp-sjabloon, met de Metaalunievoorwaarden als achterkant.
- Versturen per mail vanuit de app, met de handtekening. De PDF wordt bewaard.

### Naar Informer
- Bij versturen wordt de factuur direct in Informer geboekt, met de PDF.
- Elke ochtend en middag haalt de app de **betaalstatus** op uit Informer. Informer is gekoppeld met de bank (Rabobank).
- Kolom "Inf." in de lijst: ✓ geboekt, of ⚠ fout (dan zie je wat er misging).

### Herinneringen
- Na de bank-sync toont de app de facturen die over de vervaldatum zijn: tabblad **Te laat** en op de homepagina.
- Een herinnering gaat **nooit automatisch** de deur uit. Stefan kiest per factuur "Herinnering sturen". Die gaat dan per mail met de factuur als bijlage, uit een standaardtekst.

## Inkoopfacturen

### Binnenkomst
- Mails op **info@** en **facturen@** en foto's van bonnetjes worden door Claude verwerkt, zoals nu: leverancier, factuurnummer, datum, bedragen, btw, grootboek per regel en de PDF of foto als **bijlage**.
- Ze komen in de app als **Te controleren**. Stefan keurt ze goed en daarna gaan ze naar Informer.
- Inkoopfacturen worden **niet** aan opdrachten gekoppeld. Dat doet Stefan nu ook niet.

### Betalen
- Tim maakt meestal een SEPA-bestand. Stefan moet dat ook zelf kunnen doen:
  - Open inkoopfacturen aanvinken → **SEPA-betaalbestand maken** (pain.001) → uploaden bij de Rabobank.
  - Hiervoor is het IBAN per leverancier nodig. Dat wordt overgenomen uit Gripp.
- **Uitgezocht:** Informer kan dit zelf met de Premium Rabobank-koppeling: inkoopfactuur direct betalen via de Rabo-app, of een betaalbatch downloaden en uploaden. De app gebruikt dus Informer hiervoor; geen eigen SEPA-bestand nodig.
- Betaalstatus komt terug uit Informer (bank-sync).

## Grootboeken
- Alle grootboekrekeningen die in 2026 gebruikt zijn worden overgenomen uit Gripp, met nummer en naam zoals in Informer/AccountView.
- Elk product heeft een omzetrekening en een inkooprekening, en een btw-tarief. Overgenomen van de 44 producten die in 2026 gebruikt zijn.
- Verkoopregels: vrijwel altijd 80000 Omzet geproduceerde goederen.
- Inkoopregels: grootboek per regel, door Claude voorgesteld, door Stefan te wijzigen.
- Uitzonderingen zoals aanbetalingen (82000) en rekenverschillen (82099) blijven mogelijk.

## Niet in versie 1
- Automatisch herinneringen sturen.
- Inkoop koppelen aan opdrachten.
- E-facturatie (Peppol), pas verplicht vanaf 2030.

## Uitgezocht / navragen
- Tim is akkoord met Informer (18-12-2026).
- Informer exporteert een XAF-auditfile. Navragen bij Tim: leest AccountView die in, en is het XAF 4.0 (verplicht vanaf 1-1-2027)? Testen in de proefperiode.
- SEPA/betaalbatch: kan in Informer (Premium Rabobank-koppeling).
- 12300 Vooruitbetaalde facturen: wordt consequent gebruikt voor alles wat vooraf wordt gefactureerd (huur een maand vooruit, verzekeringen, abonnementen, licenties). Lijkt bewust zo, overnemen.
- Loonheffing juli 2026 staat niet als inkoopfactuur in Gripp. Navragen bij Tim of die via de bank of een memoriaal is geboekt.

## Testen
1. Vijf Gripp-facturen van december opnieuw maken in de app. Bedragen, btw en grootboeken zijn gelijk.
2. Creditfactuur op een van die vijf: komt correct in Informer.
3. Factuur betaald in de bank → status "Betaald" in de app na de volgende sync.
4. SEPA-bestand van drie inkoopfacturen wordt door de Rabobank geaccepteerd (eerst met een testbedrag).
5. Iwan kan geen factuur maken of versturen.

# Testplan

Dit plan beschrijft wat het team na implementatie moet verifiëren. Gebruik uitsluitend fictieve testgegevens en leg resultaten, datum en eventuele problemen vast.

| Onderdeel | Test | Verwacht resultaat |
| --- | --- | --- |
| Toegang | Bied een opgenomen fictief nummer aan. | De bezoeker krijgt toegang. |
| Toegang | Bied een onbekend fictief nummer aan. | De bezoeker krijgt geen toegang. |
| Invoer | Test lege en ongeldige invoer. | De applicatie weigert de invoer en blijft beschikbaar. |
| Privacy | Controleer database, applicatielogs en meldingen. | Geen identificatienummers in platte tekst of secrets zichtbaar. |
| Health | Controleer `/health` tijdens normale werking en bij een relevante storing. | De respons komt overeen met het afgesproken health-contract. |
| Netwerk | Test toegestane en niet-toegestane verbindingen vanaf geschikte locaties. | Alleen de afgesproken verbindingen werken; beheer van de appserver verloopt via de bastion. |
| TLS | Controleer certificaat en HTTPS-verbinding vanaf het publieke toegangspunt. | De verbinding werkt met een geldig certificaat. |
| Monitoring | Simuleer een storing en controleer de melding. | De storing wordt zichtbaar en een melding bereikt het afgesproken kanaal. |
| Back-up | Maak een back-up en herstel die in een geïsoleerde testomgeving. | De herstelde gegevens zijn bruikbaar en het proces is gedocumenteerd. |
| Herhaalbaarheid | Pas Terraform en Ansible opnieuw toe in de testomgeving. | Onverwachte wijzigingen blijven uit en de configuratie werkt nog. |

Werk per test de concrete stappen en acceptatiecriteria uit zodra de technische keuzes vastliggen.

## Toegangscontrole met fictieve gegevens

### Test 1 — Bekend fictief nummer

**Doel:** controleer dat een bezoeker met een opgenomen fictief nummer toegang krijgt.

**Beginsituatie:** de Safegate-demo is bereikbaar; de database is geïnitialiseerd en bevat de vaste demo-inwoner. De applicatie gebruikt dezelfde HMAC-sleutel als waarmee de referentielijst is opgebouwd. Gebruik uitsluitend fictieve gegevens; zie de [app-handleiding](../app/README.md) voor de installatie en testgegevens.

**Stappen:**

1. Open de aanmeldpagina van Safegate.
2. Kies een beschikbare terminal.
3. Voer het fictieve nummer `99.99.99-001.92` in en verzend het formulier.
4. Controleer of het scherm voor afvalsoort en geschat gewicht verschijnt.

**Verwacht resultaat:** het nummer wordt herkend en de bezoeker krijgt toegang tot de volgende stap. De slagboomopening is een simulatie.

**Status:** nog niet uitgevoerd. Noteer bij uitvoering de datum, testomgeving, het werkelijke resultaat en eventuele afwijkingen, zonder sleutels of andere secrets vast te leggen.

### Test 2 — Onbekend fictief nummer

**Doel:** controleer dat een bezoeker met een niet-opgenomen fictief nummer geen toegang krijgt.

**Beginsituatie:** de Safegate-demo is bereikbaar en gebruikt de geïnitialiseerde fictieve referentielijst en bijbehorende HMAC-sleutel. Het fictieve nummer `99.99.99-002.91` is volgens de [app-handleiding](../app/README.md) het voorbeeld voor geweigerde toegang. Controleer dat dit nummer niet alsnog aan de testdataset is toegevoegd.

**Stappen:**

1. Open de aanmeldpagina van Safegate en kies een beschikbare terminal.
2. Voer `99.99.99-002.91` in en verzend het formulier.
3. Controleer de toegangsbeslissing en of het scherm voor afvalsoort en geschat gewicht niet verschijnt.

**Verwacht resultaat:** de toegang wordt geweigerd en de bezoeker kan niet verder naar de registratie. Volgens de app-handleiding maakt de demo een melding zonder het ingevoerde nummer op te slaan.

**Status:** nog niet uitgevoerd. Noteer bij uitvoering de datum, testomgeving, het werkelijke resultaat en eventuele afwijkingen zonder secrets vast te leggen.

### Test 3 — Lege en ongeldige invoer

**Doel:** controleer dat de applicatie lege en ongeldige invoer weigert zonder toegang te verlenen.

**Beginsituatie:** de Safegate-demo is bereikbaar met de fictieve referentielijst en bijbehorende HMAC-sleutel. Gebruik uitsluitend fictieve gegevens.

**Stappen:**

1. Open de aanmeldpagina en kies een beschikbare terminal.
2. Laat het nummerveld leeg en probeer het formulier te verzenden. Noteer of de browser of de applicatie de invoer tegenhoudt.
3. Voer een ongeldige waarde in, bijvoorbeeld `abc`, en probeer opnieuw te verzenden.
4. Controleer telkens dat een validatiemelding verschijnt of dat de invoer wordt tegengehouden, en dat het scherm voor afvalsoort en geschat gewicht niet verschijnt.
5. Open de aanmeldpagina opnieuw en controleer dat de applicatie beschikbaar blijft.

**Verwacht resultaat:** lege en ongeldige invoer wordt geweigerd, er wordt geen toegang verleend en de applicatie blijft bereikbaar. Dit scenario controleert de zichtbare invoerafhandeling; controle van servervalidatie bij een rechtstreeks verzoek is een afzonderlijke test.

**Status:** nog niet uitgevoerd. Noteer per invoer de datum, testomgeving, het werkelijke resultaat en afwijkingen zonder secrets vast te leggen.

## Netwerkpad en TLS na uitrol

Deze controles zijn gepland en nog niet uitgevoerd. Noteer de gebruikte testlocaties, datum en resultaten; gebruik alleen fictieve gegevens.

- Controleer vanaf een extern netwerk dat HTTPS via de gekozen DNS-naam werkt, het certificaat vertrouwd is en overeenkomt met de naam, en dat HTTP naar HTTPS verwijst. Controleer ook dat HTTP-01-vernieuwing werkt en Nginx het vernieuwde certificaat na reload aanbiedt.
- Controleer via de publieke HTTPS-route de website en `/health`; de bestaande healthcheck bewijst niet dat de database bereikbaar is. Controleer ook redirects, sessiecookies en links op de HTTPS-verbinding.
- Controleer vanaf de bastion dat de appserver op de afgesproken private poort bereikbaar is en dat SSH naar de appserver werkt. Test vanaf een niet-toegestane bron dat directe toegang tot appserver, database en PHP-FPM niet mogelijk is, en dat SSH naar de bastion buiten de toegestane beheeradressen wordt geweigerd.
- Controleer dat vervalbewaking en automatische certificaatvernieuwing zijn ingericht en test de vernieuwingsprocedure zonder echte privésleutels of persoonsgegevens in logs of testverslagen op te nemen.

### Concrete acceptatiecriteria

Leg per controle bronlocatie en publiek bronadres, doel, tijdstip, resultaat en eventuele afwijking vast. Gebruik een toegelaten teamverbinding, een externe verbinding met een ander publiek adres en waar nodig een afzonderlijke testhost in de VPC. Een timeout alleen bewijst geen security-groupblokkade: controleer ook de effectieve regels, routes en hostfirewall en dat de dienst vanaf een toegelaten bron bereikbaar is.

| Controle | Verwacht resultaat |
| --- | --- |
| Controleer DNS en open de gekozen naam extern via HTTPS. | A-record wijst naar de bastion; certificaatketen en hostnaam zijn geldig, TLS 1.2 en 1.3 werken en oudere versies worden geweigerd. |
| Vraag extern HTTP op, inclusief een testbestand onder `/.well-known/acme-challenge/`. | Gewoon HTTP verwijst naar HTTPS; het challengebestand is op poort 80 bereikbaar voor de certificaatcontrole. |
| Test ACME-vernieuwing met de staging- of dry-runfunctie van de gekozen client en controleer de reload en vervalbewaking. | De challenge slaagt; de vernieuwingsprocedure en reload werken en een mislukking of naderend verval wordt zichtbaar. Controleer afzonderlijk dat Nginx na een daadwerkelijke vernieuwing het nieuwe certificaat aanbiedt. |
| Test SSH naar de bastion vanaf een toegestaan en een niet-toegestaan publiek adres. | Alleen het toegestane adres kan een SSH-verbinding opzetten; sleutelauthenticatie is vereist. Werk bij een gewijzigd teamadres de lijst bij en test opnieuw. |
| Test vanaf de bastion SSH en HTTP op de private appserverpoort; test dezelfde poorten vanaf een andere VPC-bron. | Bastion bereikt TCP 22 en 8080; de andere bron niet. Extern is de appserver niet rechtstreeks bereikbaar en heeft hij geen publiek IP. |
| Inspecteer Docker-poortpublicaties en test vanaf bastion en een andere host de database- en PHP-FPM-poorten. | Geen hostpoorten voor database of PHP-FPM; geen rechtstreekse externe toegang. Alleen de benodigde containers communiceren intern. |
| Test via HTTPS de applicatie en `/health`, redirects, cookies en gespoofte forwarded-headers. | De app werkt via de proxy, genereert HTTPS-links en veilige cookies, en accepteert clientinformatie uitsluitend van de vertrouwde proxy. `/health` is geen bewijs van databasebereikbaarheid. |
| Controleer routes en probeer vanaf de appserver een externe HTTPS-verbinding en installatie van een fictief testpakket of image. | Uitgaand verkeer volgt de NAT-gateway; de appserver heeft geen publiek IP en is niet rechtstreeks van internet bereikbaar. Leg ontbrekende afhankelijkheden en benodigde regels vast. |

Deze criteria zijn ontwerpdoelen, geen testresultaten. Test ook na expliciete opdracht de volledige afbraak en heropbouw, controleer resterende betaalde resources en verifieer of fictieve data en sleutels volgens de gekozen procedure kunnen worden hersteld.

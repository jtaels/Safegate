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

### Test 4 — Herstel van de oorspronkelijke HMAC-sleutel

**Doel:** controleer dat de bestaande referentielijst opnieuw werkt na herstel van dezelfde HMAC-sleutel.

**Beginsituatie:** gebruik een afzonderlijke testomgeving met uitsluitend fictieve gegevens. De applicatie en de referentielijst gebruiken dezelfde HMAC-sleutel; een beveiligde kopie van die sleutel is beschikbaar. De exacte opslag- en herstelmethode moet nog worden gekozen. Gebruik nooit de gedeelde of bestaande omgeving voor deze verstoring.

**Stappen:**

1. Controleer met het bekende fictieve nummer `99.99.99-001.92` dat de beginsituatie werkt.
2. Stop de testapplicatie en maak uitsluitend in de testomgeving de gebruikte HMAC-sleutel tijdelijk onbeschikbaar volgens de gekozen opslagmethode.
3. Start de testapplicatie opnieuw en probeer de toegangscontrole uit. Noteer of opstarten mislukt of toegang wordt geweigerd.
4. Herstel dezelfde oorspronkelijke sleutel vanuit de beveiligde kopie en herstart de applicatie indien nodig.
5. Probeer het bekende fictieve nummer opnieuw en noteer het resultaat en eventuele afwijkingen.

**Verwacht resultaat:** zonder beschikbare sleutel wordt geen toegang verleend door gebruik van een lege of vervangende sleutel. Na herstel van dezelfde sleutel wordt het bekende nummer opnieuw herkend zonder de referentielijst opnieuw op te bouwen.

**Status:** nog niet uitgevoerd. Noteer de datum, testomgeving, resultaten en eventuele afwijkingen; neem geen sleutels of andere secrets op in het testverslag. Stem de concrete verstorings- en herstelprocedure af zodra de opslagmethode vastligt.

### Test 5 — Rotatie naar een nieuwe HMAC-sleutel

**Doel:** controleer de overgang naar een nieuwe sleutel en een opnieuw opgebouwde referentielijst.

**Beginsituatie:** werk uitsluitend in een geïsoleerde testomgeving met fictieve gegevens. Een veilig herstelpunt van de oude testdatabase en testconfiguratie, de oude sleutel en een gecontroleerde fictieve bronlijst zijn beschikbaar. De concrete rotatieprocedure is nog uit te werken.

**Stappen:**

1. Controleer met het bekende fictieve nummer dat de oude configuratie werkt.
2. Maak een afzonderlijke nieuwe testsleutel en bouw een nieuwe referentielijst uit de gecontroleerde fictieve bronlijst op volgens de gekozen procedure.
3. Schakel de testapplicatie en de referentielijst samen over naar de nieuwe sleutelversie.
4. Test het bekende nummer en een niet-opgenomen fictief nummer. Controleer dat respectievelijk toegang wordt verleend en geweigerd.
5. Test afzonderlijk de afgesproken terugvalprocedure bij een mislukte omschakeling en controleer de werking na herstel.

**Verwacht resultaat:** na de omschakeling werken de nieuwe sleutel en referentielijst samen; een oude lijst levert met de nieuwe sleutel geen overeenkomst op. De overeengekomen terugval kan de oude testconfiguratie herstellen.

**Status:** nog niet uitgevoerd. Noteer de gebruikte testomgeving, datum en resultaten zonder sleutels of secrets vast te leggen.

### Test 6 — Ontbrekende of verkeerde HMAC-sleutel

**Doel:** controleer dat de applicatie geen onterechte toegang verleent als de sleutel ontbreekt of niet bij de referentielijst hoort.

**Beginsituatie:** werk in een geïsoleerde testomgeving met fictieve gegevens en een veilig herstelpunt. Test de ontbrekende sleutel en een afzonderlijk gegenereerde verkeerde testsleutel onafhankelijk van elkaar. Wijzig geen bestaande omgeving of echte sleutels.

**Stappen:**

1. Controleer eerst dat het bekende fictieve nummer met de juiste sleutel wordt herkend.
2. Maak de sleutel in de testomgeving tijdelijk onbeschikbaar en herstart de applicatie indien nodig. Probeer het bekende nummer en noteer of de applicatie start, een fout geeft of de aanvraag weigert.
3. Herstel de testomgeving. Configureer daarna de verkeerde testsleutel zonder de referentielijst te wijzigen. Herstart indien nodig en probeer hetzelfde nummer opnieuw.
4. Herstel de oorspronkelijke testconfiguratie en bevestig dat het bekende nummer weer herkend wordt.

**Verwacht resultaat:** in beide storingssituaties wordt geen toegang verleend voor het bekende nummer. Foutmeldingen tonen geen sleutel of technische details aan bezoekers. De oorspronkelijke configuratie werkt weer na herstel.

**Status:** nog niet uitgevoerd. Een verkeerde sleutel kan zich gedragen als een onbekend nummer; leg vast wat daadwerkelijk gebeurt zonder testgeheimen te delen.

### Test 7 — Bescherming van gegevens in opslag en logs

**Doel:** controleer of fictieve identificatienummers en geheimen niet onbedoeld in platte tekst worden opgeslagen of gelogd.

**Beginsituatie:** gebruik een geïsoleerde testomgeving met uitsluitend fictieve gegevens en bevoegde toegang tot de relevante database, applicatie-, Nginx- en databaselogs en meldingen. Leg vast welke onderdelen beschikbaar zijn; gebruik geen echte persoonsgegevens of sleutels in het testverslag.

**Stappen:**

1. Voer een bekende, onbekende en ongeldige fictieve invoer uit en noteer tijdstippen en testomgeving.
2. Controleer relevante databasevelden en meldingen op de gebruikte fictieve nummers en secrets. Controleer dat de referentielijst een afgeleide waarde bevat, geen nummer in platte tekst.
3. Inspecteer de relevante applicatie-, Nginx- en databaselogs en bezoekersfoutmeldingen op de gebruikte nummers, formulierinhoud en geheimen.
4. Noteer per onderdeel wat is gecontroleerd en eventuele afwijkingen zonder gevoelige waarden over te nemen.

**Verwacht resultaat:** de gecontroleerde onderdelen tonen geen ingevoerde identificatienummers of secrets in platte tekst. Meldingen en fouten geven geen onnodige gegevens prijs.

**Status:** nog niet uitgevoerd. Deze steekproef bewijst niet dat alle mogelijke logs of foutpaden veilig zijn.

### Test 8 — AWS Parameter Store en toegang vanaf de appserver

**Doel:** onderzoek of de voorgestelde sleutelopslag in het Learner Lab werkt en of de appserver een testparameter met de gekozen rol kan ophalen.

**Beginsituatie:** uitsluitend een afgesproken testaccount en testparameter met een willekeurige testwaarde; controleer eerst labrechten, kosten, netwerkroute en opruimafspraken. De appserver, rol en methode zijn beschikbaar. Parameter Store met SecureString en KMS is een voorstel en nog geen bevestigde implementatie.

**Stappen:**

1. Controleer de bedoelde account, regio en toegestane werkwijze. Maak na de daarvoor nodige opdracht een afzonderlijke testparameter van het type SecureString aan met een willekeurige testwaarde.
2. Controleer met een bevoegde testidentiteit of de parameter met ontsleuteling kan worden opgehaald zonder de waarde in terminaluitvoer, logs of het testverslag te tonen.
3. Controleer vanaf de daadwerkelijke appserver met de gekozen rol of dezelfde parameter bereikbaar en ontsleutelbaar is. Leg de gebruikte netwerkroute en de uitkomst vast; controleer bij fouten DNS, HTTPS, IAM- en KMS-rechten.
4. Controleer waar mogelijk met een niet-toegestane identiteit dat toegang wordt geweigerd. Documenteer eventuele brede labrechten als beperking.
5. Verwijder uitsluitend de afgesproken testparameter volgens de opruimafspraak en controleer dat geen ongewenste testresources achterblijven.

**Verwacht resultaat:** bevoegde toegang en ontsleuteling werken vanaf de appserver; niet-toegestane toegang wordt geweigerd waar dit afzonderlijk kan worden getest. Geen testwaarde verschijnt in logs of verslag.

**Status:** nog niet uitgevoerd. Een geslaagde IAM-simulatie of alleen een succesvolle netwerkverbinding bewijst deze volledige werking niet.

## Netwerkpad en TLS na uitrol

Deze controles zijn gepland en zijn nog niet volledig uitgevoerd. SSH naar de appserver via de bastion is eenmaal gelukt; de overige voorwaarden en negatieve toegangstests zijn daarmee niet bewezen. Noteer bij volgende controles de gebruikte testlocaties, datum en resultaten; gebruik alleen fictieve gegevens.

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

Deze criteria zijn ontwerpdoelen. De tijdelijke Terraform-voorbeeldinstelling staat SSH vanaf alle IPv4-adressen toe; de negatieve SSH-brontest hierboven geldt pas nadat de toegang is beperkt. Terraform meldde op 16 december 2026 een geslaagde afbraak van 16 resources; de uitvoerder controleerde daarna in AWS dat de omgeving leeg was. Test ook na expliciete opdracht de heropbouw en verifieer of fictieve data en sleutels volgens de gekozen procedure kunnen worden hersteld.

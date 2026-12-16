# Architectuur

## Beoogde opzet

```text
Bezoeker -- HTTPS :443 --> Bastion: Nginx reverse proxy
                               |
                               | HTTP :8080 via privénetwerk
                               v
                         Appserver: Nginx -- FastCGI --> PHP-FPM --> database

Beheerder -- SSH :22 --> Bastion -- SSH :22 --> Appserver
```

De beoogde infrastructuur bestaat uit een publiek subnet met een bastion-server en een afgeschermd subnet met de app- en dataserver. Docker Compose moet de applicatie en database op de appserver draaien. De AWS-infrastructuur is op 16 december 2026 afgebroken en opnieuw opgebouwd; Docker en Compose zijn op de appserver geïnstalleerd. De onderstaande proxy- en TLS-configuratie en de applicatie-uitrol op AWS zijn nog niet geïmplementeerd.

## Netwerkpad en TLS-keuze

De bastion krijgt naast zijn beheerfunctie een Nginx-reverse-proxy in een Docker-container. Een DNS-naam verwijst naar het publieke IPv4-adres van de bastion. Het publieke subnet heeft een route naar een internetgateway; de appserver heeft uitsluitend een privéadres en wordt via de lokale VPC-route bereikt. Nginx beëindigt TLS en stuurt aanvragen, inclusief `/health`, door naar de Nginx-webserver op de appserver. Die bestaande webserver bedient statische bestanden en geeft PHP-aanvragen via FastCGI door aan PHP-FPM; hij is dus geen HTTP-reverse-proxy naar de PHP-container. De applicatie gebruikt de database via het interne Docker-netwerk. IPv6 is voor dit ontwerp niet voorzien: publiceer geen AAAA-record en schakel geen publieke IPv6-route in zonder overeenkomstige toegangsregels en tests.

Voor de demonstratie kiezen we een publiek vertrouwd certificaat van Let's Encrypt, mits een geschikte domeinnaam, bereikbare DNS en de labomgeving beschikbaar zijn. Het team kiest een domein waarvan het de DNS beheert en laat een A-record naar het publieke bastionadres verwijzen; controleer het record opnieuw wanneer dat adres verandert. Nginx luistert publiek op TCP 443. TCP 80 dient voor de [HTTP-01-certificaatcontrole](https://letsencrypt.org/docs/challenge-types/) en stuurt overig HTTP-verkeer door naar HTTPS. Een ACME-client op de bastion moet challengebestanden en certificaten via afgeschermde volumes met Nginx delen; de precieze client en inrichting zijn nog te kiezen. Plan automatische vernieuwing, controleer de configuratie en herlaad Nginx na succesvolle vernieuwing; bewaak certificaatverval en mislukte vernieuwingen. Certificaten en privésleutels blijven buiten Git en de privésleutel is alleen toegankelijk voor bevoegde beheerders en de benodigde dienst. Sta TLS 1.2 en 1.3 toe en schakel oudere protocollen uit; controleer de uiteindelijke instellingen bij implementatie.

Voor deze labdemo kiezen we HTTP tussen de bastion en appserver op TCP 8080 over het private VPC-netwerk. Dit versleutelt die verbinding niet: netwerkafscherming vervangt geen transportversleuteling. Gebruik uitsluitend fictieve gegevens; voor echte persoonsgegevens is TLS ook op dit traject en een herbeoordeling van het ontwerp nodig. De appserver krijgt geen publiek IP-adres en de database en PHP-FPM krijgen geen publieke poorten.

Beoogde toegangsregels, telkens met antwoordverkeer volgens de stateful security groups:

| Doel | Bron | Toegestaan |
| --- | --- | --- |
| Bastion | Internet | TCP 80 en 443 voor HTTP-01, redirect en HTTPS |
| Bastion | Publieke IP-adressen van teamleden, afzonderlijk als IPv4 /32 | TCP 22 voor SSH; pas de lijst aan bij een gewijzigd adres |
| Appserver | Security group van de bastion | TCP 22 voor beheer en TCP 8080 voor de proxy |
| Database en PHP-FPM | Benodigde containers op de appserver | Alleen intern Docker-verkeer; geen hostpoort publiceren |

Voor een tijdelijke labtest laat de Terraform-voorbeeldconfiguratie SSH naar de bastion vanaf alle IPv4-adressen toe. Dit wijkt af van het bovenstaande doel en maakt verbindingspogingen vanaf het hele IPv4-internet mogelijk. Beperk de toegang na de test opnieuw tot de beheeradressen.

Gebruik aparte security groups voor bastion en appserver, zonder andere ruimere gekoppelde groepen. Uitgaand mag de bastion TCP 22 en 8080 naar de appservergroep starten en TCP 443 naar internet voor ACME, installatie en updates; TCP 80 uitgaand is alleen nodig als gekozen pakketbronnen dat vereisen. De appserver krijgt uitgaande regels voor de daadwerkelijk benodigde pakket- en imagebronnen via de NAT-gateway, bijvoorbeeld TCP 443; controleer of TCP 80 of andere poorten nodig zijn. Antwoordverkeer is door de stateful security groups toegestaan; voeg geen algemene inkomende antwoordregels toe. AWS staat filtering van AmazonProvidedDNS niet toe met security groups ([AWS-documentatie](https://docs.aws.amazon.com/vpc/latest/userguide/security-group-rules.html)); eventuele andere DNS-resolvers vereisen expliciete UDP/TCP 53-regels. Een security group beperkt IP-adressen en poorten, geen domeinnamen. Controleer daarnaast hostfirewall, Docker-publicatie en eventuele netwerk-ACL's; ACL's zijn stateless en moeten ook antwoordverkeer toelaten.

De bastion combineert publieke webtoegang en beheer: beperk de geïnstalleerde diensten en beheerrechten en houd rekening met de grotere impact bij compromittering. Gebruik persoonlijke SSH-sleutels, controleer hostsleutels en beheer de appserver via SSH ProxyJump; de private sleutel blijft op de beheercomputer en agent forwarding is niet nodig. De appserver moet zijn webpoort op een private interface publiceren, beperkt tot de bastion; de huidige Compose-binding op `127.0.0.1:8080` is daarvoor niet geschikt en mag niet zonder aangepaste netwerkregels publiek worden gemaakt.

### Installatie en updates van de appserver

Voor de demo is een NAT-gateway in het publieke subnet voorzien, met een standaardroute vanuit het private subnet. Zo kan de appserver packages en images ophalen zonder publiek IP-adres of ongevraagde inkomende internetverbindingen. De gateway vereist een publiek IPv4-adres en brengt [uur- en verwerkingskosten](https://docs.aws.amazon.com/vpc/latest/userguide/nat-gateway-pricing.html) mee; ook publieke IPv4-adressen en dataverkeer kunnen kosten veroorzaken. Vergelijk de prijzen en labrechten vóór uitrol. Er is nog geen kostenraming of labvalidatie uitgevoerd.

De bedoeling is de hele testomgeving na een les gecontroleerd af te breken en later reproduceerbaar op te bouwen. Terraform beheert netwerk, NAT-gateway, publieke adressen en servers; Ansible moet de configuratie en applicatie opnieuw installeren. Een afbraak en heropbouw zijn uitgevoerd en Docker is met Ansible ingericht; applicatie-uitrol en gegevensherstel zijn nog niet getest. Bewaar Terraform-state veilig per labaccount en buiten de tijdelijke omgeving. Bepaal vóór afbraak of fictieve data opnieuw worden gegenereerd of veilig worden geback-upt, en hoe bijbehorende sleutels worden bewaard. Na heropbouw kunnen publieke IP-adressen en SSH-hostsleutels veranderen; werk DNS, inventaris en hostsleutelcontrole veilig bij. Automatiseer afbraak pas na een beoordeeld plan en een geteste herstelprocedure.

Bij implementatie moet Nginx de oorspronkelijke host, clientinformatie en HTTPS-status correct doorgeven. Configureer Laravel om proxyheaders uitsluitend van de vertrouwde bastion te accepteren, en controleer HTTPS-links, redirects, sessiecookies en clientadressen. Vertrouw geen willekeurige door bezoekers aangeleverde forwarded-headers. Laat toegangs- en foutlogs geen identificatienummers of secrets bevatten. De lokale Compose-configuratie gebruikt voorlopig uitsluitend HTTP op localhost en implementeert dit AWS-pad niet.

## Nog te beslissen

- Concrete domeinnaam, publiek adres en beschikbaarheid van Let's Encrypt en automatische vernieuwing binnen het AWS Lab.
- Definitieve subnetindeling, toegestane beheeradressen en de details van automatische heropbouw.
- Database voor de uitrol, beheer van de referentielijst en de betekenis van `/register`. De applicatiebasis gebruikt PHP en Laravel.
- Veilige sleutelopslag, rotatie van de pepper en verwerking van een gewijzigde referentielijst.
- Back-uplocatie, versleuteling, bewaartermijn, hersteldoelen en testfrequentie.
- Monitoringtool, meldingskanaal en wie meldingen opvolgt.

## Beoogde inwonersgegevens

De demo gebruikt een inwonerslijst met 1.000 fictieve inwoners van de verzonnen gemeente Fictiegem. We voorzien afzonderlijke velden voor voornaam en achternaam en één veld voor het adres. Het uitgangspunt is deze velden versleuteld te bewaren en een HMAC-fingerprint van het fictieve rijksregisternummer op te slaan voor de toegangscontrole. De terminal simuleert voorlopig het uitlezen van een identiteitskaart door handmatige invoer; een kaartlezer is nog niet geïmplementeerd.

Bij de toegangscontrole wordt het ingevoerde nummer met dezelfde HMAC-sleutel verwerkt en wordt de fingerprint opgezocht. Naam en adres hoeven daarvoor niet te worden ontsleuteld. Een fingerprint voor het adres is niet voorzien zolang zoeken op adres geen vereiste is. De Laravel-demo bevat deze gegevensstructuur, fictieve inwoners en een handmatig invoerformulier. De bezoeker kiest een gesimuleerde terminal, gekoppeld aan een slagboom; na toelating kiest die op een touchscreenvriendelijk scherm één afvalsoort en een geschat gewicht. Een afgerond bezoek bewaart inwoner-ID, terminalcode, afvalsoort, gewicht en tijdstip en simuleert het openen van de slagboom. Bij onbekende of ongeldige invoer wordt een melding met terminalcode maar zonder nummer opgeslagen voor een medewerkerpaneel met persoonlijke accounts; alleen administrators kunnen via het paneel accounts aanmaken. De bezoeker blijft dan onbekend. De terminalkeuze is nog niet gekoppeld aan of beveiligd per fysiek apparaat. Dit paneel is niet geschikt voor productie en verstuurt geen automatische meldingen. Betalingen, een echte kaartlezer, poort en weegbrug vallen buiten de demo; beveiliging en bewaartermijnen van de bezoekgegevens moeten nog worden uitgewerkt.

## Privacy en beveiliging

Medewerkers kunnen via het paneel een handmatige slagboomopening simuleren. Het tijdstip, de medewerker, terminalcode en slagboomnaam worden geregistreerd. Ook na een afgeronde bezoekregistratie registreert de demo een gesimuleerde opening met een fictieve sluiting tien seconden later. Dit zijn berekende tijdstippen, geen metingen; de simulatie stuurt geen fysieke apparatuur aan. De bewaartermijn voor deze registraties moet nog worden bepaald.

De demo heeft ook een uitgang waar het opnieuw invoeren van het fictieve nummer een open bezoek afsluit en de uitgang simuleert. Administrators kunnen slagbomen fictief openhouden en de automatische modus herstellen. Gedurende openhouden wordt geen automatische sluiting voor nieuwe bewegingen berekend. Identificatie aan de uitgang is gesimuleerd; een echte kaartlezer, betrouwbare slagboomstatus en hardwarebeveiliging zijn niet geïmplementeerd.

Gebruik fictieve identificatienummers voor dit project. Identificatienummers hebben een beperkte zoekruimte: een gewone hash biedt onvoldoende bescherming tegen uitproberen. Werk een ontwerp met een geheime sleutel en bijvoorbeeld HMAC uit, inclusief sleutelbeheer. Ook afgeleide waarden kunnen gevoelig zijn en moeten beschermd worden. Leg de toegangsregels, gegevensstromen en bewaartermijnen vast voordat echte persoonsgegevens worden overwogen.

Gebruik aparte sleutels voor versleuteling en HMAC en bewaar die buiten Git. Voor lokale ontwikkeling kan ieder teamlid eigen sleutels en een eigen database met fictieve seedgegevens gebruiken. Een gedeelde database vereist de bijbehorende sleutels; hoe die voor de AWS-omgeving veilig worden beheerd en hersteld moet nog worden gekozen. Controleer of een AWS-secretsdienst binnen de labbeperkingen beschikbaar is.

Bij verlies van de encryptiesleutel kunnen versleutelde gegevens onleesbaar worden. Een nieuwe HMAC-sleutel vereist dat fingerprints opnieuw worden opgebouwd uit de oorspronkelijke gegevens; die nummers worden voor de toegangscontrole niet opgeslagen. Documenteer daarom sleutelback-up en rotatie naast de databaseback-up.

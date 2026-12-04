# Architectuur

## Beoogde opzet

```text
Bezoeker
   |
   | HTTPS (publiek toegangspunt nog te bepalen)
   v
Nginx (reverse proxy)  --->  Safegate-applicatie  --->  Referentielijst / database
                           |
                           +-- /health en monitoring

Beheerder  -- SSH -->  Bastion  -- SSH -->  App- en dataserver
```

De beoogde infrastructuur bestaat uit een publiek subnet met een bastion-server en een afgeschermd subnet met de app- en dataserver. Docker Compose draait de applicatie en database op de appserver. Nginx wordt de reverse proxy; de exacte plaats, de netwerkpaden en de configuratie moeten nog worden uitgewerkt.

## Nog te beslissen

- Publiek toegangspunt, domeinnaam, TLS-certificaten en verkeer tussen proxy en applicatie.
- AWS-regio, subnetindeling, uitgaande internettoegang en toegestane beheeradressen.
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

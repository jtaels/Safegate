# Architectuur

## Beoogde opzet

```text
Bezoeker
   |
   | HTTPS (publiek toegangspunt nog te bepalen)
   v
Reverse proxy  --->  Safegate-applicatie  --->  Referentielijst / database
                           |
                           +-- /health en monitoring

Beheerder  -- SSH -->  Bastion  -- SSH -->  App- en dataserver
```

De beoogde infrastructuur bestaat uit een publiek subnet met een bastion-server en een afgeschermd subnet met de app- en dataserver. Docker Compose draait de applicatie en database op de appserver. De exacte plaats van de reverse proxy en de netwerkpaden moeten nog worden uitgewerkt.

## Nog te beslissen

- Publiek toegangspunt, domeinnaam, TLS-certificaten en verkeer tussen proxy en applicatie.
- AWS-regio, subnetindeling, uitgaande internettoegang en toegestane beheeradressen.
- Applicatiestack, database, beheer van de referentielijst en de betekenis van `/register`.
- Veilige sleutelopslag, rotatie van de pepper en verwerking van een gewijzigde referentielijst.
- Back-uplocatie, versleuteling, bewaartermijn, hersteldoelen en testfrequentie.
- Monitoringtool, meldingskanaal en wie meldingen opvolgt.

## Privacy en beveiliging

Gebruik fictieve identificatienummers voor dit project. Identificatienummers hebben een beperkte zoekruimte: een gewone hash biedt onvoldoende bescherming tegen uitproberen. Werk een ontwerp met een geheime sleutel en bijvoorbeeld HMAC uit, inclusief sleutelbeheer. Ook afgeleide waarden kunnen gevoelig zijn en moeten beschermd worden. Leg de toegangsregels, gegevensstromen en bewaartermijnen vast voordat echte persoonsgegevens worden overwogen.

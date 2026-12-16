# Ontwerp voor HMAC en sleutelbeheer

Dit document bundelt de uitwerking van [issue #3](https://github.com/jtaels/Safegate/issues/3). Het beschrijft het ontwerp en de resultaten van een eerste controle in het AWS Academy Learner Lab. Openstaande keuzes en tests zijn geen bevestigde implementatie. Gebruik uitsluitend fictieve gegevens.

## 1. Waarom HMAC?

Identificatienummers hebben een beperkte en voorspelbare zoekruimte. Een aanvaller met een database met gewone hashes kan mogelijke nummers hashen en de uitkomsten vergelijken: een woordenboekaanval. HMAC-SHA-256 gebruikt daarnaast een geheime sleutel. Zonder die sleutel kan iemand met alleen de database die vergelijking niet op dezelfde manier uitvoeren. De HMAC-waarden blijven gevoelig: gelijke invoer levert dezelfde waarde op en bij een lek van zowel sleutel als database is uitproberen weer mogelijk.

## 2. Referentielijst en controle

Bij het opbouwen van de referentielijst wordt elk toegestaan fictief nummer gevalideerd en volgens een afgesproken formaat verwerkt. De applicatie berekent met HMAC-SHA-256 en de HMAC-sleutel een fingerprint en bewaart die in de database. Bij een aanvraag wordt het ingevoerde nummer op dezelfde manier verwerkt en met dezelfde sleutel omgezet; een overeenkomst in de referentielijst leidt tot toelating, een ontbrekende overeenkomst tot weigering. Bewaar nummers als tekst zodat voorloopnullen behouden blijven. Het exacte invoerformaat en de normalisatie moeten overeenkomen bij import en controle.

De lokale Laravel-demo bevat een HMAC-implementatie met een aparte `SAFEGATE_HMAC_KEY`; zie de [app-handleiding](../app/README.md). De AWS-opslag en distributie van die sleutel zijn nog niet geïmplementeerd of end-to-end getest. Gebruik een afzonderlijke sleutel voor versleuteling van andere gegevens; bij een gedeelde database horen de bijbehorende sleutels.

## 3. Veilige opslag en toegang

Bewaar de HMAC-sleutel buiten broncode, Git, containerimages en de database. Genereer een sterke willekeurige sleutel en beperk toegang tot de applicatie en bevoegde beheerders. Voor lokale ontwikkeling gebruikt ieder teamlid eigen sleutels en fictieve gegevens, zoals beschreven in de app-handleiding. Voorkom dat secrets in logs of testresultaten verschijnen.

Voor AWS is **Systems Manager Parameter Store met SecureString en KMS** een mogelijke oplossing: de appserver haalt de sleutel via een IAM-rol op. Dit is een voorstel, geen bevestigde uitrol. De appserver moet de AWS-dienst via een geschikte netwerkroute kunnen bereiken. Het ontwerp in [architectuur.md](architectuur.md) en de voorbereide Terraform-configuratie voorzien een standaardroute vanuit het private subnet via een NAT-gateway in het publieke subnet. De appserver heeft geen publiek IP-adres. De infrastructuur en toegang tot Parameter Store zijn nog niet in het lab gevalideerd; controleer na uitrol de netwerkroute, DNS, uitgaand HTTPS, IAM- en KMS-rechten en het ophalen van de parameter vanaf de appserver. Beoordeel vooraf de labrechten en kosten van de NAT-gateway en het verkeer. Een beperkte approl heeft de voorkeur.

### Bevindingen Learner Lab

De volgende alleen-lezencontroles zijn op 9 december 2026 uitgevoerd in één Learner Lab-account in `us-east-1`:

- De huidige labidentiteit kon met `DescribeParameters` de Parameter Store-lijst raadplegen; die was leeg. Dit bevestigt niet dat een parameter kan worden aangemaakt of uitgelezen.
- KMS-sleutels en aliassen konden worden opgelijst. De alias `aws/ssm` had op dat moment geen gekoppelde sleutel-ID. Versleutelen en ontsleutelen zijn niet getest.
- `LabRole` vertrouwt EC2 en is gekoppeld aan `LabInstanceProfile`. IAM-simulaties met resource `*` gaven `allowed` voor `ssm:GetParameter` en `kms:Decrypt`; een aparte simulatie gaf `allowed` voor het doorgeven van `LabRole` door `voclabs`.
- Voor de voorgestelde naam `SafegateAppRole` gaf een simulatie `implicitDeny` voor `iam:CreateRole`, `iam:PutRolePolicy`, `iam:AttachRolePolicy` en `iam:PassRole`. Dit bewijst niet dat iedere andere rolconfiguratie onmogelijk is.
- `LabRole` had zeven gekoppelde policies, waaronder policies voor Systems Manager, EKS en ECR; er waren geen inline policies of permissions boundary zichtbaar. De labidentiteit kreeg een expliciete weigering bij het uitlezen van de drie labpolicies. Het volledige rechtenpakket is daardoor niet vastgesteld; andere beperkingen kunnen gelden.

De rol is niet specifiek voor Safegate en kan meer rechten geven dan nodig. Compromittering van de server of zijn tijdelijke rolgegevens kan daardoor grotere gevolgen hebben. `LabRole` is eventueel een laboplossing voor een demo met fictieve gegevens, met deze beperking vastgelegd; kies waar mogelijk een specifiek beperkte rol. Een IAM-simulatie bewijst geen daadwerkelijke toegang: KMS-sleutelrechten, labbeperkingen en netwerkbereikbaarheid spelen ook mee. Een aanvullende simulatie werd onderbroken door een verbroken CloudShell-verbinding. Er zijn tijdens deze controles geen rollen, sleutels of parameters aangemaakt of gewijzigd.

## 4. Rotatie, verlies en herstel

Een andere HMAC-sleutel levert voor hetzelfde nummer een andere fingerprint op. Spreek daarom een gecontroleerd onderhoudsmoment en een herstelplan af:

1. Genereer een nieuwe willekeurige HMAC-sleutel en bescherm die.
2. Bereken de fingerprints opnieuw uit een gecontroleerde bron met toegestane fictieve nummers.
3. Schakel de applicatie en de referentielijst samen over en controleer dat zij dezelfde sleutelversie gebruiken.
4. Test bekende en onbekende nummers. Bewaar of verwijder de oude sleutel volgens een afgesproken herstel- en bewaartermijn.

Bij verlies kan herstel van **dezelfde** sleutel uit een beveiligde back-up de bestaande fingerprints weer bruikbaar maken. Is dat niet mogelijk, dan moet met een nieuwe sleutel een nieuwe referentielijst worden opgebouwd uit de oorspronkelijke fictieve nummers. De oorspronkelijke nummers zijn niet uit fingerprints terug te halen. Voor de demo is daarom een afzonderlijke gecontroleerde bronlijst of reproduceerbare fictieve dataset nodig; locatie, toegang en back-up moeten nog worden afgesproken.

Bij een vermoedelijk lek geldt de oude sleutel als onveilig. Vervang die, bouw de lijst opnieuw op en onderzoek oorzaak en mogelijke blootstelling. Rotatie maakt eerdere blootstelling van een kopie van sleutel en database niet ongedaan. Herstel van de aparte encryptiesleutel voor versleutelde gegevens vereist een eigen procedure.

## 5. Logs, back-ups en foutmeldingen

- Log geen identificatienummers, HMAC-sleutels, wachtwoorden of volledige formulierinhoud. Leg alleen noodzakelijke gebeurtenissen vast, zoals tijdstip en resultaat. Beperk toegang en bepaal een bewaartermijn; controleer ook applicatie-, Nginx- en databaselogs en meldingen.
- Bewaar back-ups versleuteld en beperk wie ze kan lezen en herstellen. Bescherm de databaseback-up en sleutelback-up afzonderlijk, zodat toegang tot één kopie niet automatisch toegang tot beide geeft. Plaats geen secrets of back-ups in Git. Spreek bewaartermijnen af en test herstel in een geïsoleerde omgeving.
- Toon bezoekers algemene foutmeldingen zonder nummers, geheimen of technische details. Beheerders krijgen voldoende informatie voor onderzoek, zoals een tijdstip en foutcode, zonder de invoer of secrets. Dezelfde afspraak geldt voor monitoringmeldingen.

Dit zijn ontwerpafspraken; controleer bij implementatie of alle betrokken componenten eraan voldoen.

## Openstaande afstemming en tests

- Kies en test de daadwerkelijke sleutelopslag, toegang, back-up en herstel; controleer de mogelijkheden en kosten van het Learner Lab.
- Test het aanmaken en ontsleutelen van een `SecureString` en vervolgens het ophalen vanaf de echte appserver met de gekozen rol en netwerkroute. Controleer of een voldoende beperkte rol beschikbaar is.
- Test met uitsluitend fictieve gegevens: bekende, onbekende, lege en ongeldige invoer; consistente verwerking inclusief voorloopnullen; en controle dat geen nummers of secrets in database, logs en foutmeldingen terechtkomen.
- Test herstel van dezelfde sleutel en afzonderlijk de omschakeling naar een nieuwe sleutel met opnieuw opgebouwde referentielijst. Documenteer het resultaat en herstel bij een mislukte omschakeling.
- Stem bronlijst, bewaartermijnen, toegang, rotatie en herstel af met de applicatie- en back-uptaken en werk het [testplan](testplan.md) bij zodra de keuzes vastliggen.

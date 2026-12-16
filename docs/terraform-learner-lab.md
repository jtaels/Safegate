# Terraform in AWS Academy Learner Lab

Dit document verzamelt voorlopige bevindingen en open vragen voor Safegate. De AWS-labinfrastructuur is eenmaal uitgerold en op 16 december 2026 afgebroken. De actuele status en de afzonderlijke alleen-lezen verbindingstest staan in [de Terraform-handleiding](../terraform/README.md).

Voor dit project gebruiken we het [AWS Academy Learner Lab via de cursusomgeving](https://awsacademy.instructure.com/courses/193767/modules/items/19181616) als sandbox. Deze link kan een cursusaanmelding vereisen. `us-east-1` (Noord-Virginia) is de gekozen hoofdregio; volgens het team is ook `us-east-2` beschikbaar. Controleer de toegestane regio en het beschikbare budget in de eigen labsessie vóór gebruik.

## Aanpak

Terraform beschrijft de beoogde AWS-infrastructuur: een VPC met een publiek en een afgeschermd subnet, security groups en twee EC2-instances. Ansible richt de servers daarna in. Het beoogde netwerkpad en de toegangsregels staan in [architectuur.md](architectuur.md).

Het team heeft aangegeven dat ieder teamlid een eigen Learner Lab-account gebruikt en dat IAM-users aanmaken niet mogelijk is. Terraform hoeft geen IAM-user aan te maken: een teamlid kan werken met de tijdelijke AWS-credentials die het eigen lab beschikbaar stelt, met de rechten en beperkingen van die labsessie. Controleer voor resources die een IAM-rol vereisen of een bestaande labrol daarvoor bruikbaar en toegestaan is; ga daar niet vooraf van uit.

## Tijdelijke toegang

Start het Learner Lab en raadpleeg de instructies onder **AWS Details → AWS CLI**. Gebruik de tijdelijke credentials, inclusief de session token, via de gebruikelijke lokale AWS-configuratie buiten de repository. Zet ze niet in Terraform-code, variabelenbestanden, Git, logs of chat. Vervang ze wanneer ze verlopen en controleer dat de juiste labomgeving en regio geselecteerd zijn voordat je een plan uitvoert. Het vernieuwen van credentials wijzigt op zichzelf de infrastructuur niet.

## Resultaat verbindingstest

Op 13 december 2026 meldde een teamlid een geslaagde alleen-lezen Terraform-verbindingstest in `us-east-1`. De gedeelde uitvoer toonde een afgeschermde account-ID en `visible_vpc_count = 2`. Dit bevestigt dat de gebruikte credentials de accountidentiteit en zichtbare VPC's konden opvragen. Het bevestigt niet zelfstandig welke account is gebruikt of dat het aanmaken van EC2-instances is toegestaan. Accountgegevens en credentials zijn niet opgenomen in deze notitie. De andere teamleden gebruiken elk een eigen account en kunnen de test afzonderlijk uitvoeren.

## Budget en kosten

Het beschikbare labbudget is **$100**. Een bedrag voor deze opstelling is nog niet berekend: dat hangt onder meer af van regio, toegestane instance types, opslag, publieke IPv4-adressen, dataverkeer en gebruiksduur. Controleer ook welke kosten na het stoppen van instances of labsessies blijven doorlopen. Vergelijk de geldende prijzen en het resterende labbudget vóór uitrol.

Het netwerkontwerp voorziet een NAT-gateway voor uitgaande toegang van de private appserver. Het team wil de omgeving na gebruik gecontroleerd afbreken en later opnieuw opbouwen om kosten te beperken. Alleen instances stoppen is daarvoor niet voldoende: opslag, NAT-gateway en publieke IP-adressen kunnen kosten blijven veroorzaken. Controleer na afbraak of deze en andere betaalde resources daadwerkelijk zijn verwijderd; verwijder niets buiten de bedoelde omgeving. Zie [architectuur.md](architectuur.md) voor de voorwaarden voor heropbouw.

## Terraform-state en samenwerking

Terraform bewaart informatie over beheerde resources in een statebestand. Dit bestand kan gevoelige gegevens bevatten en hoort niet in Git. Voor samenwerking onderzoeken we een beveiligde S3-bucket met versiebeheer en state locking, mits de labrechten, beschikbaarheid en kosten dat toelaten. De [S3-backend van Terraform](https://developer.hashicorp.com/terraform/language/backend/s3) ondersteunt locking via een lockbestand en vereist daarvoor specifieke S3-rechten.

Omdat ieder teamlid een eigen labaccount gebruikt, houdt elke omgeving een eigen Terraform-state. Gebruik dezelfde configuratie voor verschillende accounts alleen met afzonderlijke state en controleer steeds welke credentials en account actief zijn. Voor samenwerking aan één omgeving kan één afgesproken uitvoerder tijdelijk de lokale state beheren, met een veilige back-up; een eventuele overdracht vereist een vooraf uitgewerkte veilige procedure en toegestane toegang tot diezelfde account. Teamleden mogen niet gelijktijdig wijzigingen uitvoeren. Verlies of een verouderde kopie van de state kan tot verkeerde plannen leiden.

## Nog te onderzoeken

- Welke regio's, EC2-instance types en images zijn toegestaan en beschikbaar?
- Welke VPC-, subnet-, internetgateway- en security-groupbewerkingen zijn toegestaan? De netwerkfuncties zijn volgens het team grotendeels beschikbaar, maar de exacte rechten zijn nog niet gecontroleerd.
- Zijn S3, versiebeheer en de rechten voor het Terraform-lockbestand beschikbaar binnen het budget en de labregels?
- Hoe lang moet de omgeving beschikbaar zijn? Wat gebeurt er met instances, opslag en gegevens wanneer een sessie stopt of het lab eindigt?
- Wat is de kostenraming voor twee geschikte instances, opslag, één publiek IPv4-adres en de verwachte gebruiksduur?
- Kunnen alle benodigde installatiepakketten en containerimages via de NAT-gateway worden opgehaald en kan de omgeving volledig opnieuw worden ingericht?

## Voorgestelde vervolgstappen

1. Bekijk de actuele README en beperkingenpagina van het eigen Learner Lab en beantwoord de vragen hierboven.
2. Maak een kostenraming met de gekozen regio, resources en looptijd; bespreek die met het team.
3. Kies een veilige state-opslag en spreek af wie wijzigingen uitvoert en beoordeelt.
4. Controleer en beoordeel de eerste configuratie in `terraform/safegate` met `terraform fmt`, `terraform validate` en een `terraform plan` met de juiste labcredentials en state voordat er iets wordt aangemaakt.
5. Voer pas na een expliciete opdracht infrastructuurwijzigingen of acties met mogelijke kosten uit. Volg voor repositorywijzigingen de [branch- en reviewafspraken](werkwijze.md).

## Bronnen

- [AWS Builder Center: werken binnen AWS Academy Learner Lab](https://builder.aws.com/content/32E1EQtdsojEIqMZ4haf7CYBuE/teaching-ai-agent-to-work-inside-aws-academy-learner-lab) — tijdelijke credentials en voorbeelden van labbeperkingen; controleer altijd de eigen labinstructies.
- [HashiCorp: Terraform S3-backend](https://developer.hashicorp.com/terraform/language/backend/s3) — state locking en benodigde S3-rechten.
- [AWS: kosten van NAT-gateways](https://docs.aws.amazon.com/vpc/latest/userguide/nat-gateway-pricing.html) — uur- en dataverwerkingskosten.

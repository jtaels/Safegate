# Terraform in AWS Academy Learner Lab

Dit document verzamelt de voorlopige bevindingen en open vragen voor Safegate. Het is een onderzoeksnotitie: de AWS-infrastructuur is nog niet als Terraform-configuratie uitgewerkt of in het lab getest. Een afzonderlijke alleen-lezen verbindingstest staat in [de Terraform-handleiding](../terraform/README.md).

## Aanpak

Terraform beschrijft de beoogde AWS-infrastructuur: een VPC met een publiek en een afgeschermd subnet, security groups en twee EC2-instances. Ansible richt de servers daarna in. Het beoogde netwerkpad en de toegangsregels staan in [architectuur.md](architectuur.md).

Het team heeft aangegeven dat het lab veel netwerkfuncties toelaat, maar dat IAM-users aanmaken niet mogelijk is. Terraform hoeft geen IAM-user aan te maken: een teamlid kan werken met de tijdelijke AWS-credentials die het lab beschikbaar stelt, met de rechten en beperkingen van die labsessie. Controleer voor resources die een IAM-rol vereisen of een bestaande labrol daarvoor bruikbaar en toegestaan is; ga daar niet vooraf van uit.

## Tijdelijke toegang

Start het Learner Lab en raadpleeg de instructies onder **AWS Details → AWS CLI**. Gebruik de tijdelijke credentials, inclusief de session token, via de gebruikelijke lokale AWS-configuratie buiten de repository. Zet ze niet in Terraform-code, variabelenbestanden, Git, logs of chat. Vervang ze wanneer ze verlopen en controleer dat de juiste labomgeving en regio geselecteerd zijn voordat je een plan uitvoert. Het vernieuwen van credentials wijzigt op zichzelf de infrastructuur niet.

## Budget en kosten

Het beschikbare labbudget is **$50**. Een bedrag voor deze opstelling is nog niet berekend: dat hangt onder meer af van regio, toegestane instance types, opslag, publieke IPv4-adressen, dataverkeer en gebruiksduur. Controleer ook welke kosten na het stoppen van instances of labsessies blijven doorlopen. Vergelijk de geldende prijzen en het resterende labbudget vóór uitrol.

Het netwerkontwerp stelt voor de private appserver voorlopig een gecontroleerde overdracht van installatiebestanden via SSH voor, zonder NAT-gateway. Dat vermijdt de uur- en verwerkingskosten van een NAT-gateway, maar maakt updates arbeidsintensiever en moet nog op haalbaarheid worden getest. Zie [architectuur.md](architectuur.md) voor de alternatieven en hun aandachtspunten.

## Terraform-state en samenwerking

Terraform bewaart informatie over beheerde resources in een statebestand. Dit bestand kan gevoelige gegevens bevatten en hoort niet in Git. Voor samenwerking onderzoeken we een beveiligde S3-bucket met versiebeheer en state locking, mits de labrechten, beschikbaarheid en kosten dat toelaten. De [S3-backend van Terraform](https://developer.hashicorp.com/terraform/language/backend/s3) ondersteunt locking via een lockbestand en vereist daarvoor specifieke S3-rechten.

Als een gedeelde backend niet haalbaar is, kan één afgesproken uitvoerder tijdelijk een lokale state beheren, met een veilige back-up en een afgesproken veilige overdracht. Teamleden mogen dan niet gelijktijdig wijzigingen uitvoeren. Verlies of een verouderde kopie van de state kan tot verkeerde plannen leiden; werk de overdrachtsprocedure uit vóór gebruik. Controleer ook of teamleden dezelfde AWS-account gebruiken: dezelfde state gebruiken voor verschillende accounts is geen geschikte werkwijze.

## Nog te onderzoeken

- Werken alle teamleden in hetzelfde Learner Lab-account of heeft ieder een eigen account?
- Welke regio's, EC2-instance types en images zijn toegestaan en beschikbaar?
- Welke VPC-, subnet-, internetgateway- en security-groupbewerkingen zijn toegestaan? De netwerkfuncties zijn volgens het team grotendeels beschikbaar, maar de exacte rechten zijn nog niet gecontroleerd.
- Zijn S3, versiebeheer en de rechten voor het Terraform-lockbestand beschikbaar binnen het budget en de labregels?
- Hoe lang moet de omgeving beschikbaar zijn? Wat gebeurt er met instances, opslag en gegevens wanneer een sessie stopt of het lab eindigt?
- Wat is de kostenraming voor twee geschikte instances, opslag, één publiek IPv4-adres en de verwachte gebruiksduur?
- Kunnen alle benodigde installatiepakketten en containerimages veilig via SSH op de appserver worden afgeleverd?

## Voorgestelde vervolgstappen

1. Bekijk de actuele README en beperkingenpagina van het eigen Learner Lab en beantwoord de vragen hierboven.
2. Maak een kostenraming met de gekozen regio, resources en looptijd; bespreek die met het team.
3. Kies een veilige state-opslag en spreek af wie wijzigingen uitvoert en beoordeelt.
4. Werk de Terraform-configuratie lokaal uit en controleer haar met `terraform fmt` en `terraform validate` zodra die bestaat. Beoordeel een `terraform plan` met de juiste labcredentials en state voordat er iets wordt aangemaakt.
5. Voer pas na een expliciete opdracht infrastructuurwijzigingen of acties met mogelijke kosten uit. Volg voor repositorywijzigingen de [branch- en reviewafspraken](werkwijze.md).

## Bronnen

- [AWS Builder Center: werken binnen AWS Academy Learner Lab](https://builder.aws.com/content/32E1EQtdsojEIqMZ4haf7CYBuE/teaching-ai-agent-to-work-inside-aws-academy-learner-lab) — tijdelijke credentials en voorbeelden van labbeperkingen; controleer altijd de eigen labinstructies.
- [HashiCorp: Terraform S3-backend](https://developer.hashicorp.com/terraform/language/backend/s3) — state locking en benodigde S3-rechten.
- [AWS: kosten van NAT-gateways](https://docs.aws.amazon.com/vpc/latest/userguide/nat-gateway-pricing.html) — uur- en dataverwerkingskosten.

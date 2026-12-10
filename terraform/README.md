# Terraform

De beoogde infrastructuur voor het AWS Academy Learner Lab omvat een netwerk, security groups en twee EC2-instances. Deze infrastructuur is nog niet als Terraform-configuratie uitgewerkt of uitgerold.

## Alleen-lezen labtest

De configuratie in `lab-test/` controleert of Terraform met tijdelijke labcredentials de accountidentiteit en zichtbare VPC's in een opgegeven regio kan opvragen. Ze maakt geen AWS-resources of IAM-users aan. Een succesvolle test bewijst alleen dat deze leesacties werken, niet dat infrastructuur aanmaken is toegestaan. De test is nog niet met het Learner Lab uitgevoerd.

1. Installeer Terraform en start het Learner Lab. Configureer de tijdelijke credentials, inclusief session token, lokaal buiten de repository volgens de labinstructies. Geef ze nooit door in chat of Terraform-bestanden.
2. Controleer zelf dat de credentials naar de bedoelde labaccount verwijzen en kies een toegestane regio. De account-ID is interne informatie; deel geen ongefilterde uitvoer of state.
3. Voer vanuit de repository uit:

   ```sh
   cd terraform/lab-test
   terraform init
   terraform fmt -check
   terraform validate
   terraform plan -var='aws_region=REGIO'
   ```

   Vervang `REGIO` lokaal door de toegestane regio. `init` downloadt de AWS-provider; `plan` leest gegevens uit AWS en kan een bestaand lokaal statebestand verversen. Bekijk het plan: er mogen geen aan te maken, te wijzigen of te verwijderen resources in staan. `apply` is voor deze test niet nodig.

De test gebruikt standaard lokale state. Bewaar eventuele state, planbestanden en credentials buiten Git; state en plannen kunnen gevoelige informatie bevatten. Terraform maakt een provider-lockbestand aan bij `init`: controleer en bewaar dit in Git zodra de provider is gekozen en geverifieerd. De gedeelde state voor de toekomstige infrastructuur moet nog worden gekozen; gebruik deze test niet als gedeelde backend.

## Aandachtspunten

- Controleer vooraf welke AWS-regio, instance types en permissies het Learner Lab ondersteunt.
- Beperk netwerktoegang tot de noodzakelijke bronnen en poorten. Leg vast hoe publiek verkeer de applicatie bereikt en hoe de private server updates ontvangt.
- Bewaar credentials, echte variabelewaarden en Terraform state niet in Git. State kan gevoelige gegevens bevatten; kies een geschikte, beveiligde opslag en werkwijze voor het team.
- Voeg pas gebruiksinstructies en voorbeeldvariabelen toe zodra de configuratie bestaat. Controleer dan met `terraform fmt`, `terraform validate` en een beoordeeld `terraform plan`.

De voorlopige aanpak, budgetvragen en beperkingen voor het lab staan in [Terraform in AWS Academy Learner Lab](../docs/terraform-learner-lab.md).

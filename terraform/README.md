# Terraform

Hier komt de infrastructuurcode voor het AWS Academy Learner Lab: netwerk, security groups en twee EC2-instances, zoals beschreven in de project-README.

## Aandachtspunten

- Controleer vooraf welke AWS-regio, instance types en permissies het Learner Lab ondersteunt.
- Beperk netwerktoegang tot de noodzakelijke bronnen en poorten. Leg vast hoe publiek verkeer de applicatie bereikt en hoe de private server updates ontvangt.
- Bewaar credentials, echte variabelewaarden en Terraform state niet in Git. State kan gevoelige gegevens bevatten; kies een geschikte, beveiligde opslag en werkwijze voor het team.
- Voeg pas gebruiksinstructies en voorbeeldvariabelen toe zodra de configuratie bestaat. Controleer dan met `terraform fmt`, `terraform validate` en een beoordeeld `terraform plan`.

Er is momenteel nog geen Terraform-configuratie.

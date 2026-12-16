# Terraform

De beoogde infrastructuur voor het AWS Academy Learner Lab omvat een netwerk, NAT-gateway, security groups en twee EC2-instances. De configuratie in `safegate/` is eenmaal in het lab uitgerold. SSH vanaf een beheercomputer naar de appserver via de bastion is getest. Op 16 december 2026 meldde Terraform na afbraak 16 verwijderde resources en was de state leeg. De uitvoerder heeft daarna in AWS gecontroleerd dat de omgeving leeg was. Een volledige heropbouw en applicatie-uitrol zijn nog niet getest.

## Safegate-omgeving voorbereiden

De configuratie in `safegate/` maakt een eigen VPC (`10.42.0.0/16`), publiek subnet (`10.42.1.0/24`), privaat subnet (`10.42.2.0/24`), internetgateway, NAT-gateway met Elastic IP, routetabellen en twee EC2-instances. Beide subnetten liggen in één opgegeven availability zone: dit is een labopstelling zonder redundantie. De bastion krijgt `10.42.1.10` en een automatisch publiek IPv4-adres; de appserver krijgt `10.42.2.10` en geen publiek adres. Controleer vooraf op overlap met bestaande VPC's, VPN- en Docker-netwerken. De NAT-gateway en publieke adressen brengen kosten mee, ook wanneer servers gestopt zijn.

De configuratie gebruikt standaard de bestaande Learner Lab-keypair `vockey` voor beide servers en schrijft geen privésleutel. Download de bijbehorende privésleutel via het Learner Lab, bewaar die veilig buiten Git en controleer dat `vockey` in de gekozen regio bestaat. Een andere bestaande keypair kan via `key_pair_name` worden opgegeven. Kies een AMI en type die de labrechten ondersteunen en onderling compatibel zijn; de AMI moet SSH en de gekozen keypair ondersteunen. De AMI en gebruikersnaam voor SSH moeten ook met de Ansible-collega worden afgestemd. De servers krijgen nog geen Docker, applicatie of proxy; dat wordt later met Ansible ingericht.

### Configureren en plan beoordelen

1. Start het eigen lab en stel tijdelijke credentials in zoals hieronder bij de verbindingstest. Controleer in de AWS-console het accountnummer en het resterende budget. Ieder teamlid heeft een eigen account en een eigen state.
2. Controleer de toegestane availability zone, AMI, instance type, keypair en de actuele kosten van twee instances, twee gp3-volumes, NAT, publieke IPv4-adressen en verwacht verkeer. Een zone met dezelfde naam kan per account verschillen.
3. Maak vanuit de repository een lokaal variabelenbestand en open het:

   ```sh
   cd terraform/safegate
   cp terraform.example.tfvars local.tfvars
   nano local.tfvars
   ```

   Vervang alle placeholders door je eigen waarden. Vul `aws_account_id` met de 12 cijfers uit je labaccount; de provider weigert een andere account. Het voorbeeld laat tijdelijk SSH vanaf alle IPv4-adressen toe; zie hieronder. `local.tfvars` staat in `.gitignore` en mag geen credentials bevatten. De volumes zijn standaard 20 GiB; ze moeten minstens zo groot zijn als de rootschijf van de gekozen AMI.

   **Waar vind je de waarden?**

   - `aws_account_id`: vind het 12-cijferige accountnummer in de AWS-console van je eigen Learner Lab.
   - `ami_id` en `instance_type`: open in de gekozen regio **EC2 → Launch instance** om beschikbare images en types te bekijken. Je hoeft daar geen instance te starten: Terraform maakt de twee servers later aan. Kies een AMI en type die het lab toestaat en die bij elkaar passen. De afgebroken opstelling gebruikte `t3.micro`; controleer of dit nog beschikbaar en passend is. Stem de AMI en SSH-gebruikersnaam af met de Ansible-collega.
   - `admin_ipv4_cidrs`: het voorbeeld gebruikt tijdelijk `["0.0.0.0/0"]` zodat teamleden vanuit verschillende netwerken kunnen verbinden. Hiermee is SSH op de bastion voor het hele IPv4-internet bereikbaar: sleutelauthenticatie blijft nodig, maar iedereen kan verbindingspogingen doen. Beperk dit na de test weer tot de publieke beheeradressen als afzonderlijke `/32`-adressen. Dit zijn de adressen van de internetverbindingen van beheerders, niet die van de EC2-instances.

   Bijvoorbeeld, met twee fictieve adressen:

   ```hcl
   admin_ipv4_cidrs = ["198.51.100.25/32", "203.0.113.10/32"]
   ```

   Vervang deze adressen door je eigen publieke adressen. Gebruik geen privé-adres zoals `192.168.x.x`. Een publiek adres kan veranderen; pas dan `local.tfvars` aan en beoordeel een nieuw Terraform-plan. De wijziging wordt pas actief nadat ze is toegepast. Deel je credentials en accountnummer niet via chat of Git.
4. Initialiseer en controleer de configuratie, en maak een plan:

   ```sh
   terraform init
   terraform fmt -check
   terraform validate
   AWS_PROFILE=safegate-lab terraform plan -var-file=local.tfvars
   ```
 
   Beoordeel de account, regio, resources, netwerkregels en kosten. Een geslaagd plan garandeert geen permissies voor het aanmaken, ook niet als een eerdere uitrol werkte. Sla planbestanden en state niet op in Git en deel geen ongefilterde uitvoer. Terraform gebruikt standaard lokale state: bewaar die veilig buiten de tijdelijke omgeving en maak een veilige back-up. Gebruik nooit dezelfde state voor verschillende accounts. Een gedeelde backend en toegangsprocedure zijn nog niet gekozen.

### Uitrol en gecontroleerde afbraak

Na een beoordeeld plan en expliciete opdracht voor de kosten en AWS-wijzigingen kan de uitvoerder `AWS_PROFILE=safegate-lab terraform apply -var-file=local.tfvars` gebruiken en het plan bevestigen. Controleer daarna de infrastructuur en de beveiliging. De gevoelige outputs kunnen lokaal afzonderlijk worden opgevraagd met `terraform output -raw bastion_public_ip`, `terraform output -raw bastion_private_ip` en `terraform output -raw app_private_ip`; behandel ze als interne informatie. Het publieke IP-adres en SSH-hostsleutels kunnen bij heropbouw veranderen. Controleer nieuwe hostsleutels via een vertrouwd kanaal voordat je verbinding maakt.

### Via Windows met SSH verbinden

Een verbinding via de bastion naar de appserver is door een teamlid getest met SSH ProxyJump. De stappen hieronder zijn bedoeld voor Windows PowerShell; ze zijn nog niet op Windows getest. De voorbeelden gebruiken `ec2-user`, passend bij de gebruikte omgeving; bij een andere AMI kan de gebruikersnaam verschillen.

**Hulp bij instellen:** vanuit de hoofdmap van deze repository kun je in PowerShell `./terraform/ssh-setup-windows.ps1` uitvoeren. Het script vraagt lokaal de adressen, gebruikersnaam en het pad naar een bestaande privésleutel, maakt zo nodig een reservekopie van je SSH-configuratie en voegt de aliassen toe. Het weigert een bestaande Safegate-alias te overschrijven en kan daarna SSH starten. Geef vooraf zelf de sleutel veilige Windows-bestandsrechten en controleer bij verbinding de hostsleutelvingerafdrukken via een vertrouwd kanaal. Het script is nog niet op Windows getest. Als Windows de uitvoering van scripts blokkeert, volg dan de handmatige stappen hieronder; verander de beveiligingsinstellingen niet zomaar.

1. Controleer in PowerShell met `ssh -V` of de OpenSSH-client beschikbaar is. Installeer zo nodig de optionele Windows-functie **OpenSSH Client** via Instellingen. Zorg dat je publieke internetadres voor SSH op de bastion is toegestaan en dat je via een veilig kanaal het huidige publieke bastionadres, het private appserveradres en de hostsleutelvingerafdrukken ontvangt.
2. Bewaar de voor beide servers toegestane privésleutel veilig op je eigen computer, bijvoorbeeld als `C:\Users\JE_GEBRUIKER\.ssh\safegate.pem`. Vraag de beheerder hoe je toegang krijgt; deel de privésleutel niet via chat en zet hem nooit in Git. Beperk de Windows-bestandsrechten zodat alleen jouw account de sleutel kan lezen. Gebruik indien mogelijk persoonlijke sleutels; bespreek de inrichting daarvan met het team.
3. Maak zo nodig de map en open het configuratiebestand in Kladblok:

   ```powershell
   New-Item -ItemType Directory -Force -Path "$env:USERPROFILE\.ssh"
   notepad "$env:USERPROFILE\.ssh\config"
   ```

   Maak het bestand aan als Kladblok daarom vraagt. Voeg onderstaande configuratie toe en vervang de placeholders door de actuele adressen en je Windows-gebruikersnaam. Laat bestaande configuratie staan; kies andere aliasnamen als deze al in gebruik zijn. De appserver heeft volgens de Terraform-configuratie standaard `10.42.2.10`, maar controleer het werkelijke adres.

   ```sshconfig
   Host safegate-bastion
       HostName BASTION_PUBLIEK_IP
       User ec2-user
       IdentityFile C:/Users/JE_GEBRUIKER/.ssh/safegate.pem

   Host safegate-app
       HostName APP_PRIVATE_IP
       User ec2-user
       IdentityFile C:/Users/JE_GEBRUIKER/.ssh/safegate.pem
       ProxyJump safegate-bastion
   ```

   Sla het bestand op als `config` zonder `.txt`-extensie. Gebruik voor elke server het bijbehorende sleutelbestand als de sleutels verschillen.
4. Verbind vanaf PowerShell op je eigen computer:

   ```powershell
   ssh safegate-app
   ```

   Vergelijk bij de eerste verbinding de getoonde vingerafdrukken van beide hosts met de vingerafdrukken die je via een vertrouwd kanaal kreeg voordat je ze accepteert. De privésleutel blijft op je eigen computer. Voor alleen de bastion gebruik je `ssh safegate-bastion`.

Bij `Could not resolve hostname` controleer je de alias en of het bestand echt `~/.ssh/config` heet. Bij een timeout controleer je de adressen en toegestane netwerktoegang; bij `Permission denied (publickey)` controleer je de gebruikersnaam, sleutel en bestandsrechten. Als een hostsleutel onverwacht verandert, verbreek de verbinding en controleer de oorzaak via een vertrouwd kanaal.

Voor afbraak moet de uitvoerder eerst bevestigen welke account en state actief zijn, bepalen welke fictieve data en sleutels bewaard moeten worden en `AWS_PROFILE=safegate-lab terraform plan -destroy -var-file=local.tfvars` beoordelen. Na een expliciete opdracht kan `AWS_PROFILE=safegate-lab terraform destroy -var-file=local.tfvars` worden uitgevoerd en bevestigd. Dit verwijdert de door deze state beheerde infrastructuur en de rootschijven met hun data. Controleer daarna in AWS ook of NAT-gateway, Elastic IP, instances en opslag daadwerkelijk weg zijn en of andere betaalde resources achterblijven; verwijder geen ongerelateerde resources. Bewaar de state veilig. Afbraak is eenmaal uitgevoerd; heropbouw na afbraak, automatische herconfiguratie en restore zijn nog niet getest.

## Alleen-lezen labtest

De configuratie in `lab-test/` controleert of Terraform met tijdelijke labcredentials de accountidentiteit en zichtbare VPC's in een opgegeven regio kan opvragen. Ze maakt geen AWS-resources of IAM-users aan. Een succesvolle test bewijst alleen dat deze leesacties werken, niet dat infrastructuur aanmaken is toegestaan. De eerste test in het Learner Lab is geslaagd; zie de [onderzoeksnotitie](../docs/terraform-learner-lab.md#resultaat-verbindingstest).

### 1. Start het lab en haal tijdelijke credentials op

1. Open het [Learner Lab](https://awsacademy.instructure.com/courses/193767/modules/items/19181616), meld je aan en start het lab. Wacht tot het klaar is.
2. Open **AWS Details → AWS CLI**. Daar staan de tijdelijke `aws_access_key_id`, `aws_secret_access_key` en `aws_session_token`. Laat dit scherm niet zien in een opname en deel deze waarden niet via chat of Git. Dit zijn andere gegevens dan de SSO-URL.
3. Open op je eigen Linux-computer een terminal en maak de AWS-configuratiemap aan:

   ```sh
   mkdir -p ~/.aws
   chmod 700 ~/.aws
   nano ~/.aws/credentials
   ```

4. Voeg in de editor onderaan een eigen profiel toe. Vervang de drie aanduidingen door de overeenkomstige waarden uit **AWS CLI**. Als het profiel al bestaat, vervang dan alleen de waarden in dat profiel; laat andere profielen intact.

   ```ini
   [safegate-lab]
   aws_access_key_id = PLAK_HIER_DE_ACCESS_KEY_ID
   aws_secret_access_key = PLAK_HIER_DE_SECRET_ACCESS_KEY
   aws_session_token = PLAK_HIER_DE_SESSION_TOKEN
   ```

5. Sla in nano op met **Ctrl+O**, bevestig met **Enter** en sluit af met **Ctrl+X**. Beperk vervolgens de toegang tot het bestand:

   ```sh
   chmod 600 ~/.aws/credentials
   ```

Dit bestand staat buiten de repository. De credentials verlopen: vervang alle drie de waarden wanneer het lab nieuwe gegevens geeft. AWS beschrijft het [formaat van het credentialsbestand](https://docs.aws.amazon.com/sdkref/latest/guide/file-format.html). Gebruik geen SSO-URL of wachtwoord als vervanging voor deze drie waarden.

### 2. Voer de verbindingstest uit

Controleer dat Terraform geïnstalleerd is met `terraform version`. Open een **nieuwe terminal**, zodat eerder ingestelde AWS-credentials uit een andere sessie niet onbedoeld voorrang krijgen. Voer uit vanuit de hoofdmap van deze repository:

   ```sh
   cd terraform/lab-test
   terraform init
   terraform fmt -check
   terraform validate
   AWS_PROFILE=safegate-lab terraform plan -var='aws_region=us-east-1'
   ```

`terraform init` downloadt de AWS-provider en heeft internet nodig; `validate` controleert de configuratie lokaal. De laatste opdracht gebruikt het profiel `safegate-lab` en leest gegevens uit `us-east-1`. Een bestaande lokale state kan daarbij worden ververst. Wil je Ohio testen, vervang dan `us-east-1` door `us-east-2`.

### 3. Beoordeel het resultaat

Bij een geslaagde test zie je dat `data.aws_caller_identity.current` en `data.aws_vpcs.visible` zijn gelezen en verschijnt `visible_vpc_count` met het aantal zichtbare VPC's. Dat aantal kan ook `0` zijn. De account-ID wordt als gevoelige output afgeschermd. De melding over gewijzigde **outputs** is normaal; controleer dat er geen resources worden aangemaakt, gewijzigd of verwijderd. Je hoeft geen `terraform apply` uit te voeren.

Een geslaagde test bewijst dat de gebruikte credentials de benodigde leesacties kunnen uitvoeren, maar niet dat dit de bedoelde account is of dat je EC2 mag aanmaken. Controleer de account afzonderlijk in de AWS-console; gebruik bij twijfel nog geen uitrol. Deel geen ongefilterde uitvoer, account-ID, state of credentials.

### Problemen oplossen

- **Geen geldige credentials / expired token:** controleer de drie waarden en haal bij verlopen credentials nieuwe op uit het actieve lab. Controleer dat je `AWS_PROFILE=safegate-lab` bij het `plan`-commando gebruikte.
- **Verkeerde account of profiel:** controleer je profiel lokaal. AWS-omgevingsvariabelen met credentials kunnen voorrang hebben op het profiel; gebruik een schone terminal en controleer ook eventuele alternatieve AWS-configuratie. Zie [AWS over voorrang van instellingen](https://docs.aws.amazon.com/sdkref/latest/guide/environment-variables.html).
- **Access denied:** controleer of het lab actief is en de gekozen regio is toegestaan. De labrol kan de gevraagde leesactie beperken.
- **Provider downloaden mislukt:** controleer je internetverbinding en of de Terraform Registry bereikbaar is; dit zegt op zichzelf niets over de AWS-credentials.

Lukt het niet, deel dan de foutmelding nadat je account-ID's, sleutels, tokens en andere gevoelige gegevens hebt verwijderd.

De test gebruikt standaard lokale state. Bewaar eventuele state, planbestanden en credentials buiten Git; state en plannen kunnen gevoelige informatie bevatten. Terraform maakt een provider-lockbestand aan bij `init`: controleer en bewaar dit in Git zodra de provider is gekozen en geverifieerd. De gedeelde state voor de toekomstige infrastructuur moet nog worden gekozen; gebruik deze test niet als gedeelde backend.

## Voorbereide EC2-test

In `ec2-test/` staat een afzonderlijke Terraform-configuratie voor één tijdelijke EC2-instance en een eigen security group. De machine krijgt geen publiek IP-adres en de security group heeft geen inkomende of uitgaande regels. Ze is bedoeld om het aanmaken en de EC2-status te testen; SSH en installatie van de applicatie zijn hiermee niet ingericht. De versleutelde rootschijf wordt bij beëindiging verwijderd. Dit is geen implementatie van de beoogde Safegate-architectuur.

De test is nog niet in het lab uitgevoerd. Kies eerst in `us-east-1` een bestaand subnet, een compatibele AMI en een instance type dat het lab toestaat. Controleer de labaccount, het beschikbare budget en de kosten van instance en opslag. Voer vervolgens `terraform init` en `terraform plan` uit vanuit `terraform/ec2-test`, met waarden voor de verplichte variabelen `aws_region`, `subnet_id`, `ami_id` en `instance_type`. Beoordeel het plan en voer pas daarna `terraform apply` uit. Bewaar de aparte state buiten Git; gebruik dezelfde state voor het latere verwijderen. Een draaiende instance en opslag kunnen kosten veroorzaken; beëindigen vereist een bewuste opdracht en verwijdert ook de rootschijf.

## Aandachtspunten

- Controleer vooraf welke AWS-regio, instance types en permissies het Learner Lab ondersteunt.
- Beperk netwerktoegang tot de noodzakelijke bronnen en poorten. Leg vast hoe publiek verkeer de applicatie bereikt en hoe de private server updates ontvangt.
- Bewaar credentials, echte variabelewaarden en Terraform state niet in Git. State kan gevoelige gegevens bevatten; kies een geschikte, beveiligde opslag en werkwijze voor het team.
- Voeg pas gebruiksinstructies en voorbeeldvariabelen toe zodra de configuratie bestaat. Controleer dan met `terraform fmt`, `terraform validate` en een beoordeeld `terraform plan`.

De voorlopige aanpak, budgetvragen en beperkingen voor het lab staan in [Terraform in AWS Academy Learner Lab](../docs/terraform-learner-lab.md).

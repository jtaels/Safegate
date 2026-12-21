# Safegate — Lichtgewicht Toegangscontrole voor Recyclageparken

## 1. Wat bouwen we?
**Safegate** is een fictieve, lichtgewicht aanmeld- en toegangscontrolemodule voor gemeentelijke recyclageparken, gebouwd volgens het principe *security & privacy by design*.

- **Functionaliteit:** Een webformulier waar een bezoeker een (fictief) identificatie- of rijksregisternummer invult. Het systeem controleert op basis van gehashte waarden of deze persoon inwoner is van de gemeente en toegang krijgt.
- **Waarom dit project?** Geïnspireerd door recente beveiligingsincidenten in de sector tonen we hoe een dergelijke aanmeldmodule op een veilige manier kan worden opgezet: met HTTPS/TLS, hashing van gevoelige identificatienummers (geen platte tekst), strikte firewallregels, automatische back-ups en 24/7 monitoring.
- **Doelgroep & Business Case (hypothetisch):** Gemeenten en intercommunales die op zoek zijn naar een eenvoudige, veilige check-in oplossing zonder onnodige dataverzameling, aangeboden via een vast maandelijks hosting- en onderhoudsabonnement.

---

## 2. Technische Stack & Infrastructuur
- **Cloud & Architectuur:** AWS Academy Learner Lab met 2 EC2-instances:
  - **Bastion-server** in een publiek subnet (beheerde SSH-/jump-toegang en Nginx reverse proxy/entry point)
  - **App- & Data-server** in een privaat/afgeschermd subnet met Docker Compose (Safegate-applicatiecontainer, databasecontainer en monitoring)
- **Infrastructure as Code (Cloud):** Terraform (voor het aanmaken van VPC/subnets, Security Groups en EC2-instances)
- **Provisioning & Configuratie (Server):** Ansible (voor het inrichten van de servers, Docker, Nginx/HTTPS, containers en back-ups)
- **Containerisatie:** Docker & Docker Compose
- **Applicatie:** PHP met Laravel; beoogde webapplicatie & API (`/register`, `/health`) met een beveiligd afgeleide referentielijst
- **Netwerk & Beveiliging:** Nginx als reverse proxy met HTTPS/TLS, strikte Security Groups / firewallregels, SSH via bastion en HMAC met geheime sleutel voor identificatienummers
- **Monitoring & Back-ups:** Uptime- en resourcemonitoring (CPU, RAM, disk, container-/servicestatus) en geautomatiseerde back-ups

---

## 3. Hoe pakken we het aan? (Werkwijze & Samenwerking)
We werken in een team van 3 studenten Systeem- en Netwerkbeheer volgens Agile/DevOps-principes (Kanban-bord, korte standups en een centrale GitHub-repository).

### Flexibele taakverdeling
We werken niet met vaste, afgeschermde rollen: iedereen pakt taken op vanaf het Kanban-bord en we springen bij elkaar bij waar nodig. Globaal verdelen we het werk over deze domeinen:
- **Applicatie (`/app`):** Bouwen van de lichtgewicht webpagina, API, hashing-logica en `Dockerfile`.
- **Cloud-infra, Netwerk & Serverconfig (`/terraform`, `/ansible`):** Aanmaken van de 2 EC2-servers en netwerk/security groups met Terraform, en inrichten van bastion, reverse proxy (HTTPS) en Docker-containers met Ansible.
- **Monitoring, Back-ups & Documentatie (`/monitoring`, `/docs`):** Inrichten van monitoring en alerting, automatische back-ups + test-restore, en het bijhouden van de documentatie en demo-voorbereiding.

### GitHub-workflow & Reviews
- Niemand pusht rechtstreeks naar `main`; elke wijziging gebeurt op een eigen branch en wordt via een **Pull Request (PR)** samengevoegd.
- Gevoelige bestanden zoals `.tfvars`, `terraform.tfstate`, SSH-keys en secrets/credentials worden niet in Git gezet (via `.gitignore`).
- **Reviews in team:**
  - **Alle wijzigingen** worden vóór het mergen via een pull request door minstens één andere student nagekeken. Bij de applicatie ligt de nadruk op werking, aflevering, configuratie en testresultaten; een diepgaande review van de applicatiecode is geen vereiste. Infrastructuur, beveiliging en documentatie worden inhoudelijk nagekeken.
  - De mini-applicatie onder `/app` wordt als werkende container aangeleverd zodat het hele team die eenvoudig kan testen en uitrollen.

---

## 4. Mappenstructuur van de Repository
```text
├── app/            # Laravel-basis en toekomstige registratiemodule
├── terraform/      # IaC-configuratie voor VPC, subnets, security groups en EC2-servers
├── ansible/        # Playbooks en roles voor bastion, Docker-host en applicatie-uitrol
├── monitoring/     # Configuratie voor uptime-, container- en systeemmonitoring
├── docs/           # Netwerk-/architectuurschema, testplan en presentatiemateriaal
├── .gitignore      # Uitsluiting van o.a. Terraform state, secrets en tijdelijke bestanden
└── README.md       # Projectoverzicht en plan van aanpak
```

De Laravel-demo met fictieve toegangscontrole staat in `app/`. Een lokale Docker Compose-opzet met Nginx, PHP-FPM en MySQL is beschreven in de [app-handleiding](app/README.md). De demo is op 21 december 2026 op AWS uitgerold via `https://safegate.taelsnet.be`; de inrichting en beperkingen staan in de [uitrolhandleiding](deploy/aws/README.md). De AWS-labinfrastructuur is op 16 december 2026 afgebroken en opnieuw opgebouwd; Docker en Compose zijn met Ansible op de appserver geïnstalleerd. Begin bij het [plan van aanpak](docs/plan-van-aanpak.md), [de architectuur](docs/architectuur.md) en het [testplan](docs/testplan.md). Voor samenwerken met AI-assistenten staan de projectinstructies in [AGENTS.md](AGENTS.md) en een praktische uitleg in [AI gebruiken](docs/ai-gebruik.md).

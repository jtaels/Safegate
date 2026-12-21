# AWS-demonstratie

Op 21 december 2026 is de Laravel-demo handmatig uitgerold op het bestaande Learner Lab. `https://safegate.taelsnet.be` verwijst via een DNS-only A-record naar de bastion. Die draait `safegate-proxy` (Nginx) op poorten 80 en 443. HTTP verwijst door naar HTTPS; Let's Encrypt valideert via HTTP-01. De bastion stuurt verkeer via het private netwerk door naar `10.42.2.10:8080`. Op de appserver staan de bestanden in `/opt/safegate` en draait Compose met PHP-FPM, Nginx en MySQL. De database en PHP-FPM publiceren geen hostpoort. De oorspronkelijke testcontainers zijn gestopt en blijven aanwezig.

De aparte configuratie en scripts in deze map beschrijven deze labopstelling. De adressen en domeinnaam zijn hierin specifiek voor deze omgeving. De eerste uitrol is handmatig uitgevoerd. De latere heropbouwscripts zijn lokaal gecontroleerd, maar nog niet volledig van een lege AWS-omgeving uitgevoerd. De appimage gebruikt de verouderde Docker legacy builder omdat de Buildx-plugin ontbreekt. De image bevat ontwikkelafhankelijkheden omdat de fictieve seeder Faker gebruikt. Dit is een demo, geen productie-inrichting.

## Zelf opnieuw opbouwen

Benodigd op de beheercomputer: een bijgewerkte repository, Terraform, Ansible, Python 3, OpenSSH, `tar`, `base64`, `curl` en GnuPG. Gebruik in WSL een eigen SSH-configuratie met de aliassen `safegate-lab` (bastion) en `safegate-app` (appserver, via `ProxyJump safegate-lab`), de juiste gebruiker en privésleutel. Controleer de hostsleutels van beide servers via een vertrouwd kanaal; accepteer geen onbekende sleutel zonder controle. Zorg dat `ssh safegate-lab` en `ssh safegate-app` vanaf dezelfde omgeving werken. Voor Ansible is ook Python 3 op beide servers en sudo-toegang nodig. Een test met Windows `ssh.exe` alleen bewijst niet dat Ansible in WSL toegang heeft.

1. Start het AWS-lab. Volg de [Terraform-handleiding](../../terraform/README.md) voor de toegestane regio, tijdelijke labcredentials, de bestaande beveiligde state en het beoordelen van een plan. Voer een eventuele `apply` alleen bewust uit. Terraform en AWS-resources kunnen kosten veroorzaken. Dit script maakt of verwijdert geen AWS-infrastructuur.
2. Controleer het actuele publieke IPv4-adres van de bastion in AWS. Werk de SSH-alias en het A-record `safegate.taelsnet.be` bij. Laat de Cloudflare-proxy uit (DNS only) en gebruik geen AAAA-record. Het IP in oude Terraform-state kan na een herstart verouderd zijn.
3. Maak vanuit de repository een eigen, niet-gevolgde inventaris: `cp ansible/inventory/safegate.example.ini ansible/inventory/local.ini`. Pas indien nodig de SSH-aliassen aan. Zet geen secrets in de inventaris. Test beide SSH-verbindingen en de hostsleutels vóór de volgende stap.
4. Kies **één** van onderstaande paden. Vervang `PUBLIEK_IP` door het actuele bastionadres. Het script controleert eerst DNS en SSH, installeert Docker met het bestaande Ansible-playbook, bouwt de appimage, start de containers, initialiseert een nieuwe fictieve database en stelt de HTTPS-proxy en certificaatvernieuwing in. Bij een bestaande installatie blijven `.env` en het databasevolume behouden en worden uitsluitend migraties uitgevoerd. Bij een nieuwe installatie worden nieuwe sleutels gegenereerd. Het script weigert om nieuwe sleutels te maken als een databasevolume zonder `.env` bestaat.

   **Nieuwe demo met nieuwe fictieve gegevens:**

   ```bash
   bash deploy/aws/deploy.sh ansible/inventory/local.ini PUBLIEK_IP
   ```

   **Bestaande gegevens uit een versleutelde back-up herstellen:** volg eerst de herstelprocedure hieronder. Een herstel vereist een nieuwe appserver zonder bestaande `.env` of `aws_database`-volume. Het overschrijft een bestaande installatie niet.

5. Controleer `https://safegate.taelsnet.be`, `/health`, de fictieve toegang en indien relevant de medewerkerlogin. Maak bij een nieuwe database interactief een eerste administrator aan zoals hieronder beschreven. Controleer ook `sudo systemctl status safegate-cert-renew.timer` op de bastion en test het certificaat. Een `/health`-antwoord alleen bewijst geen databasewerking.

**Optioneel DNS bijwerken:** `python3 deploy/aws/cloudflare-dns.py ZONE_ID PUBLIEK_IP` vraagt de Cloudflare-token verborgen in de terminal en wijzigt uitsluitend het bestaande DNS-only A-record voor deze naam. Maak vooraf een token met uitsluitend DNS-bewerkingsrechten voor de zone `taelsnet.be`, bewaar die veilig buiten de repository en deel hem niet in chat. De zone-ID staat in het Cloudflare-dashboard. Het script weigert meerdere adresrecords, AAAA/CNAME of een ingeschakelde proxy. Wacht tot DNS bijgewerkt is en voer daarna het uitrolscript uit. Deze API-stap is met mocks getest, nog niet met een echte token.

## Versleutelde back-up en herstel

Maak vóór afbraak een versleutelde back-up op een andere computer of opslaglocatie. Genereer of kies vooraf een GnuPG-sleutel voor de beheerder en controleer de publieke vingerafdruk. Bijvoorbeeld op de beheercomputer:

```bash
gpg --full-generate-key
gpg --list-secret-keys --with-fingerprint
```

Kies tijdens het aanmaken een sleutel die versleuteling ondersteunt en bescherm de privésleutel met een sterke wachtwoordzin. Gebruik de volledige vingerafdruk als `GPG_VINGERAFDRUK` hieronder. Bewaar een herstelbare kopie van de privésleutel en de wachtwoordzin veilig buiten het lab en de repository; zonder die sleutel is de back-up onbruikbaar. Beperk toegang en bewaar een extra kopie op een afzonderlijke veilige locatie. Bepaal de bewaartermijn met het team.

```bash
bash deploy/aws/backup.sh GPG_VINGERAFDRUK /veilig/pad/safegate-backup.gpg
```

De opdracht leest de configuratie en een consistente MySQL-dump via SSH en versleutelt de stream op de beheercomputer. Op de appserver bestaan tijdens de opdracht tijdelijke onversleutelde bestanden; die worden daarna verwijderd. De appserver heeft volgens Terraform een versleutelde rootschijf. Laat de app en configuratie tijdens een back-up niet gelijktijdig beheren of wijzigen. De dump is geen back-up van Terraform-state, DNS, het certificaat of de GPG-privésleutel. Het certificaat wordt bij heropbouw opnieuw aangevraagd; Let’s Encrypt kan uitgifte beperken.

Om te herstellen heb je de bijbehorende GnuPG-privésleutel én wachtwoordzin nodig. Gebruik een nieuwe, lege appserver en kies voor tijdelijke ontsleutelde bestanden op de beheercomputer een **versleutelde** map. De opdracht controleert dat de appserver nog geen `.env` en geen databasevolume heeft, importeert de dump, voert migraties uit en bouwt de website op. Bij een mislukte import kan een gedeeltelijk gevuld volume achterblijven; onderzoek dat eerst en verwijder nooit automatisch de oorspronkelijke gegevens.

```bash
SAFEGATE_SECURE_TMP=/pad/naar/versleutelde/map bash deploy/aws/restore.sh /veilig/pad/safegate-backup.gpg ansible/inventory/local.ini PUBLIEK_IP
```

Maak regelmatig een herstelproef op een **afzonderlijke testserver** met Docker en de appimage `safegate-app:demo`, en controleer na afloop bezoekers- en medewerkersfunctionaliteit. `SAFEGATE_TEST_HOST=ssh-alias-voor-testserver bash deploy/aws/test-restore.sh /veilig/pad/safegate-backup.gpg` zet de back-up tijdelijk in het geheugen van die host en controleert ze met geïsoleerde containers. De test weigert een host met een bestaande `aws-db-1`-container. Voer hem nooit uit op de actieve appserver: een extra MySQL-container kan een kleine labinstance overbelasten. Het volledige herstelpad en deze aangepaste test zijn nog niet op een afzonderlijke host gevalideerd.

## Beheer

Op de appserver staan de sleutels en wachtwoorden in `/opt/safegate/deploy/aws/.env`, met beperkte bestandsrechten en buiten Git. Ze zijn op de server gegenereerd. Het MySQL-volume en deze sleutels horen bij elkaar: overschrijf of roteer ze niet zonder herstel- en migratieplan. Een proefback-up is versleuteld gemaakt en inhoudelijk gecontroleerd; er is nog geen automatische back-upplanning of volledig geteste restore. Vernietiging van de server of het volume kan gegevens en sleutels onherstelbaar verwijderen.

Een eerste administrator is nog niet automatisch aangemaakt. Meld je met vertrouwde SSH-hostsleutels via de bastion aan op de appserver en voer interactief uit:

```bash
cd /opt/safegate/deploy/aws
sudo docker compose --env-file .env exec app php artisan safegate:medewerker-aanmaken --administrator
```

Het commando vraagt zelf naar de accountgegevens en het wachtwoord. Deel wachtwoorden en sleutels niet in chat of Git. Het medewerkerpaneel is bereikbaar op `/medewerker`.

De certificaten staan op de bastion in `/opt/safegate-proxy/letsencrypt`; de private sleutel blijft buiten Git. `safegate-cert-renew.timer` controleert tweemaal per dag of vernieuwing nodig is, met een systemd-service die Certbot via webroot uitvoert en Nginx herlaadt. Het certificaat is zonder e-mailadres aangevraagd; er zijn geen e-mailwaarschuwingen bij verval. Controleer de timer en service met:

```bash
sudo systemctl status safegate-cert-renew.timer
sudo systemctl status safegate-cert-renew.service
```

Opnieuw starten van het lab kan het publieke IP veranderen. Werk dan het A-record en de SSH-configuratie bij en controleer de hostsleutel via een vertrouwd kanaal. Zolang DNS niet naar de bastion verwijst kan HTTP-01-vernieuwing mislukken. Certificaatbewaking, monitoring en waarschuwingen moeten nog worden ingericht.

## Afbakening en netwerk

De appserver publiceert de webpoort alleen op het private adres. De AWS-securitygroup moet verkeer naar die poort beperken tot de bastion; de databank is alleen bereikbaar via het interne Compose-netwerk. De bastion overschrijft de doorgezonden host- en clientheaders. De app-Nginx vertrouwt het clientadres via Docker-bridgeadressen in `172.16.0.0/12` en geeft aan PHP-FPM door dat de publieke verbinding HTTPS gebruikt. Dit is afhankelijk van de netwerkafscherming: verbind geen niet-vertrouwde workloads met dit netwerk en controleer de securitygroups en eventuele aanvullende toegangsregels. Het private traject van bastion naar appserver gebruikt HTTP; gebruik uitsluitend fictieve gegevens.

De startpagina, `/health`, HTTPS, de HTTP-doorverwijzing en de toegangscontrole met de fictieve demo-inwoner zijn extern gecontroleerd. Een gesimuleerde certificaatvernieuwing via webroot is geslaagd. De healthcheck bewijst niet dat alle databasefuncties werken. De app is een demonstratie; monitoring, een volledige heropbouw, herstel op een afzonderlijke host en uitgebreide negatieve netwerkproeven zijn nog niet getest. De demo is niet geschikt voor echte persoonsgegevens.

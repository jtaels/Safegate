# Ansible

Het playbook `docker-playbook.yml` bereidt een testserver voor met Docker en Docker Compose. Op Ubuntu 24.04 gebruikt het de Ubuntu-pakketbronnen. Voor Amazon Linux 2023 op x86_64 installeert het Docker uit de Amazon-pakketbron en Compose v2.40.3 als Docker CLI-plugin vanaf de officiële GitHub-release, gecontroleerd met een vastgelegde SHA-256-checksum. De Compose-versie moet bewust worden bijgewerkt, inclusief checksum. Het start de Docker-dienst en schakelt die in bij het opstarten. Bestaande Docker-installaties zijn nog niet getest.

## Lokaal testen

Benodigd: Ansible op de beheercomputer (bijvoorbeeld Ubuntu in WSL), een bereikbare Ubuntu 24.04-server met Python 3 en SSH, een gebruiker met sudo-rechten en internettoegang op de server voor de pakketten. Controleer de SSH-hostfingerprint via een vertrouwd kanaal voordat je verbinding maakt.

1. Kopieer `inventory/hosts.example.ini` naar `inventory/local.ini` en vul het IP-adres en de SSH-gebruiker van je testserver in. `local.ini` wordt door Git genegeerd. Plaats geen wachtwoorden of private sleutels in de inventaris.
2. Voer vanuit deze `ansible`-map de volgende opdrachten uit:

   ```bash
   ansible all -i inventory/local.ini -m ping --ask-pass
   ansible-playbook -i inventory/local.ini docker-playbook.yml --syntax-check
   ansible-playbook -i inventory/local.ini docker-playbook.yml --ask-pass --ask-become-pass
   ```

   Bij SSH-sleutels kun je `--ask-pass` weglaten. Voor sudo vraagt `--ask-become-pass` om het wachtwoord van de gebruiker op de server. Bewaar wachtwoorden niet in Git.
3. Voer het playbook opnieuw uit. Bij een ongewijzigde server verwacht je `changed=0` en `failed=0`. Op de server kun je controleren met `docker --version`, `docker compose version` en `sudo docker info`. Voor een containerproef downloadt en draait `sudo docker run --rm hello-world` een testimage.

De Python-waarschuwing over automatische detectie verhindert de uitvoering niet. Als het lokale IP-adres verandert, pas dan de lokale inventaris aan.

## AWS en verdere inrichting

Dit playbook is lokaal getest op Ubuntu 24.04. Op 16 december 2026 is het aangepaste playbook op de heropgebouwde AWS-appserver met Amazon Linux 2023 op x86_64 uitgevoerd via SSH ProxyJump; een tweede run gaf `changed=0` en `failed=0`. Docker en Compose antwoordden op hun versiecommando's. Een tijdelijke Nginx-container gaf lokaal op de appserver de standaardpagina via HTTP terug en is daarna verwijderd. De publieke proxy, TLS en applicatie zijn niet getest of uitgerold. `docker` was beschikbaar via DNF; `docker-compose` en `docker-compose-plugin` waren niet beschikbaar in de ingeschakelde pakketbronnen. De appserver heeft uitgaande HTTPS-toegang tot GitHub en de release-download nodig. Back-ups en monitoring zijn nog niet ingericht; zie [de architectuur](../docs/architectuur.md).

Voorbereiding op de beheercomputer:

1. Installeer Ansible op de beheercomputer en stel SSH met ProxyJump in volgens de [Terraform-handleiding](../terraform/README.md#via-windows-met-ssh-verbinden). Gebruik de actuele adressen en een toegestane sleutel; controleer de hostsleutels van beide servers via een vertrouwd kanaal. Vanaf WSL moeten SSH-configuratie, sleutel en Ansible beschikbaar zijn binnen WSL.
2. Controleer met `ssh safegate-app` of de verbinding werkt en voer op de appserver `cat /etc/os-release` en `uname -m` uit. Controleer of Python 3 aanwezig is en of de beheergebruiker sudo kan gebruiken. De Amazon Linux-taken ondersteunen momenteel alleen x86_64.
3. Maak `inventory/local.ini` lokaal aan vanuit het voorbeeld. Als de SSH-alias `safegate-app` op de beheercomputer werkt, kan de inventaris deze alias gebruiken:

   ```ini
   [docker_hosts]
   safegate-app
   ```

   SSH gebruikt dan de gebruikersnaam, sleutel en ProxyJump uit de lokale SSH-configuratie. Bewaar geen privésleutels of wachtwoorden in de inventaris.
4. Controleer vanuit de `ansible`-map de configuratie met `ansible-playbook -i inventory/local.ini docker-playbook.yml --syntax-check` en de verbinding met `ansible docker_hosts -i inventory/local.ini -m ping`. Controleer ook dat de appserver pakketbronnen via NAT kan bereiken. Gebruik indien nodig `--ask-become-pass` als sudo een wachtwoord vereist.
5. Voer na beoordeling `ansible-playbook -i inventory/local.ini docker-playbook.yml` uit en herhaal het. Controleer `failed=0` en bij de tweede run `changed=0`; controleer Docker en Compose zoals bij de lokale test hierboven. Noteer de resultaten en eventuele afwijkingen zonder gevoelige gegevens.

Gebruik voorbeeldbestanden zonder echte adressen of credentials. Beheer secrets buiten Git of versleutel ze met Ansible Vault en bewaar het Vault-wachtwoord apart.

## Tijdelijke publieke HTTP-test

`http-demo.yml` start de standaard Nginx-pagina op de private appserver en een HTTP-reverse-proxy op de bastion. De containers heten `safegate-http-demo-app` en `safegate-http-demo-proxy` en blijven draaien na herstart. Dit is een openbare testpagina zonder TLS, geen Safegate-applicatie. De app luistert op het private adres op poort 8080; de proxy luistert op de bastion op poort 80. De security groups moeten uitsluitend het afgesproken verkeer toelaten.

Het playbook gebruikt inventarisgroepen `app` en `bastion`. Voeg lokaal de werkende SSH-aliassen aan die groepen toe; gebruik niet tegelijkertijd dezelfde server in meerdere groepen die tot dubbele uitvoering leiden. Het private appadres is standaard `10.42.2.10` en kan met `demo_private_ip` worden aangepast. Installeer vooraf Docker op beide servers met `docker-playbook.yml`, en voer daarna vanuit de Ansible-map uit:

```bash
ansible-playbook -i inventory/local.ini http-demo.yml
```

Op 16 december 2026 is de test uitgerold en gaf een externe HTTP-aanvraag naar het publieke bastionadres de Nginx-pagina terug. HTTPS, de Safegate-app en herstel na heropbouw zijn hiermee niet getest. Stop en verwijder de testcontainers op hun respectieve servers met `sudo docker rm -f safegate-http-demo-proxy` op de bastion en `sudo docker rm -f safegate-http-demo-app` op de appserver zodra de test klaar is. De proxyconfiguratie in `/etc/safegate-http-demo` blijft daarbij staan.

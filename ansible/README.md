# Ansible

Het playbook `docker-playbook.yml` bereidt een Ubuntu 24.04-testserver voor met Docker en Docker Compose uit de Ubuntu-pakketbronnen. Het start de Docker-dienst en zorgt dat die bij het opstarten ingeschakeld is. De pakketversies zijn afhankelijk van de geconfigureerde Ubuntu-pakketbronnen. Het playbook is bedoeld voor een nieuwe testserver; bestaande Docker-installaties en andere besturingssystemen zijn niet getest.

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

Dit playbook is lokaal getest op Ubuntu 24.04; de AWS-infrastructuur en een verbinding via de bastion moeten nog worden ingericht en getest. De toekomstige appserver heeft toegang tot pakketbronnen nodig. Controleer de gekozen AMI, rechten, netwerkpaden en pakketversies voordat je het playbook daar gebruikt. Nginx, TLS, applicatie-uitrol, back-ups en monitoring zijn hierin nog niet ingericht; zie [de architectuur](../docs/architectuur.md).

Gebruik voorbeeldbestanden zonder echte adressen of credentials. Beheer secrets buiten Git of versleutel ze met Ansible Vault en bewaar het Vault-wachtwoord apart.

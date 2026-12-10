# Ansible

Hier komen de playbooks en eventuele roles voor de inrichting van de bastion-server en de app- en dataserver, inclusief Docker, Nginx als reverse proxy, back-ups en uitrol. De gekozen plaatsing en het beoogde TLS- en netwerkpad staan in [de architectuur](../docs/architectuur.md); ze zijn nog niet geïmplementeerd.

- Leg de inventarisstructuur en verbindingsmethode vast zodra de servers zijn ingericht; gebruik voorbeeldbestanden zonder echte adressen of credentials.
- Beheer secrets buiten Git of versleutel ze met Ansible Vault; bewaar het Vault-wachtwoord apart.
- Streef naar herhaalbare playbooks en documenteer de volgorde en benodigde variabelen.
- Controleer wijzigingen met een syntaxcheck en test ze in de labomgeving.

Er zijn momenteel nog geen playbooks of inventarisbestanden.

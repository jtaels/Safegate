# Werkwijze

Het team werkt met een Kanban-bord en korte stand-ups. Iedereen kan taken uit de verschillende domeinen opnemen.

## Wijzigingen indienen

1. Maak een branch voor een afgebakende taak.
2. Implementeer de wijziging en voer passende controles uit.
3. Push de eigen branch naar GitHub en open een pull request naar `main`. Beschrijf de wijziging en de uitgevoerde tests.
4. Laat alle wijzigingen door minstens één andere student op GitHub nakijken. Controleer bij de applicatie de werking, aflevering, configuratie en testresultaten; een diepgaande review van de applicatiecode is geen vereiste. Kijk infrastructuur, beveiliging en documentatie inhoudelijk na.
5. Verwerk feedback. Merge pas na goedkeuring door de reviewer en geslaagde relevante controles. Push nooit rechtstreeks naar `main`.

Ook bij pair programming is een review door een andere student vereist. De volledige aanpak staat in [plan-van-aanpak.md](plan-van-aanpak.md).

Controleer vóór het committen of er geen credentials, private sleutels, Terraform state of andere gevoelige gegevens in de wijzigingen staan. `.gitignore` voorkomt niet dat al gevolgde bestanden worden gecommit.

## Controle op secrets

Installeer op elke computer [Gitleaks](https://github.com/gitleaks/gitleaks#installing) en activeer eenmaal per clone vanuit de hoofdmap van de repository de meegeleverde Git-hook:

```sh
git config --local core.hooksPath .githooks
```

Controleer met `gitleaks version` of het programma beschikbaar is. Bij elke push scant de hook de commitgeschiedenis van de te pushen branches en tags. De push stopt bij een mogelijke vondst, een scanfout of als Gitleaks ontbreekt. Dit kan langer duren naarmate de geschiedenis groeit. De instelling vervangt een eerder ingestelde `core.hooksPath`; controleer daarom eerst of je bestaande hooks gebruikt. Hooks worden niet automatisch geïnstalleerd en kunnen worden omzeild: elk teamlid moet dit zelf activeren en de controle niet overslaan.

Ook GitHub Actions voert de controle **Gitleaks** uit bij pushes en pull requests. Die controle draait pas nadat de gegevens GitHub hebben bereikt, dus gebruik de lokale hook vóór het pushen. Een repositorybeheerder moet in de branch protection of ruleset voor `main` de statuscontrole `Gitleaks` verplicht maken; alleen een workflowbestand blokkeert een merge niet. Deze instelling en de workflow zijn nog niet op GitHub gecontroleerd. De [Gitleaks Action](https://github.com/gitleaks/gitleaks-action) vereist volgens de leverancier een licentiesleutel voor repositories van organisaties; persoonlijke accounts hebben die niet nodig.

Bij een melding: deel de gevonden waarde of ongefilterde uitvoer niet. Controleer lokaal of het om een echte sleutel gaat. Verwijder een echte sleutel uit alle betrokken commits vóór de push, zonder werk van anderen te verliezen. Is de sleutel al gepusht of mogelijk gedeeld, trek die dan onmiddellijk in of roteer hem en overleg met het team over veilige opschoning van de Git-geschiedenis. Alleen een latere commit die de sleutel verwijdert is niet voldoende. Onderzoek fout-positieven met een reviewer; schakel de controle niet zomaar uit.

De scanner herkent niet alle geheimen, persoonsgegevens of gevoelige bestanden. Blijf wijzigingen en voorbeelden handmatig nakijken en bewaar credentials, Terraform-state en echte configuratie buiten Git.

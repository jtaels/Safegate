# Plan van aanpak — Safegate

## Wat bouwen we?

Safegate is een fictieve, lichtgewicht toegangs- en bezoekregistratie voor een gemeentelijk recyclagepark. Een bezoeker vult een fictief identificatienummer in; de applicatie controleert of de bezoeker op een referentielijst staat. Na toelating kiest de bezoeker één afvalsoort en een geschat gewicht op een touchscreenvriendelijk scherm. Er zijn geen betalingen. We gebruiken uitsluitend fictieve gegevens.

We bouwen een webapplicatie met een `/register`- en een `/health`-route en verpakken die met Docker. De beoogde omgeving draait in het AWS Academy Learner Lab op twee EC2-servers: een bastion-server in een publiek subnet en een app- en dataserver in een afgeschermd subnet. Terraform beschrijft de cloudinfrastructuur; Ansible richt de servers en applicatie in. Nginx wordt de reverse proxy. We voorzien HTTPS, beperkte netwerktoegang, monitoring en back-ups met een geteste herstelprocedure.

De applicatiebasis gebruikt PHP en Laravel. De gekozen netwerkroute en TLS-aanpak, de nog te kiezen database voor de uitrol, monitoringtool en andere open keuzes staan in [architectuur.md](architectuur.md). Het doel is een werkende demonstratie, geen productiesysteem met echte persoonsgegevens.

## Hoe werken we samen?

Het team bestaat uit drie studenten. We verdelen het werk in afgebakende taken op een Kanban-bord. Per taak neemt één student de uitvoering op zich en kijkt minstens één andere student de wijziging na. De domeinen zijn applicatie, infrastructuur en serverconfiguratie, en monitoring, back-ups en documentatie. Dit zijn geen vaste rollen: we wisselen taken af en helpen elkaar waar nodig.

Voor ingewikkelde of nauw samenhangende onderdelen, zoals netwerkbeveiliging, de integratie van de applicatie of het testen van een restore, kunnen twee studenten samen werken via pair programming. Ook dan gaat de wijziging via een pull request en wordt ze vóór de merge door een andere student nagekeken. We houden korte stand-ups om voortgang, problemen en volgende taken te bespreken.

## GitHub en code review

1. Maak voor een taak een eigen branch vanaf een bijgewerkte `main`.
2. Werk de taak uit, controleer de wijzigingen en voer passende tests uit. Commit op de eigen branch en push die branch naar GitHub.
3. Open een pull request naar `main`. Beschrijf wat is veranderd, hoe het is getest en welke aandachtspunten nog openstaan.
4. Minstens één andere student bekijkt de pull request. Voor de applicatie ligt de nadruk op de werking, aflevering, configuratie en testresultaten; diepgaande review van de applicatiecode is geen vereiste. Voor infrastructuur en documentatie controleert de reviewer de inhoud, werking en beveiliging. Controleer ook dat er geen secrets of echte persoonsgegevens zijn toegevoegd.
5. Verwerk feedback en laat de reviewer de aangepaste wijzigingen opnieuw bekijken wanneer nodig. Pas na goedkeuring en geslaagde relevante controles wordt de pull request naar `main` gemerged.

Niemand pusht rechtstreeks naar `main`. Bij pair programming blijft een review door een andere student vereist; spreek af wie de pull request indient en wie reviewt. Configureer indien mogelijk GitHub branch protection of een ruleset om pull requests en minimaal één goedkeuring af te dwingen; controleer of dit voor de repository beschikbaar is.

## Fasering

| Fase | Werkzaamheden | Resultaat |
| --- | --- | --- |
| 1. Voorbereiding | Taken op het bord plaatsen, eisen en technische keuzes bespreken, netwerk en gegevensstromen uitwerken. | Een gedeeld ontwerp met vastgelegde keuzes en open punten. |
| 2. Basis bouwen | Applicatie en fictieve referentielijst ontwikkelen; Terraform voor netwerk en servers voorbereiden. | Een lokaal testbare applicatie en beoordeelbare infrastructuurcode. |
| 3. Integreren | Servers met Ansible configureren, containers uitrollen en HTTPS en netwerktoegang instellen. | De applicatie is bereikbaar via het afgesproken toegangspunt. |
| 4. Beheren en testen | Monitoring en back-ups inrichten, herstel testen en het testplan uitvoeren. | Gedocumenteerde testresultaten en een gecontroleerde herstelprocedure. |
| 5. Opleveren | Documentatie bijwerken, open problemen bespreken en de demonstratie voorbereiden. | Een uitlegbare demonstratie en actuele repository. |

De fasen mogen overlappen. Het team bepaalt de concrete planning en taakverdeling op basis van de deadline en de beschikbaarheid van het AWS Lab.

## Wanneer is het project klaar?

- Een bezoeker met een opgenomen fictief nummer krijgt toegang; een onbekend nummer niet. Ongeldige invoer wordt afgehandeld.
- De applicatie en `/health`-route zijn bereikbaar volgens het afgesproken ontwerp; de publieke verbinding gebruikt HTTPS.
- De infrastructuur en serverconfiguratie zijn met Terraform en Ansible gedocumenteerd en voor het team reproduceerbaar binnen de mogelijkheden van het lab.
- Toegang en rechten zijn beperkt, gevoelige configuratie staat niet in Git en identificatienummers worden niet in platte tekst opgeslagen of gelogd. Het ontwerp voor de beveiligde vergelijking en het sleutelbeheer is gedocumenteerd.
- Monitoring toont de afgesproken beschikbaarheids- en systeemstatus; een test toont dat een melding aankomt. Een back-up is succesvol hersteld in een testomgeving.
- Het team heeft de relevante onderdelen van het [testplan](testplan.md) uitgevoerd, resultaten en bekende beperkingen vastgelegd en de demonstratie voorbereid.

# Instructies voor AI-assistenten

## Projectcontext

Safegate is een studentenproject voor een fictieve toegangscontrole bij recyclageparken. Lees eerst `README.md` en, wanneer relevant, `docs/architectuur.md`, `docs/testplan.md` en de README van het onderdeel waaraan je werkt. Behandel de beschreven infrastructuur als een doel, niet als bestaande functionaliteit.

## Werkwijze

- Volg de opdracht van de gebruiker en respecteer bestaande wijzigingen. Houd aanpassingen gericht op de gevraagde taak.
- Documenteer nieuwe keuzes en afwijkingen van de beoogde architectuur. Presenteer open keuzes en aannames als zodanig; verzin geen vereisten of resultaten.
- Kies pas een programmeertaal, framework, database of monitoringtool wanneer de opdracht of projectafspraken daarvoor voldoende richting geven. Licht een noodzakelijke aanname toe.
- Werk documentatie en voorbeelden bij wanneer gedrag, configuratie of installatie verandert. Beschrijf alleen commando's en functies die daadwerkelijk bestaan.
- Voer controles uit die passen bij de wijziging en vermeld wat wel en niet is getest. Voeg zinvolle tests toe voor nieuw gedrag of risico's.
- Volg de branch- en reviewafspraken in `docs/werkwijze.md` en `docs/plan-van-aanpak.md`; commit, push of deploy niet op eigen initiatief. Push nooit rechtstreeks naar `main`, ook niet als de gebruiker vraagt om te pushen. Gebruik een eigen branch en een pull request; een andere student moet de wijziging op GitHub goedkeuren vóór de merge. Voor applicatiewijzigingen richt de review zich op werking, aflevering, configuratie en testresultaten; diepgaande codereview is geen vereiste. Een push van de branch is nodig om de review mogelijk te maken.

## Beveiliging en privacy

- Gebruik uitsluitend fictieve identificatienummers en testgegevens. Zet geen persoonsgegevens, credentials, private sleutels of andere secrets in code, logs, voorbeelden of versiebeheer.
- Identificatienummers hebben een beperkte zoekruimte. Gebruik geen gewone hash als afdoende bescherming; werk een ontwerp met een geheime sleutel en bijvoorbeeld HMAC uit. Houd de sleutel buiten de code en documenteer beheer en rotatie.
- Beperk netwerktoegang en rechten tot wat nodig is. Houd rekening met TLS, beheer via de bastion en bescherming van back-ups en Terraform state.
- Voer geen infrastructuurwijzigingen in AWS, destructieve acties of acties met mogelijke kosten uit zonder expliciete opdracht. Maak plannen en wijzigingen eerst lokaal controleerbaar.
- Vraag nooit om secrets in chat of in bestanden die in Git terechtkomen. Gebruik placeholders en wijs op veilige configuratie buiten de repository.

## Per onderdeel

- `app/`: houd invoervalidatie, foutafhandeling, gezondheidscontrole en privacy in het oog.
- `terraform/`: controleer plannen, security groups en gevoelige state; leg AWS Lab-beperkingen vast.
- `ansible/`: maak playbooks herhaalbaar en houd inventaris en secrets gescheiden van voorbeelden.
- `monitoring/`: documenteer controles en meldingen zonder gevoelige gegevens te loggen.
- `docs/`: houd architectuur, testplan en werkwijze in overeenstemming met de daadwerkelijke situatie.

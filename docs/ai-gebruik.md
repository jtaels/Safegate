# AI gebruiken in Safegate

AI-assistenten kunnen helpen met uitleg, code, tests en documentatie. Het team blijft verantwoordelijk voor keuzes, controle en beveiliging van het resultaat.

## Gedeelde context

- `AGENTS.md` bevat de centrale projectinstructies voor AI-assistenten.
- `CLAUDE.md` en `.github/copilot-instructions.md` verwijzen naar die instructies voor respectievelijk Claude en GitHub Copilot.
- Ondersteuning voor instructiebestanden verschilt per hulpmiddel en omgeving. Controleer of jouw assistent het bestand daadwerkelijk gebruikt; voeg zo nodig de inhoud van `AGENTS.md` en relevante documentatie zelf toe aan je gesprek.
- Houd de centrale instructies actueel en vermijd dubbele regels in de verwijzingsbestanden.

## Aan de slag

1. Open de repository in je editor of AI-hulpmiddel en controleer welke bestanden de assistent mag lezen en aanpassen.
2. Geef een concrete taak, het gewenste resultaat en relevante beperkingen. Verwijs naar de toepasselijke README en documentatie.
3. Controleer de voorgestelde wijzigingen, voer passende tests uit en bekijk de Git-diff. Vraag bij onzekerheid een teamgenoot om mee te kijken.
4. Beschrijf in de pull request wat is gewijzigd en hoe het is getest; volg de afspraken in [werkwijze.md](werkwijze.md).

Voorbeeldprompt:

> Lees `AGENTS.md`, `README.md` en `docs/architectuur.md`. Help me een voorstel uitwerken voor de netwerkverbinding tussen de reverse proxy en de appserver. Benoem aannames, benodigde poorten en open keuzes. Pas nog geen AWS-resources aan.

## Veilige omgang met gegevens

Deel geen echte identificatienummers, persoonsgegevens, wachtwoorden, sleutels, AWS-credentials of Terraform state met een AI-hulpmiddel. Gebruik fictieve gegevens en placeholders. Controleer welke gegevens het gekozen hulpmiddel kan verzenden of bewaren en volg de afspraken van je opleiding en team. Controleer AI-voorstellen altijd op beveiliging, juistheid en kosten voordat je ze uitvoert.

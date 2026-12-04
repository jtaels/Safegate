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

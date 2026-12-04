# Monitoring

Hier komt de configuratie voor de beschikbaarheids- en resourcemonitoring van Safegate. De tooling en de plaats waar die draait zijn nog te bepalen.

Beoogde controles:

- Beschikbaarheid van de applicatie en de `/health`-route.
- CPU, geheugen en schijfruimte van de servers.
- Status van containers en benodigde services.
- Meldingen bij storingen, met een afgesproken ontvanger en opvolging.

Documenteer ook hoe monitoring en meldingen worden getest. Neem geen identificatienummers of secrets op in logs en meldingen. Een 24/7-doel vereist een werkende monitoringomgeving en opvolging; dit is nog niet ingericht.

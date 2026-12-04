# Applicatie

Hier komen de broncode, tests en Dockerfile van de Safegate-applicatie. De programmeertaal, het framework en de database zijn nog te kiezen.

## Beoogde werking

- Een bezoeker vult een fictief identificatienummer in en krijgt een toegangsbeslissing.
- De applicatie vergelijkt een veilig afgeleide waarde met een referentielijst; sla geen nummers in platte tekst op en schrijf ze niet naar logs.
- Voorzie de routes `/register` en `/health`; leg hun exacte gedrag en foutcodes vast tijdens de implementatie.
- Bewaar de pepper buiten de broncode en versiebeheer. Een gewone hash is onvoldoende voor identificatienummers met een beperkte zoekruimte; werk het ontwerp uit met een geheime sleutel en een geschikte keyed hash, zoals HMAC.
- Gebruik tijdens ontwikkeling en demonstraties uitsluitend fictieve gegevens.

Documenteer hier na de keuze van de stack hoe je de applicatie lokaal start en test. Er is momenteel nog geen uitvoerbare applicatie.

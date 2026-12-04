# Testplan

Dit plan beschrijft wat het team na implementatie moet verifiëren. Gebruik uitsluitend fictieve testgegevens en leg resultaten, datum en eventuele problemen vast.

| Onderdeel | Test | Verwacht resultaat |
| --- | --- | --- |
| Toegang | Bied een opgenomen fictief nummer aan. | De bezoeker krijgt toegang. |
| Toegang | Bied een onbekend fictief nummer aan. | De bezoeker krijgt geen toegang. |
| Invoer | Test lege en ongeldige invoer. | De applicatie weigert de invoer en blijft beschikbaar. |
| Privacy | Controleer database, applicatielogs en meldingen. | Geen identificatienummers in platte tekst of secrets zichtbaar. |
| Health | Controleer `/health` tijdens normale werking en bij een relevante storing. | De respons komt overeen met het afgesproken health-contract. |
| Netwerk | Test toegestane en niet-toegestane verbindingen vanaf geschikte locaties. | Alleen de afgesproken verbindingen werken; beheer van de appserver verloopt via de bastion. |
| TLS | Controleer certificaat en HTTPS-verbinding vanaf het publieke toegangspunt. | De verbinding werkt met een geldig certificaat. |
| Monitoring | Simuleer een storing en controleer de melding. | De storing wordt zichtbaar en een melding bereikt het afgesproken kanaal. |
| Back-up | Maak een back-up en herstel die in een geïsoleerde testomgeving. | De herstelde gegevens zijn bruikbaar en het proces is gedocumenteerd. |
| Herhaalbaarheid | Pas Terraform en Ansible opnieuw toe in de testomgeving. | Onverwachte wijzigingen blijven uit en de configuratie werkt nog. |

Werk per test de concrete stappen en acceptatiecriteria uit zodra de technische keuzes vastliggen.

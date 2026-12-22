# Applicatie

Deze map bevat een eenvoudige Laravel-demo voor de Safegate-applicatie. De standaardconfiguratie zonder Docker gebruikt lokaal SQLite. De Docker-demo gebruikt PHP-FPM, Nginx en MySQL; de definitieve configuratie voor de uitrol is nog te kiezen.

## Lokale installatie

Benodigd: PHP 8.3 of hoger met de [Laravel-extensies](https://laravel.com/docs/13.x/deployment#server-requirements), Composer, Node.js en npm. Vanuit deze map:

```bash
composer install
cp .env.example .env
php artisan key:generate
# Genereer een aparte HMAC-sleutel en zet die als SAFEGATE_HMAC_KEY in .env:
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open vervolgens `http://localhost:8000`. Voer de standaardtests uit met `php artisan test`. `composer.lock` legt de afhankelijkheden vast; de Composer-platforminstelling houdt bij het kiezen van pakketten rekening met PHP 8.3. Gebruik deze stappen alleen voor een nieuwe lokale ontwikkelomgeving en overschrijf geen bestaande sleutels of gegevens. Deel `.env` en sleutels niet via Git.

De seeder maakt 1.000 fictieve inwoners van de verzonnen gemeente **9999 Fictiegem**, waaronder de vaste demo-inwoner. Namen en straatnamen worden met de Belgische Faker-locale gegenereerd. Het zijn fictieve testgegevens; mogelijke gelijkenissen met bestaande personen zijn toevallig. Gebruik `99.99.99-001.92` voor toegestane toegang en `99.99.99-002.91` voor geweigerde toegang. De nummers gebruiken bewust een onmogelijke datum; het uiterlijk en controlegetal bootsen het formaat na. De demo controleert alleen de invoervorm en de aanwezigheid in de eigen lijst, niet de geldigheid van een echt rijksregisternummer of de identiteit van een persoon. Kies in de demo terminal 1 of 2; elke terminal is gekoppeld aan een slagboom. Na toelating kies je één afvalsoort en vul je een geschat gewicht in kilogram in; daarna wordt het bezoek geregistreerd en verschijnt de gesimuleerde melding dat de slagboom opent en je mag doorrijden. De touchscreenvriendelijke pagina werkt ook met muis en toetsenbord. Er zijn geen betalingen of echte weegbrug. De HMAC-sleutel is vereist vóór het uitvoeren van de seeder en de toegangscontrole; verander bestaande sleutels niet zonder herstel- en migratieplan. Laat de gegenereerde sleutel niet in Git of gedeelde logs terechtkomen.

De seeder kan opnieuw worden uitgevoerd: de vaste demo-inwoner wordt bijgewerkt en bestaande gegenereerde inwoners worden behouden. Eventuele andere inwoners worden niet verwijderd, dus een bestaande database kan meer dan 1.000 inwoners bevatten. Gebruik de seeder uitsluitend voor fictieve demo-omgevingen. Faker is een ontwikkelafhankelijkheid en moet geïnstalleerd zijn om te seeden.

## Automatische applicatietests

De workflow `.github/workflows/app-tests.yml` bouwt de bestaande app-Dockerfile en voert de Laravel-tests uit bij pushes, pull requests en handmatige start. De testcontainer gebruikt geen netwerk en de tests gebruiken SQLite in het geheugen. Een geslaagde run controleert de applicatietests, niet een AWS-deployment of de werking van MySQL. Een beheerder kan de controle `Laravel-tests` na een eerste run als verplichte statuscheck voor `main` instellen.

## Medewerkerpaneel

Op `/medewerker` staan recente registraties en open meldingen, met de gekozen terminal en slagboom. Bij onbekende of ongeldig ingevoerde nummers maakt de demo een melding zonder het nummer op te slaan; de identiteit van die bezoeker is dan onbekend. Een medewerker moet de pagina vernieuwen om nieuwe meldingen te zien; er wordt niemand automatisch gealarmeerd. Een melding kan worden afgehandeld in het paneel. Gebruik hiervoor een apart apparaat of browserprofiel, niet de onbeheerde terminal.

Tijdstippen worden in UTC opgeslagen en in het medewerkerpaneel weergegeven in `Europe/Brussels`, met automatische omschakeling tussen zomer- en wintertijd. Ook bestaande registraties worden zo weergegeven.

In het paneel kunnen aangemelde medewerkers en administrators ook een slagboom kiezen en een handmatige opening simuleren. De app registreert de medewerker, het tijdstip, de terminalcode en de naam van de slagboom. Na een afgeronde bezoekregistratie wordt eveneens een gesimuleerde opening geregistreerd, gekoppeld aan het bezoek. Bij een handmatige opening of een bezoek wordt de sluitingstijd fictief berekend als tien seconden na de opening, tenzij openhouden actief is; de app toont die eerst als voorzien en daarna als gesloten, steeds in de context van een simulatie. Oudere handmatige openingen hebben geen berekende sluitingstijd. Het paneel toont de laatste 20 activiteiten. Er wordt geen fysieke slagboom aangestuurd en er is geen controle of een echte slagboom open of gesloten is.

Een administrator kan bij de ingang of uitgang ook de gesimuleerde stand **openhouden** inschakelen en daarna de automatische modus herstellen. De stand en beide beheeracties worden opgeslagen; zolang openhouden actief is krijgt een nieuwe bezoekregistratie bij die slagboom geen fictieve sluitingstijd. Terugzetten naar automatisch registreert geen daadwerkelijk sluitmoment. De stand blijft actief tot een administrator ze terugzet. Medewerkers kunnen wel een eenmalige opening simuleren maar niet openhouden.

Via `/uitgang` kan een bezoeker met hetzelfde fictieve nummer een open bezoek afsluiten. De uitgang wordt gesimuleerd en de gebeurtenis wordt aan het bezoek gekoppeld. Er zijn geen echte kaartlezers, tickets of betalingen. Per keer wordt het recentste open bezoek afgesloten; bestaande bezoeken van vóór de uitbreiding worden als open beschouwd. Deze benadering is bedoeld voor de demo en bevat nog geen beheer voor vergeten of dubbele open bezoeken.

De weegbrug is fictief: de demo neemt bij de ingang een voertuiggewicht van 1.500 kg en telt daar het handmatig opgegeven afvalgewicht bij op. Bij de uitgang wordt 1.500 kg opgeslagen, ervan uitgaande dat al het opgegeven afval is gelost. Het medewerkerpaneel toont beide waarden en het apart opgegeven afvalgewicht. Bij eerdere bezoeken ontbreken de wegingen. Dit zijn geen metingen en er is geen echte weegbrug gekoppeld.

De terminalkeuze simuleert meerdere apparaten; ze is niet aan een fysiek apparaat gekoppeld of geauthenticeerd. De terminal- en slagboomnamen staan in `config/safegate.php`. Bezoekers kunnen de keuze momenteel zelf wijzigen; bij echte hardware zijn betrouwbare apparaatidentificatie en toegangsbeveiliging nodig. Bestaande registraties van vóór deze uitbreiding hebben geen terminal en worden als onbekend weergegeven. De opgeslagen terminalcode wordt via de huidige configuratie naar een slagboomnaam vertaald; wijzigingen in die koppeling veranderen dus ook de weergegeven naam bij oude registraties.

Maak de eerste administrator via een beveiligde terminal op de applicatieserver:

```bash
php artisan safegate:medewerker-aanmaken --administrator
```

Het commando vraagt interactief naam, e-mailadres en tweemaal een wachtwoord van minimaal 12 tekens. Het wachtwoord wordt gehasht opgeslagen. Het e-mailadres moet uniek zijn. Zonder `--administrator` maakt het commando een medewerker aan. Een aangemelde administrator kan vervolgens via **Gebruiker aanmaken** in het medewerkerpaneel accounts aanmaken en daarbij de rol medewerker of administrator kiezen. Een gewone medewerker kan geen accounts aanmaken; openbare registratie is niet mogelijk. Het vroegere gedeelde wachtwoord uit `.env` wordt niet meer gebruikt. Deel wachtwoorden niet via Git of chat.

Een medewerker kan registraties en meldingen bekijken en meldingen afhandelen. Een administrator kan daarnaast gebruikers aanmaken en de fictieve inwoners bekijken via **Inwoners bekijken**. Dat overzicht toont ID, voornaam, achternaam en adres; het identificatienummer en de fingerprint worden niet getoond. De namen en adressen worden voor het overzicht ontsleuteld, maar blijven versleuteld in de database. Bestaande accounts krijgen bij de migratie standaard de rol medewerker; ken een eerste administrator bewust toe via beveiligd serverbeheer. De sessie verloopt na 30 minuten en het aantal inlogpogingen is beperkt. Dit blijft een demo: wachtwoordwijziging en herstel, intrekking van toegang, audit, veilige toegang en bewaartermijnen moeten nog worden uitgewerkt voor productie. Een administrator stelt momenteel het initiële wachtwoord in; er is nog geen verplichting om het bij de eerste aanmelding te wijzigen.

### Controle met Docker

Vanuit de repositoryroot staat een lokale Docker Compose-omgeving klaar. Maak alleen bij de eerste installatie een eigen configuratie aan:

```bash
cp .env.docker.example .env.docker
```

Vul in `.env.docker` een eigen `APP_KEY`, `SAFEGATE_HMAC_KEY`, `DB_PASSWORD` en `MYSQL_ROOT_PASSWORD` in. Een Laravel-sleutel kun je maken met `openssl rand -base64 32` en de prefix `base64:`; de HMAC-sleutel met `openssl rand -hex 32`. Gebruik voor de twee databasewachtwoorden afzonderlijke willekeurige waarden, bijvoorbeeld elk via `openssl rand -hex 24`. Bescherm het bestand en zet het nooit in Git. Bewaar bestaande sleutels en wachtwoorden: vervang ze niet zomaar voor een bestaande database.

Start vervolgens de containers en maak de tabellen en fictieve inwoners aan:

```bash
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker exec app php artisan migrate --seed
docker compose --env-file .env.docker exec app php artisan safegate:medewerker-aanmaken --administrator
```

Open `http://localhost:8080`. De Docker-database en accounts staan los van de SQLite-versie op poort 8000. De MySQL-gegevens blijven bewaard in een Docker-volume als de containers stoppen. De initialisatievariabelen voor MySQL zijn alleen bij het eerste aanmaken van dat volume van toepassing; wachtwoorden wijzigen in `.env.docker` wijzigt bestaande MySQL-accounts niet automatisch. Voer de seeder alleen uit met fictieve gegevens.

Andere nuttige commando's, vanuit de repositoryroot:

```bash
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker exec app php artisan test --do-not-cache-result
docker compose --env-file .env.docker down
```

De tests gebruiken een aparte SQLite-database in geheugen. `down` stopt en verwijdert de containers en het netwerk, maar bewaart het databasevolume. PHP-code wordt bij het bouwen in de app-image gekopieerd: voer na wijzigingen opnieuw `docker compose --env-file .env.docker up -d --build` uit. Deze configuratie is uitsluitend voor lokale ontwikkeling: Nginx luistert alleen op localhost en biedt geen HTTPS. De afzonderlijke AWS-demo is beschreven in de [uitrolhandleiding](../deploy/aws/README.md); monitoring en back-ups moeten nog worden uitgewerkt.

## Beoogde werking

- Een bezoeker vult een fictief identificatienummer in en krijgt een toegangsbeslissing.
- De applicatie vergelijkt een veilig afgeleide waarde met een referentielijst; sla geen nummers in platte tekst op en schrijf ze niet naar logs.
- Voorzie de routes `/register` en `/health`; leg hun exacte gedrag en foutcodes vast tijdens de implementatie.
- Bewaar de pepper buiten de broncode en versiebeheer. Een gewone hash is onvoldoende voor identificatienummers met een beperkte zoekruimte; werk het ontwerp uit met een geheime sleutel en een geschikte keyed hash, zoals HMAC.
- Bewaar voornaam, achternaam en adres als afzonderlijke versleutelde velden. Gebruik een andere sleutel voor de HMAC-fingerprint dan voor de versleuteling; zie [de architectuur](../docs/architectuur.md).
- Gebruik tijdens ontwikkeling en demonstraties uitsluitend fictieve gegevens.

`GET /health` is de standaard Laravel-healthcheck en controleert niet of de database bereikbaar is. De app is een demonstratie: er is geen kaartlezer of echte poortaansturing en de invoer is geen echte identiteitsverificatie. Een voltooide registratie bewaart inwoner-ID, afvalsoort, gewicht en tijdstip; de tijdelijke toegang tot het invoerscherm vervalt na vijf minuten, annulering of succesvolle registratie. Bewaartermijnen en beveiligd beheer van de bezoekgegevens moeten nog worden uitgewerkt.

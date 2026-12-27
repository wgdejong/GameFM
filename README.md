# Milou 🐈‍⬛

Een webspel voor de mobiele telefoon (iPhone) waarin je zorgt voor **Milou**, een Siberische kat.

**Spelen:** https://wgdejong.github.io/GameFM/
Op de iPhone: open de link in Safari en kies *Deel → Zet op beginscherm*.

Huidige versie: **3.14.2** (staat ook op het startscherm van het spel).

## Doel

Haal zo snel mogelijk **1000 punten**: je tijd is je score (met goed opletten lukt dat binnen 5 minuten). Bovenin zie je hoeveel punten je nog nodig hebt. Je snelste tijd wordt bewaard.

## Winkel 🛒

Met elke punt verdien je ook een munt 🪙. Munten uitgeven kost geen punten. Je begint met alleen eten, water en een kattenbak.

| Te koop | Prijs | Wat het doet |
|---|---|---|
| 🥫 Blikje vis | 25 | Eén keer het etensbakje vullen (je begint met 3) |
| 🪨 Kattenbakgrit | 25 | Eén keer de kattenbak verschonen (je begint met 2) |
| 🧶 Bolletje wol | 80 | Milou wil voortaan spelen: +30 per keer |
| 🐁 Speelmuisje | 160 | +40 per keer |
| 🪶 Kattenhengel | 240 | +50 per keer |
| 🧺 Mandje | 180 | Ze slaapt er vaker en beter in: +22 per dutje |

## Binnen

| Wat er gebeurt | Wat je doet |
|---|---|
| 🐟 Milou miauwt bij het etensbakje | Tik op het **etensbakje** (kost 1 🥫) |
| 💧 Milou miauwt bij het waterbakje | Tik op het **waterbakje** |
| 🧶 Ze wil spelen (alleen als je speeltjes hebt) | Tik op het **speeltje** uit haar ballon. Je mag ook zelf op een speeltje tikken (+5); na het spelen rust ze 30 seconden |
| 🧹 Milou is op de kattenbak geweest | Tik op de **kattenbak** (kost 1 🪨, +35). Ze gaat alleen op een schone bak |
| 🚪 Ze miauwt voor de glazen tuindeur | Tik op de **deur**: ze gaat de tuin in |
| 😈 Er zit een **evil cat** achter het glas en Milou springt boos tegen de deur | Tik op de **deur** om hem weg te jagen |
| 🌙 's Avonds krijgt ze de **zoomies** en rent ze naar de **gordijnen** (⚠️) | Tik snel op **Milou**, anders klimt ze erin en scheurt ze de gordijnen |
| 🆘 Ze hangt in het gordijn | Tik op Milou om haar eruit te halen |
| 🐭 Er loopt een muis door de kamer | Tik op de **muis** om hem te vangen |
| 💤 Milou slaapt (op de grond of in haar mandje) | Laat haar met rust! Wakker maken kost punten; uitgeslapen geeft punten |
| 💭 Milou droomt | Ze vliegt op kleine vleugeltjes. Tik op een **vlinder** (+15), **vogel** (+20) of **gouden vlinder** (+40) en ze vangt hem; tik ergens anders en ze vliegt erheen |
| 😨 Milou heeft een nachtmerrie (om de beurt met de fijne droom) | De evil cat en een enge muis komen op haar af. Zie je ❗, tik dan snel: ze rent weg (+25, enge muis +30). Te laat? Boe! (-8). Na het wakker worden trilt ze nog even |

## In de tuin

Gaat Milou naar buiten, dan wisselt het beeld naar de tuin. Achter haar zie je het huis met de tuindeuren.

| Wat er gebeurt | Wat je doet |
|---|---|
| 🐦 Een vogeltje landt op het gras (er loopt een ring af) | Tik er binnen **5 seconden** op, anders pakt Milou het |
| 🐭 Er rent een muis over het gras | Tik op de muis, dan rent hij harder weg |
| 🐭 Milou heeft de muis toch gepakt en zit met hem voor de deur | **Niet** opendoen! Na een tijdje laat ze hem los (+10). Doe je wel open, dan zit er een muis in huis (-20) |
| 🏠 Ze miauwt voor de tuindeur | Tik op de **deur** om haar binnen te laten |

## In de speeltuin 🛝

Tik in de tuin op het bordje **Speeltuin**. Kater **O'Malley** komt er dan ook aanlopen. Dit is een extraatje: de stopwatch en de behoeften van Milou staan stil, en je verdient er hooguit **25 punten per spel** (ook als je vaker teruggaat). Alleen spelletjes die je zelf kiest geven punten. Het is er altijd zonnig.

| Wat je doet | Wat er gebeurt |
|---|---|
| Tik op de **schommels** | Ze gaan samen schommelen (+5); nog eens tikken is een duwtje (+1) |
| Tik op de **wip** | Ze gaan samen op de wip (+5); nog eens tikken en het gaat sneller (+1) |
| Tik op de **glijbaan** | Ze gaan om de beurt naar beneden (+2 als Milou glijdt); nog eens tikken geeft extra beurten |
| Tik op het **gras** | Ze spelen tikkertje (+2 per tikkie), ook als ze op de schommels of de wip zitten |
| Tik op het bordje **Naar huis** | Milou gaat terug naar de tuin |

Doe je niets, dan kiezen ze zelf iets. Is Milou bezig met een vogel of muis, dan moet dat eerst klaar zijn.

## Dag en nacht

Een dag in het spel duurt bijna 3 minuten. Het wordt avond (zoomies!) en nacht, met lampen aan, maan en sterren. De klok in huis wijst de tijd in het spel aan. 's Nachts vliegen er geen vogels, maar lopen er vaker muizen.

## Punten

- Goede zorg geeft punten, met een bonus als je snel reageert.
- Laat je Milou te lang wachten, dan krijg je minpunten en zakt haar tevredenheid (balk bovenaan).
- Is ze helemaal ontevreden, dan is het **game over**.

## Publiceren op de eigen website (OVHcloud)

Bij elke gepubliceerde **release** op GitHub zet `.github/workflows/deploy.yml` het spel automatisch via SFTP op https://www.miloudekat.nl/game/. De website op de hoofdmap staat in een aparte repo. Pushen naar `main` alleen verandert de eigen site niet.

- Eenmalig: maak in *Settings → Secrets and variables → Actions* de secrets `MILOU_SFTP_HOST`, `MILOU_SFTP_USER` en `MILOU_SFTP_PASSWORD` aan, en eventueel de variabelen `MILOU_SFTP_DIR` (standaard `www/game`) en `MILOU_SITE_URL`.
- Live zetten: maak een release (bijvoorbeeld `v3.1.0`) op GitHub.
- Oudere versie terugzetten: *Actions → Deploy naar eigen hosting → Run workflow*, en vul de tag in.

### Ranglijst beheren

Op https://www.miloudekat.nl/game/beheer/ pas je namen aan, haal je ze van de ranglijst en blokkeer je ze. De testlijst heeft een eigen pagina: https://www.miloudekat.nl/test/beheer/.

Elke dag dat er iemand speelt bewaart de server een kopie van de scores in `milou-scores/backup/` (de laatste 30). Met **Download back-up** op de beheerpagina bewaar je er ook zelf een, los van de hosting. Terugzetten: vervang via SFTP `milou-scores/scores-game.sqlite` door een kopie uit die map.

Het wachtwoord kies je zelf met de secret `MILOU_BEHEER_PASSWORD` (minstens 10 tekens). Bij de volgende deploy komt alleen de hash ervan op de server, buiten de map `www`. Zonder die secret blijft de pagina dicht.

## Ontwikkelen

Alles staat in één bestand (`index.html`): de tekeningen zijn SVG en de geluiden komen uit de Web Audio API.

- Lokaal testen: `.claude/serve.ps1` start een kleine webserver op http://localhost:8123 (Claude Code gebruikt dit via `.claude/launch.json`).
- Met `#debug` achter de URL kun je de spelstatus bekijken in de console via `window.__milou`.
- Kerstversiering (boom en lampjes) staat automatisch aan van 1 december t/m 6 januari. Testen kan met `?xmas=1` of `?xmas=0` achter de URL.

## Versies

- **3.14.2** — Veiliger: altijd via https, extra browserbeveiliging, elke dag een back-up van de scores (ook te downloaden op de beheerpagina) en controle van de server bij het uploaden.
- **3.14.1** — De zak voer in de winkel heet nu blikje vis, net als het visje in de ballon van Milou.
- **3.14.0** — Spelen in de speeltuin levert punten op, met een maximum van 25 per spel.
- **3.13.1** — De spotjes in het plafond blijven toch uit; alleen de lamp gaat 's avonds aan.
- **3.13.0** — De hele tuin heeft dezelfde rode klinkers. Tik zelf op een speeltje en Milou komt spelen; daarna rust ze minstens 30 seconden. De spotjes in het plafond gaan 's avonds aan, samen met de lamp. Naar de speeltuin loopt ze aan de onderkant de tuin uit, en zo komt ze ook terug. Is het voer of grit op, dan wijst een rode knipperende pijl naar de winkel.
- **3.12.0** — Het spel vraagt aan het begin je naam; win je, dan staat je tijd meteen op de ranglijst. Je kunt ook anoniem spelen, dan kom je er niet op. Nieuwe beheerpagina (`/game/beheer/`) om namen op de ranglijst aan te passen, te verwijderen of te blokkeren.
- **3.11.0** — Op een groot scherm zie je de huizen en tuinen van de buren. Buiten regent het af en toe; rond kerst sneeuwt het en blijft de sneeuw liggen. Je ziet het weer ook door de ramen en in de speeltuin.
- **3.10.0** — Huiskamer en tuin opnieuw getekend naar het echte huis: openslaande deuren met zijramen, linnen gordijnen, bollamp, keukenblok en visgraatvloer; buiten de bakstenen achtergevel met zonnescherm, balkonmuur, dakkapellen en zonnepanelen, en bestrating in plaats van gras.
- **3.9.0** — Het spel is er nu ook in het Engels. De taal komt van de website (`?taal=nl` of `?taal=en`) en wordt onthouden in `milou-taal`; standaard Nederlands. Op het startscherm staat een vlaggetje om te wisselen. De testpagina heeft een taalkeuze.
- **3.8.0** — Als je wint doet Milou een dansje (met hartjes en muzieknootjes); als je verliest kijkt ze boos, blaast en loopt ze weg. Daarna pas komt het eindscherm.
- **3.7.1** — De speeltuin gaat mee met dag en nacht (avondlucht, sterren, maan). In de tuin en de speeltuin gaan zon en maan langzaam onder achter het huis of de heuvels en komt de ander op.
- **3.7.0** — Ranglijst op de server: na het winnen zet je je tijd met een bijnaam op de ranglijst (top 10, beste tijd per naam). Op het startscherm staat een knop 🏆 Ranglijst. Werkt alleen op de eigen hosting (PHP en SQLite), niet op GitHub Pages. De testpagina heeft een eigen lijst.
- **3.6.2** — Herstel: de evil cat in de nachtmerrie was op de iPhone onzichtbaar (je zag alleen de rode gloed en het uitroepteken).
- **3.6.1** — Herstel: in 3.6.0 startte het spel niet door een fout in de terugknop van de testpagina. Kleine waarschuwing bij de enge muis opgelost.
- **3.6.0** — Testpagina op www.miloudekat.nl/test/ (met wachtwoord): een overzicht van alle scenes, en met één tik zit je erin. Testpotjes tellen niet mee voor je snelste tijd.
- **3.5.1** — In de nachtmerrie zijn de evil cat en de enge muis nu goed te zien: een rode gloed eromheen, een lichtere grond en ze stoppen niet meer aan de rand van het scherm. De enge muis komt iets vaker.
- **3.5.0** — Tweede droom: om de beurt een fijne droom en een nachtmerrie. In de nachtmerrie rent Milou weg voor de evil cat en een grote enge muis. Na een nachtmerrie zie je haar nog 5 seconden trillen.
- **3.4.0** — Droomwereld: slaapt Milou, dan vliegt ze in haar droom op kleine vleugeltjes en vang je vlinders en vogels voor punten. Ze gaat minder vaak naar de kattenbak, maar alleen op een schone bak; schoonmaken geeft +35. Meer punten voor goede zorg, zodat je in ongeveer 5 minuten 1000 punten kunt halen.
- **3.3.0** — Glijbaan in de speeltuin: Milou en O'Malley gaan om de beurt naar beneden.
- **3.2.1** — Tik in de speeltuin op het gras voor tikkertje, ook als ze op de schommels of de wip zitten.
- **3.2.0** — Schilderijtje van O'Malley en een klok aan de muur die de tijd in het spel aanwijst. Milou valt niet meer twee keer achter elkaar in slaap. Er komt vaker een muis in de tuin.
- **3.1.0** — Speeltuin met twee schommels, een wip en kater O'Malley. Te bereiken via het bordje in de tuin.
- **3.0.0** — Haal 1000 punten zo snel mogelijk (je tijd is je score). Winkel met voer, kattenbakgrit, drie speeltjes en een mandje; voer en grit raken op. Geen namen meer bij de voorwerpen. Kerstboom en lampjes rond de feestdagen.
- **2.1.1** — Fix: een gordijn bleef soms eindeloos heen en weer bewegen nadat de zoomies voorbij waren.
- **2.1.0** — Milou klimt nu echt in de gordijnen (je ziet haar van achteren met haar nageltjes in de stof). Nieuw dekentje waarop ze soms slaapt, vooral 's avonds en 's nachts.
- **2.0.2** — Fix: het spel bevroor soms als Milou vanuit de tuin naar binnen ging terwijl er een vogel in beeld was. Een fout in één frame kan het spel ook niet meer laten bevriezen.
- **2.0.1** — Fix: tikken op Milou (of haar tekstballon) voor de deur opent nu de deur. Voorheen liep het spel vast als je haar vanuit de tuin naar binnen wilde laten.
- **2.0.0** — Tuinscène met vogels en muizen, evil cat achter het glas, dag en nacht, zoomies en gordijnen, versienummer op het startscherm.
- **1.1.0** — Het speelveld past op elk scherm; dubbele glazen tuindeur in plaats van deur en raam.
- **1.0.0** — Eerste versie: eten, water, spelen, kattenbak, naar buiten en naar binnen.

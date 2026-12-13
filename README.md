# Milou 🐈‍⬛

Een webspel voor de mobiele telefoon (iPhone) waarin je zorgt voor **Milou**, een Siberische kat.

**Spelen:** https://wgdejong.github.io/GameFM/
Op de iPhone: open de link in Safari en kies *Deel → Zet op beginscherm*.

Huidige versie: **2.1.1** (staat ook op het startscherm van het spel).

## Binnen

| Wat er gebeurt | Wat je doet |
|---|---|
| 🐟 Milou miauwt bij het etensbakje | Tik op het **etensbakje** |
| 💧 Milou miauwt bij het waterbakje | Tik op het **waterbakje** |
| 🧶 Ze zit bij het bolletje wol | Tik op het **bolletje wol** |
| 🧹 De kattenbak is vol | Tik op de **kattenbak** |
| 🚪 Ze miauwt voor de glazen tuindeur | Tik op de **deur**: ze gaat de tuin in |
| 😈 Er zit een **evil cat** achter het glas en Milou springt boos tegen de deur | Tik op de **deur** om hem weg te jagen |
| 🌙 's Avonds krijgt ze de **zoomies** en rent ze naar de **gordijnen** (⚠️) | Tik snel op **Milou**, anders klimt ze erin en scheurt ze de gordijnen |
| 🆘 Ze hangt in het gordijn | Tik op Milou om haar eruit te halen |
| 🐭 Er loopt een muis door de kamer | Tik op de **muis** om hem te vangen |
| 💤 Milou slaapt op haar dekentje | Laat haar met rust! Wakker maken kost punten; uitgeslapen geeft punten |

## In de tuin

Gaat Milou naar buiten, dan wisselt het beeld naar de tuin. Achter haar zie je het huis met de tuindeuren.

| Wat er gebeurt | Wat je doet |
|---|---|
| 🐦 Een vogeltje landt op het gras (er loopt een ring af) | Tik er binnen **5 seconden** op, anders pakt Milou het |
| 🐭 Er rent een muis over het gras | Tik op de muis, dan rent hij harder weg |
| 🐭 Milou heeft de muis toch gepakt en zit met hem voor de deur | **Niet** opendoen! Na een tijdje laat ze hem los (+10). Doe je wel open, dan zit er een muis in huis (-20) |
| 🏠 Ze miauwt voor de tuindeur | Tik op de **deur** om haar binnen te laten |

## Dag en nacht

Een dag in het spel duurt bijna 3 minuten. Het wordt avond (zoomies!) en nacht, met lampen aan, maan en sterren. 's Nachts vliegen er geen vogels, maar lopen er vaker muizen.

## Punten

- Goede zorg geeft punten, met een bonus als je snel reageert.
- Laat je Milou te lang wachten, dan krijg je minpunten en zakt haar tevredenheid (balk bovenaan).
- Is ze helemaal ontevreden, dan is het **game over**. Je record wordt bewaard.

## Publiceren op de eigen website (OVHcloud)

Bij elke gepubliceerde **release** op GitHub zet `.github/workflows/deploy.yml` het spel automatisch via SFTP op de eigen hosting. Pushen naar `main` alleen verandert de eigen site niet.

- Eenmalig: maak in *Settings → Secrets and variables → Actions* de secrets `SFTP_HOST`, `SFTP_USER` en `SFTP_PASSWORD` aan, en eventueel de variabelen `SFTP_DIR` (standaard `www/milou`) en `SITE_URL`.
- Live zetten: maak een release (bijvoorbeeld `v2.2.0`) op GitHub.
- Oudere versie terugzetten: *Actions → Deploy naar eigen hosting → Run workflow*, en vul de tag in.

## Ontwikkelen

Alles staat in één bestand (`index.html`): de tekeningen zijn SVG en de geluiden komen uit de Web Audio API.

- Lokaal testen: `.claude/serve.ps1` start een kleine webserver op http://localhost:8123 (Claude Code gebruikt dit via `.claude/launch.json`).
- Met `#debug` achter de URL kun je de spelstatus bekijken in de console via `window.__milou`.

## Versies

- **2.1.1** — Fix: een gordijn bleef soms eindeloos heen en weer bewegen nadat de zoomies voorbij waren.
- **2.1.0** — Milou klimt nu echt in de gordijnen (je ziet haar van achteren met haar nageltjes in de stof). Nieuw dekentje waarop ze soms slaapt, vooral 's avonds en 's nachts.
- **2.0.2** — Fix: het spel bevroor soms als Milou vanuit de tuin naar binnen ging terwijl er een vogel in beeld was. Een fout in één frame kan het spel ook niet meer laten bevriezen.
- **2.0.1** — Fix: tikken op Milou (of haar tekstballon) voor de deur opent nu de deur. Voorheen liep het spel vast als je haar vanuit de tuin naar binnen wilde laten.
- **2.0.0** — Tuinscène met vogels en muizen, evil cat achter het glas, dag en nacht, zoomies en gordijnen, versienummer op het startscherm.
- **1.1.0** — Het speelveld past op elk scherm; dubbele glazen tuindeur in plaats van deur en raam.
- **1.0.0** — Eerste versie: eten, water, spelen, kattenbak, naar buiten en naar binnen.

# Q Vote 1.0.10

Live-Abstimmungen für Veranstaltungen (Slido-Ersatz) als eigenständiges WordPress-Plugin. Jeder Veranstalter installiert es auf seinem eigenen WordPress.

## Ablauf

1. **Termine** anlegen (Name, Datum, Uhrzeit, Ort, Aktiv).
2. **Interaktionen**: Umfragen je Termin anlegen, Frage plus Optionen (Künstler oder Witze, eine pro Zeile). Neueste Umfrage steht oben.
3. Shortcode `[q_vote]` auf einer Seite einfügen (Reiter Einstellungen). Am Abend **Aktivieren** drücken. Gäste öffnen diese Seite (oder `/vote`), wählen den heutigen Termin und stimmen mit einer Stimme ab (keine Anmeldung, kein Code).
4. **Auge** deckt das Ergebnis für Gäste und Beamer auf, **Stopp** beendet die Umfrage. Immer nur eine Umfrage pro Termin ist live.
5. **Präsentieren** öffnet die Beamer-Ansicht `/vote/beamer/{Termin-Nr}/`.
6. **Auswertung**: Kennzahlen, sortierbare Tabelle, Ranking, Zeitverlauf, CSV-Export.

## Technik

- Tabellen (Präfix `qv_`): `qv_events`, `qv_polls`, `qv_options`, `qv_votes`. Indizes nur im Activator.
- REST-Namespace `q-vote/v1`. Öffentlich: `today`, `event/{id}/state`, `poll/{id}/vote`. Backend (`manage_q_vote` + REST-Nonce): `admin/events`, `admin/events/{id}/polls`, `admin/polls/{id}`, `admin/polls/{id}/(start|stop|show|hide|reset)`, `admin/settings`.
- Eine Stimme pro Gerät: zufällige Kennung im Cookie `qv_voter` (1 Jahr), gespeichert als SHA-256-Hash. Eine zweite Stimme desselben Geräts wird abgelehnt (409). Keine personenbezogenen Daten im Klartext.
- Öffentliche REST-Antworten tragen `Cache-Control: no-store`, alle Fetches laufen mit `cache: no-store` und Zeitstempel, damit kein Hosting- oder Browser-Cache alte Zustände liefert.
- Live-Aktualisierung per Polling (Standard 3 Sekunden, einstellbar). Läuft auf Managed Hosting ohne WebSockets.
- Rolle **Q Vote Moderator** (`q_vote_moderator`) darf nur Q Vote bedienen. Administratoren haben die Fähigkeit automatisch.
- Frontend und Backend mit Alpine.js (mitgeliefert, keine externen Abhängigkeiten), mobil zuerst.
- Frontend-Adresse (`vote`) in den Einstellungen änderbar; danach werden die Permalinks neu geschrieben.

## Versionierung

Version in Plugin-Header und `QV_VERSION` immer gemeinsam erhöhen (x.x.xx). `QV_DB_VERSION` nur bei Schemaänderungen.

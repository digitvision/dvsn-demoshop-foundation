# Offene Punkte

Alles, was noch zu tun ist, an einer Stelle; Erledigtes wird gestrichen, mit Datum.

---

## 1. Release 2.0.0

- ~~Tag `2.0.0` setzen, Packagist aktualisieren~~ (17.12.2026; Packagist wird von Hand aktualisiert, es gibt keinen
  automatischen Abgleich mit GitHub)
- ~~Alle 59 Shops mit 2.0.0 neu aufbauen, Überwachung und Anmeldung der Administration im Browser prüfen~~ (17.12.2026,
  Neuaufbau mit `rebuild.sh` auf dem Server). Rückweg bei Bedarf: die vorige Version fest in der `compose.yml` eintragen.

## 2. Nach der Klickprobe ungeprüft

- DvsnPerformance: nicht geklickt; die Fixture stoppt den Shop im Prüf-Container nach ihrer Bildprüfung über die
  öffentliche Adresse. Prüfung von Hand im Live-Shop.
- ~~DvsnStaging: im Prüf-Container schlug der Bau der Staging-Kopie fehl, der Link zur Kopie antwortete mit 404~~
  (17.12.2026: Ursache ist der Prüf-Container, nicht die Foundation. Die Vorprüfung des Plugins ruft die Kopie über
  `APP_URL` ab, und die Umgebung "Beispiel" speichert die Adresse ihres Baus; beide zeigen im Prüf-Container auf den
  Live-Server. Mit `APP_URL` auf der lokalen Adresse und der Umgebung auf die lokale Adresse umgestellt (abbauen,
  Adresse ändern, bauen, alles im Admin als `admin`) baut die Kopie mit 3.0.0 in 56 s, alle 10 Abschlussprüfungen
  bestanden, `/beispiel/` antwortet.)
- DvsnEvent: einmal vollständig geklickt (ohne Bestellung, der Shop führt nur Tickets mit Termin- und Platzwahl); der
  Lauf mit dem nachgebesserten Klickweg wurde abgebrochen.
- ~~Klickprobe 2.0.0 mit allen 59 Fixtures~~ (17.12.2026, siehe `WORKLOG.md`)

## 3. Sperren der Administration (3.0.0, 3.0.1)

- ~~Tag `3.0.0` setzen~~ (17.12.2026, auf `91a2e3d`, gepusht; Packagist aktualisiert, von keinem Shop genutzt).
- ~~Tag `3.0.1` setzen, Packagist, Neuaufbau aller Shops~~ (17.12.2026, 13:42 bis 14:18, 59 von 59 mit 3.0.1,
  Überwachung `failed: 0`, Admin-Anmeldung 59 von 59).
- Tag `3.0.2` (Sicherheits-Plugin gesperrt): Packagist von Hand, danach baut der nächtliche Neuaufbau (1:00) die Shops
  mit 3.0.2; am Morgen Überwachung und Admin-Anmeldung prüfen.
- ~~"Installieren" an einer nicht installierten Erweiterung (im Abbild das Sicherheits-Plugin) brachte mit 3.0.0 die
  Meldung "Runtime extension management is disabled"~~ (17.12.2026, Link ausgeblendet)
- Neu im Admin sichtbar: Shopwares gelber Hinweis "Erweiterungsverwaltung eingeschränkt" auf "Meine Erweiterungen".
- ~~Einstellungen, "Webhooks" (ab Shopware 6.7.17): Speichern und Löschen lehnte der Schreibschutz ab, die Kachel war
  offen~~ (17.12.2026, Kachel ausgegraut, Seite leer wie Integrationen)

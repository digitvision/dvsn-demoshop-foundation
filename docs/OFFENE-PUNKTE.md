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
- DvsnStaging: im Prüf-Container schlug der Bau der Staging-Kopie nach 7 Sekunden fehl, der Link zur Kopie antwortet mit
  404. Der Container hatte 2 GB statt der 7 GB des Live-Shops und keinen Ausgangs-Container; die Ursache ist nicht
  untersucht.
- DvsnEvent: einmal vollständig geklickt (ohne Bestellung, der Shop führt nur Tickets mit Termin- und Platzwahl); der
  Lauf mit dem nachgebesserten Klickweg wurde abgebrochen.
- ~~Klickprobe 2.0.0 mit allen 59 Fixtures~~ (17.12.2026, siehe `WORKLOG.md`)

## 3. Sperren der Administration (2.1.0)

- Auf `main` gepusht (17.12.2026, `82cb95d`), ohne Tag: die Demoshops holen weiter 2.0.0. Für die Shops: Tag `2.1.0`,
  Packagist von Hand aktualisieren, Neuaufbau mit `rebuild.sh`, danach Überwachung und Admin-Anmeldung prüfen.
- ~~"Installieren" an einer nicht installierten Erweiterung (im Abbild das Sicherheits-Plugin) brachte mit 2.1.0 die
  Meldung "Runtime extension management is disabled"~~ (17.12.2026, Link ausgeblendet)
- Neu im Admin sichtbar: Shopwares gelber Hinweis "Erweiterungsverwaltung eingeschränkt" auf "Meine Erweiterungen".
- ~~Einstellungen, "Webhooks" (ab Shopware 6.7.17): Speichern und Löschen lehnte der Schreibschutz ab, die Kachel war
  offen~~ (17.12.2026, Kachel ausgegraut, Seite leer wie Integrationen)

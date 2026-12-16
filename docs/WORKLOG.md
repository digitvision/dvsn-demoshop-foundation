# WORKLOG DvsnDemoshopFoundation

## 16.12.2026 13:11: Stand 2.0.0

- Version 2.0.0 (`composer.json`, `CHANGELOG.md`).
- Tests mit dem Demo-Abbild `demoshop-env:6.7` (Shopware 6.7.17.1, PHP 8.3), `tests/run.sh all`: Unit 47, PHPStan Stufe 6
  ohne Befund (PHP 8.2 bis 8.4), Integration 59, E2E 12 von 12, alle grün.
- Gesamtprobe mit allen 59 Fixtures der `compose.yml` (`werkzeug/gesamtprobe/`): alle starten.

## 16.12.2026 14:01: Klickprobe begonnen

- Neu in `werkzeug/gesamtprobe/`: `klicken.mjs` (Storefront und Administration eines gebauten Shops durchklicken, Bild
  und Fehler je Schritt), `blatt.mjs` (alle Bilder eines Klicklaufs auf einem Blatt); `lauf.sh` ruft den Klickweg mit
  `KLICKEN=1` vor dem Abbau auf, `KEEP=1` lässt den Shop stehen.
- Probe an DvsnBundle: 19 Schritte ohne Fund, alle Bilder angesehen. Lokal gebaute Shops laden ihre Dateien vom Container,
  nicht vom Live-Server.
- Klickprobe mit dem Stand 2.0.0: 20 von 59 Fixtures gebaut und geklickt, alle starten, 17 ohne Fund. Zwei neu zu klicken
  (Klickweg nachgebessert: Fenster eines Plugins beantworten, Ausweichprodukt der Suche), eine ohne Bestellung wegen des
  Mindestbestellwerts ihres Plugins. Angehalten nach 20 Shops; Stand und Fortsetzung in `OFFENE-PUNKTE.md`.

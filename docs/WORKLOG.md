# WORKLOG DvsnDemoshopFoundation

## 16.12.2026 13:11: Stand 2.0.0

- Version 2.0.0 (`composer.json`, `CHANGELOG.md`).
- Tests mit dem Demo-Abbild `demoshop-env:6.7` (Shopware 6.7.17.1, PHP 8.3), `tests/run.sh all`: Unit 47, PHPStan Stufe 6
  ohne Befund (PHP 8.2 bis 8.4), Integration 59, E2E 12 von 12, alle grün.
- Gesamtprobe mit allen 59 Fixtures der `compose.yml` (`werkzeug/gesamtprobe/`): alle starten.

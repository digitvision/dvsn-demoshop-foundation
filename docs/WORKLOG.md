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

## 17.12.2026 10:53: Klickprobe abgeschlossen

- Die übrigen Fixtures nacheinander gebaut und geklickt, je Shop 1 CPU und 2 GB (`CPUS=1 MEMORY=2g`); ein Shop braucht so
  rund 2 bis 3 Minuten, Treuepunkte und Buchhaltung 5 bis 7.
- Ergebnis: alle 59 Fixtures starten mit 2.0.0. 57 sind durchgeklickt, jedes Blatt angesehen; in keinem ein Fehler der
  Foundation. Startseiten, Impressum mit Demo-Hinweis, vorausgefüllte Kunden- und Admin-Anmeldung, Registrierung mit
  selbst geöffneter Anmeldung, Kasse mit Demo-Hinweis, Bestellung mit deutschen Positionen, Erweiterungen und
  Einstellungen der Administration verhalten sich in allen Shops gleich.
- Ohne Bestellung, als Zweck des jeweiligen Plugins: Mindestbestellwert 1.000 € (checkoutrule), zusätzliches
  Pflicht-Häkchen in der Kasse (checkoutbuilder), Tickets mit Termin- und Platzwahl (event).
- Klickweg nachgebessert (`klicken.mjs`): ein Fenster eines Plugins wird mit seinem Hauptknopf beantwortet; braucht das
  erste Produkt eine Wahl, nimmt der Klickweg den Hauptartikel (Suche nach `SWDEMO10001`) oder das erste Produkt einer
  Kategorie des Hauptmenüs; ist der Warenkorb nach der Anmeldung leer (Produkt nur für Gäste), legt er erneut ein Produkt
  hinein. Damit liefen contextprompt, setconfigurator, productvariantselection, productrule und categoryrule mit allen
  Prüfungen durch.
- Offen geblieben: `OFFENE-PUNKTE.md`, Abschnitt 2.

## 17.12.2026 10:59: Release 2.0.0

- Tag `2.0.0` auf `e186541` (main), auf GitHub gepusht.
- Packagist von Hand aktualisiert; `repo.packagist.org/p2/dvsn/demoshop-foundation.json` liefert 2.0.0 als neueste
  Version (Stand `e186541`). Die Fixtures holen die Foundation ohne Versionsangabe, also gilt 2.0.0 ab der nächsten Nacht in
  allen 59 Shops.

## 17.12.2026 11:43: Demoshops mit 2.0.0 neu aufgebaut

- Neuaufbau aller Demoshops mit `/root/demoshop-setup/rebuild.sh` auf dem Server (Gruppen zu acht, wie nachts), 11:02 bis
  11:37; kein Shop brauchte den zweiten Versuch.
- Alle 59 Shops laufen, in allen ist die Foundation 2.0.0 installiert (`plugin:list` je Container).
- Überwachung (`demoshop-check`): 354 Prüfungen, `failed: 0`. Anmeldung der Administration im Browser: 59 von 59 OK.

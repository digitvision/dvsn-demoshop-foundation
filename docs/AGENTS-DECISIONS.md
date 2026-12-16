# DvsnDemoshopFoundation - Entscheidungsregister

Die AGENTS.md beschreibt den IST-Zustand. Diese Datei beschreibt das WARUM: jede bewusste Entscheidung mit Begründung,
den verworfenen Alternativen und dem Beleg. Zweck: niemand muss eine hier dokumentierte Frage erneut recherchieren.

**Pflegeregel:** Jede neue bewusste Entscheidung (auch eine Entscheidung gegen etwas) bekommt hier einen Eintrag, bevor oder
während sie umgesetzt wird. Ein Eintrag wird nie gelöscht, sondern bei Revision mit Verweis auf den Nachfolger ergänzt.
Audit-Einwände gegen dokumentierte Entscheidungen werden zuerst gegen diese Datei geprüft.

---

## 0. Grundsätze

1. **Die Fixtures werden nicht angepasst, wenn sich die Foundation ändert.** Alles, was Seed-Skripte aufrufen oder lesen,
   ist Vertrag; `FixtureApiContractTest` friert ihn ein.
2. **Ein Demo-Shop stürzt bei jedem Fehler ab**, damit die Prüfung am Morgen ihn sieht: kein Fangnetz, keine Weiche.
3. **Ein Demo-Shop sieht jeden Tag gleich aus**, egal zu welcher Uhrzeit er gebaut wurde.
4. **Volle Test-Suite:** Unit, Integration und E2E.
5. **Alles zum Plugin liegt in diesem Repo**, auch die Arbeitsdokumentation und die Werkzeuge.

---

## D1 - Fixture-Schnittstelle als Fassade

**Entscheidung:** `Service/BaseService`, `Service/OrderService` und `Service/VariantService` sind die Schnittstelle der
Seed-Skripte: Klassenname gleich Service-ID, Methoden, Parameter und Rückgabetypen fest. Jede hat ein Interface und reicht
nur an atomare Dienste weiter.
**Alternativen:** Klassen in Fachordner verschieben und die Service-IDs als Alias halten: die `@var`-Angaben in rund 160
Zeilen der Fixtures zeigten ins Leere, die Service-ID wäre nicht mehr der Klassenname. Fixtures umstellen: durch Grundsatz 1
ausgeschlossen.
**Abweichung vom Gold-Standard, begründet:** "kein Dienst direkt in `src/Service/`" und "eine Fassade, die nur
weiterreicht, ist keine Aufgabe". Wie eine öffentlich dokumentierte Route, die nur weiterreicht. Benannte Ausnahme im
Wächter "öffentliche Typen".

## D2 - `parseSql()` bleibt

Kein Aufrufer in den 59 Fixtures und den Fixture-Kopien der Plugin-Repos (gemessen mit `werkzeug/aufrufe-zaehlen.py`).
Bleibt trotzdem, weil Grundsatz 1 die Schnittstelle als Ganzes schützt und die Methode nur eine Weiterleitung kostet.

## D3 - Versionen erreichen die Shops nur als Tag

Die Fixtures holen die Foundation ohne Versionsangabe, also die neueste stabile Version; ungetaggte Commits auf `main`
erreichen keinen Shop (Abbild ohne `minimum-stability`, gemessen). Ein Tag gilt in der nächsten Nacht für alle 59 Shops,
darum vor jedem Tag die Gesamtprobe (`docs/README.md`, Abschnitt Werkzeuge).

## D4 - Bewusst so, bleibt

Gesperrte Seiten der Administration samt Anpassung der Erweiterungsverwaltung (sonst nie erlaubt, hier der Zweck des
Plugins), gesperrte Deinstallation, vorausgefüllte Anmeldungen, roter Demo-Hinweis in der Kasse, Rechtsseiten mit festem
Inhalt als Vorlagen, ersetzte Startseite. `Migration1711363393` bleibt unverändert (ausgeliefert), obwohl sie zwei
Tabellen anlegt und nicht nach dem Muster `Create…Table` heißt.

## D5 - Zufall nur über `mt_rand` aus fest sortierten Listen

`RandomSelectorService` ist die einzige Stelle, die zieht; die Listen sind nach Produktnummer, Position oder Name sortiert.
Ein Seed-Skript mit `mt_srand()` bekommt so bei jedem Lauf dieselbe Auswahl, und seine eigenen Züge danach bleiben gleich
(Grundsatz 3). Jeder Wert eines Zufallskunden kostet genau eine Zahl, auch das Kennwort, mit dem sich niemand anmeldet.
**Verworfen:** `srand()`, `rand()`, `random_int()`, `ORDER BY RAND()`, `md5(microtime())`: sie folgen dem Seed nicht oder
setzen ihn zurück.

## D6 - `getRandomProducts(n)` liefert höchstens alle sichtbaren Produkte

Die Treuepunkte-Fixture verlangt 14 Produkte in einem Verkaufskanal, der 13 zeigt. Ein Abbruch dort wäre kein Fehler der
Fixture, sondern eine zu enge Schnittstelle; darum kommen alle, wenn der Kanal weniger zeigt.

## D7 - Arbeitsort und Tests

Entwickelt wird im Plugin-Ordner von sw67 (dieses Repo), dort nie installiert und ohne `plugin:refresh`, weil die
Installation den Shop umbaut. Getestet wird nur in Wegwerf-Containern aus dem Demo-Abbild. Alle Unterlagen liegen im Repo
(Grundsatz 5).

## D8 - Wie die Tests laufen

Unit und PHPStan brauchen keinen Shop: ein `php:8.4-cli`-Container mit dem Shopware-Ordner um das Plugin schreibgeschützt
(dort liegen PHPUnit, PHPStan und die Shopware-Regeln). Integration und E2E laufen in einem Shop aus dem Demo-Abbild, in dem
die Seed-Skripte der Demo-Shops auch laufen; die Integrationstests booten denselben Kernel wie diese Skripte
(`/opt/shopware/boot.php`) und rollen jede Prüfung in einer Transaktion zurück. Shopwares eigenes Test-Gerüst
(`TestBootstrapper`) ist nicht im Abbild und wird nicht gebraucht. **Verworfen:** Tests gegen sw67 (das Plugin baut den Shop
um, auch eine Test-Datenbank dort ist sein Shop).

## D9 - Aufnahmen der Seiten statt Gleichheit über Läufe

Die Startseite und die Rechtsseiten werden als Inhalt von `<main>` aufgenommen, mit maskierten IDs, langen Zahlen,
Nonces und Bildadressen (`tests/Integration/Storefront/snapshot/`). Gleich bleiben muss der Aufbau, nicht die zufällige
Wahl der Bilder.

## D10 - Setup wie in jedem Plugin, die Einrichtung im CustomProcessor

`src/Setup/` ist die Vorlage aus DvsnReturnShipment (Prozessoren, Helper), die Datenhalter sind leer bis auf `DbTables` und
`Settings` (ein Schlüssel früherer Versionen, den jedes Update löscht). Was den Shop zum Demo-Shop macht, steht im
`CustomProcessor`. Seine Repositories (Kategorie, Verkaufskanal, Textbausteine, Sprache, Benutzer, Kunde, Kundengruppe,
Anrede, Land) kommen über `AbstractLifecycle` und die Hauptklasse wie alle anderen Dienste; die eigenen Dienste des
Plugins stehen beim Installieren noch nicht im Container. **Verworfen:** SQL statt Repositories (DAL zuerst), Container in
den Setup-Klassen.

## D11 - Deinstallation verweigert, in Setup\Uninstall

Jede Deinstallation wirft, auch mit "Daten behalten" (D4): das Plugin hat den Shop zum Demo-Shop umgebaut. Die Ausnahme
steht als einzige Anweisung in `Setup\Uninstall`, nicht im `CustomProcessor`, weil die Vorlage mit "Daten behalten" keinen
Prozessor aufruft. Die Prozessoren und `DbTables` bleiben, damit `Setup/` dem aller Plugins gleicht.

## D12 - Wächter lassen das gemeinsame Setup aus

`src/Setup/Processor/`, `Helper/` und `DataHolder/` sind in jedem Plugin gleich bis auf den Namespace und haben eigene
Regeln (Fehler beim Entfernen von Werten werden übergangen, SQL auf die eigenen Tabellen, Daten als Arrays). Die Wächter
für Fehlerbehandlung, SQL-Begründung und öffentliche Typen nehmen sie aus; geändert wird dieser Code nur in der Vorlage.

## D13 - Abläufe beim Anlegen des Testkunden

Der Testkunde wird mit `Context::SKIP_TRIGGER_FLOW` geschrieben, statt Abläufe aus- und wieder einzuschalten: so startet
für ihn kein Ablauf, und kein Ablauf wird umgeschaltet. Gemessen im Wegwerf-Shop: ein vor der Installation abgeschalteter
Ablauf ("Contact form sent") bleibt aus.

## D14 - Vorbelegung der Admin-Anmeldung in der Vorlage, ohne den Block zu kopieren

Die Anmeldeseite der Administration lädt keine Plugin-Skripte (`bootLogin()` ohne `loadPlugins`), darum steht die
Vorbelegung als Skript in `views/administration/index.html.twig`, angehängt an `parent()`. Den Block des Kerns zu kopieren
hieße, jede Ergänzung des Kerns daran zu verlieren (Ladebildschirm, Startwerte).

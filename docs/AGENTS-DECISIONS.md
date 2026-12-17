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

## D15 - Sperren der Administration serverseitig, mit Shopwares Mitteln

Der Demo-Zugang bleibt Administrator; was ein Demo-Shop behält, sperrt die Foundation an der Admin-API in drei Schichten
(AGENTS.md §2 "Sperren"): Shopwares Schalter für die Erweiterungsverwaltung, Schreibschutz je Entity, ersetzte Routen.
Nachgewiesen im Wegwerf-Shop mit dem Demo-Zugang (Konzept `konzepte/KONZEPT-SPERREN.md`): fremdes Plugin hochladen,
installieren und aktivieren; Foundation über drei Wege abschalten; Mailversand und Mailserver über Einstellungen,
verschachtelt über den Verkaufskanal und über einen Import; Benutzer `admin` über Kennwort, Profil und Import
ausgesperrt; Integration mit Administratorrecht; beliebige Daten über MCP. **Verworfen:**
- *Demo-Zugang als Rolle statt Administrator:* `system_config:update` gilt für alle Schlüssel zugleich (die
  Plugin-Konfiguration bräuchte es), die Rechte-Schlüssel des Admins (`product.editor` …) kennt nur das Admin-JS, und
  Seiten wie "Benutzer & Rechte" prüfen auf Administrator.
- *Ein Validator auf `PreWriteValidationEvent`:* fängt alles, ist aber ein Listener auf alle Schreibvorgänge des Shops.
  Shopware bietet für den Schutz einer Entity `EntityExtension::extendProtections()`.
- *Kern-Controller dekorieren:* Routen zeigen auf Klasse und Methode; ein Dekorator müsste die Klasse erweitern.

## D16 - Erweiterungen über Shopwares Schalter, gesetzt im Compiler-Pass

`shopware.deployment.runtime_extension_management: false` ist Shopwares Schalter für Shops, deren Erweiterungen mit dem
Deployment kommen: Shopware lehnt die acht Aktionen der Erweiterungsverwaltung selbst ab und blendet sie im Admin aus.
Ein Demo-Shop bekommt seine Erweiterungen beim Bau. Gesetzt wird der Parameter in `ExtensionManagementPass`, weil eine
Plugin-Konfiguration unter `Resources/config/packages/` in den Plugins bewusst nicht geladen wird und ein Parameter in
`services.xml` von der Konfiguration des Kerns überschrieben würde. Konsole und Seed-Skripte prüfen den Schalter nicht.

## D17 - Schreibschutz nur für den Systemkontext

`WriteProtection(Context::SYSTEM_SCOPE)`, nicht `(SYSTEM_SCOPE, USER_SCOPE)` wie bei Shopwares Benutzern: Import und
MCP schreiben mit dem Kontext des Besuchers im Benutzerkontext. Gemessen: ein Import mit Profil auf `system_config`
schaltete den Mailversand an. Kein Dienst der Demo-Plugins schreibt diese Entities zur Laufzeit über die DAL (gesucht in
allen Plugins unter `custom/plugins/Dvsn*`, nur lesende Zugriffe); `SystemConfigService` schreibt an der DAL vorbei, die
Einstellungsseiten bleiben bedienbar. Geschützt sind die Entities, über die Code oder Daten den Shop verlassen oder
Plugins ausfallen: `plugin`, `app` und seine Teile mit Vorlage, Skript oder Adresse, `script`, `webhook`,
`integration`, `integration_role`, `system_config`. Ohne Schutz bleiben Übersetzungen, App-Snippets, App-Ereignisse und
App-Versandarten (nur Text oder Kennungen).

**Ausnahme `integration`:** `WriteProtection(SYSTEM_SCOPE, USER_SCOPE)`. Die Performance-Fixture legt ihre Integration
"Warenwirtschaft (ERP)" mit `AdminApiSource` an und brach mit dem reinen Systemschutz ab (Lauf `gesamtprobe/lauf.sh`).
Im Benutzerkontext bekommt eine Integration weder den Schalter "Administrator" (`WriteProtected` für den Systemkontext)
noch eine Rolle (`integration_role` bleibt System), sie hat also keine Rechte; Datenrouten und `sync` (`crud`) bleiben
zu, die eigenen Routen der Integrationen lehnt `RefusalController` ab. Gesucht in allen 59 Fixtures: keine andere
schreibt eine geschützte Entity.

## D18 - Ersetzte Routen in routes_overwrite.php, Weiterreichen an den Kern-Controller

Shopware lädt `Resources/config/routes_overwrite.php` nach den Routen des Kerns; eine Route gleichen Namens ersetzt die
Kern-Route. Die prüfenden Controller rufen danach die Methode des Kern-Controllers (`SystemConfigController`,
`UserController`), damit dessen Logik nicht nachgebaut wird; nur deren Konstruktoren sind `@internal`, die Klassen
nicht. Abgelehnt werden nur Aktionen, die schreiben oder nach außen gehen; lesende Routen (Update prüfen, Store-Listen)
bleiben, weil der Admin sie beim Laden ruft. `RouteContractTest` vergleicht Name, Pfad und Methoden mit dem Kern.

## D19 - Demo-Zugang über eine Positivliste und die ID im Inhalt

Am Benutzer `admin` sind nur Vorname, Nachname, Titel, Sprache, Bild und Zeitzone als einfache Werte frei. Eine
Sperrliste reichte nicht: ein Kind-Datensatz übernimmt den Fremdschlüssel des Elternteils (`accessKeys[].user` ohne ID
schreibt in `admin`). An jedem anderen Datensatz (anderer Benutzer, Rolle, Importzeile) wird abgelehnt, wenn die ID von
`admin` irgendwo im Inhalt steht; eine Zeile, die nur auf `admin` verweist (etwa `createdById`), scheitert dabei mit.
Die Sprache bleibt frei wie Name und Bild.
Der Benutzer wird über den Namen gefunden, den Shopware im Entwicklungsmodus auf der Anmeldeseite vorbelegt.

## D20 - Import über das Ereignis je Datensatz

`ImportExportBeforeImportRecordEvent` gehört zu genau einem Ablauf und trägt die endgültige ID des Datensatzes (das
Profil löst `updateBy` vorher auf). Eine Prüfung an der Route `import-export/process` reichte nicht: der Importer holt
das Profil bei jedem Stapel neu, ein Profil lässt sich zwischen zwei Stapeln auf `user` umstellen. Eine Ausnahme im
Ereignis lässt nur diese Zeile scheitern.

## D21 - Was der Server ablehnt, bietet der Admin nicht an

Der Admin zeigt nach einer Sperre nur seine allgemeine Fehlermeldung. Was der Server immer ablehnt, blendet die
Foundation darum aus: "Installieren" an Erweiterungen (Shopware zeigt es auch bei abgeschalteter Verwaltung) und die
Seite "Webhooks" (Kachel ausgegraut, Seite leer wie Integrationen). Shopwares eigener Hinweis "Erweiterungsverwaltung
eingeschränkt" bleibt stehen. Was ein Besucher teilweise darf, bleibt offen: am eigenen Profil scheitert nur das Ändern
von Benutzername, E-Mail und Kennwort.

## D22 - Funde der Angriffsprobe im Bundle-Demoshop

Ein Bundle-Demoshop mit 3.0.0 (`gesamtprobe/lauf.sh`, Entwicklungsmodus wie live) wurde mit dem Demo-Zugang
angegriffen. Dicht waren: Code über Medien (`.php`, `.phtml`, `.phar`, `.htaccess`, `.user.ini`, HTML, JS; SVG mit
aktivem Inhalt; eine `.jpg` mit PHP-Inhalt wird nur ausgeliefert, nicht ausgeführt), Twig-Ausbrüche in E-Mail- und
SEO-Vorlagen (PHP-Funktionen in `map`/`filter`/`sort`/`reduce`, `source`, `include`, `_self`), Skripte in
Produktbeschreibungen und Textbausteinen (Shopware bereinigt). Geschlossen:
- *Startseiten-Elemente:* über die Datenroute ließ sich `<script>` auf die Startseite setzen. Schreibschutz in den
  eigenen Definitionen (`defineProtections()`), nicht als Erweiterung; alle Fixtures schreiben über `BaseService`.
- *Medien per URL:* Shopwares Entwicklungsmodus setzt `shopware.media.enable_url_validation: false`, der Server holte
  `http://127.0.0.1:8000/admin`. Der Entwicklungsmodus bleibt (kein Cache, Fehlermeldungen sichtbar);
  `MediaUrlValidationPass` setzt nur diesen Parameter zurück, wie D16 im Compiler-Pass.
- *Benachrichtigungen:* `POST /api/notification` schickte allen Admin-Nutzern eine Meldung mit Link; abgelehnt wie die
  übrigen Routen. Die frühere Datenroute gleichen Pfads antwortet zuerst und lehnt selbst ab.
**Bleibt bewusst:** Wartungsmodus, Verkaufskanal aus, Domains ändern schalten die Storefront für alle ab, bis jemand es
zurückschaltet oder der Neuaufbau läuft; der Verkaufskanal bleibt bedienbar wie in einem echten Shop. Fehlerseiten
zeigen im Entwicklungsmodus Stack-Traces mit Serverpfaden (keine Geheimnisse); gewollt, damit Fehler sichtbar sind.

## D23 - Sicherheits-Plugin von Shopware bleibt, wie es ist

Das Sicherheits-Plugin (`SwagPlatformSecurity`) ist in den Live-Shops aktiv und soll nicht bearbeitet werden. Seine Seite
schaltet einzelne Sicherheits-Fixes über `POST /api/_action/swag-security/save-config` direkt in seiner Tabelle
`swag_security_config`: ein Besucher hätte Fixes ausschalten und den Shop gegen bekannte Lücken öffnen können. Gesperrt:
die zwei schreibenden Routen (unter ihren Routennamen, eine Route anderen Namens auf demselben Pfad käme nach der des
Plugins), Einstellungen mit `SwagPlatformSecurity.`, im Admin Karte (Klasse `dvsn-demoshop-foundation-locked`, SCSS),
Kachel und beide Seiten. Lesen (verfügbare Fixes, Update-Stand) bleibt. Der Prüf-Shop von `tests/run.sh` installiert
das Plugin wie live.

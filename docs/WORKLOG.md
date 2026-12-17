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

## 17.12.2026 13:40: Sperren der Administration (3.0.0)

- Lücken im Wegwerf-Shop mit dem Demo-Zugang selbst ausgenutzt (Tabelle in `konzepte/KONZEPT-SPERREN.md`): fremdes Plugin
  hochgeladen, installiert und aktiviert; Foundation über Erweiterungs-Route, Datenroute, `sync` und verschachtelt über
  eine Zahlungsart abgeschaltet; Mailversand und Mailserver über Einstellungen, über den Verkaufskanal und über einen
  Import gesetzt; Benutzer `admin` über das Kennwort und über einen Import (umbenannt, abgeschaltet) ausgesperrt;
  Integration mit Administratorrecht angelegt; über MCP ein Plugin abgeschaltet.
- Gebaut: Shopwares Schalter für die Erweiterungsverwaltung (Compiler-Pass), Schreibschutz für 13 Entities, 33 ersetzte
  Routen in `routes_overwrite.php` (25 abgelehnt, 8 geprüft und weitergereicht), Prüfung der Importzeilen. Version 3.0.0.
- Beim Bau gefunden und mit gesperrt: Schlüssel der Einstellungen vergleicht die Datenbank ohne Groß-/Kleinschreibung und
  Akzente; eigenes Profil und Rollen schreibt Shopware im Systemkontext, verschachtelt an jedem Schutz vorbei; Kinder
  eines Benutzers übernehmen seinen Fremdschlüssel.
- Tests: Unit 110, PHPStan 0, Integration 74 (davon 15 zu den Sperren über HTTP mit dem Demo-Zugang), E2E 16 (davon 4
  neu: Erweiterungsseite ohne Fehler, Einstellung speichert, E-Mail von `admin` abgelehnt, Nachname von `admin` speichert).
- Fixtures mit Admin-Kontext oder tiefen Eingriffen mit der neuen Foundation gebaut (`gesamtprobe/lauf.sh`, Lauf
  `sperren`): Event, Loyalty, Retouren, Mandanten, Shield, Staging ohne Fehler, alle Seiten 200. Performance brach am
  Anlegen ihrer Integration mit `AdminApiSource` ab; Integrationen schreibt seitdem auch der Benutzerkontext (D17).
  Danach kam sie bis zu ihrer Bildprüfung über die öffentliche Adresse, an der sie im Prüf-Container auch mit 2.0.0
  scheitert.
- Live gezählt: nur der Performance-Shop hat Webhooks (157, Shopware-Dienste).
- Offen: `OFFENE-PUNKTE.md`, Abschnitt 3.
- Entschieden und umgesetzt: "Installieren" an Erweiterungen ausgeblendet (SCSS), Kachel "Webhooks" ausgegraut und Seite
  leer (D21). Admin-Paket neu gebaut (`admin-bauen.sh`), E2E 16 von 16 im frischen Shop.

## 17.12.2026 15:30: Angriffsprobe im Bundle-Demoshop

- Bundle-Demoshop mit 3.0.0 gebaut (`lauf.sh dvsnbundle … ansicht 8990`, `KEEP=1`) und mit dem Demo-Zugang angegriffen;
  alle bekannten Angriffe wieder zu. Neu gefunden und geschlossen: Skript auf der Startseite über die Datenroute der
  Startseiten-Elemente, Abruf interner Adressen über den Medien-Upload per URL (Entwicklungsmodus), Benachrichtigung
  mit Link an alle Admin-Nutzer (D22). Bleibt bewusst: Storefront über Wartungsmodus und Verkaufskanal abschaltbar,
  Stack-Traces auf Fehlerseiten.
- Im Bundle-Shop nachgeprüft (Cache geleert, eingehängter Stand): Startseiten-Element 403, Medien-URL auf
  `127.0.0.1`, `172.17.0.1` und `169.254.169.254` mit `CONTENT__MEDIA_ILLEGAL_URL`, Benachrichtigung 403.
- Tests: Unit 112, PHPStan 0, Integration 77.

## 17.12.2026 15:50: Staging mit 3.0.0

- Staging-Demoshop mit 3.0.0 gebaut (`lauf.sh dvsnstaging … staging3 8991`, 6 GB, 2 CPUs, `KEEP=1`). Der Bau der Kopie
  "Beispiel" scheiterte wie mit 2.0.0 in der Vorprüfung: Prüfdatei der Kopie über die Live-Adresse abgerufen, 404 vom
  Live-Server. Mit `APP_URL` auf der lokalen Adresse kam der Bau über die Konsole bis zum Theme der Kopie und scheiterte
  dort am Dienst der Kopie (`token_invalid`, gespeicherte Live-Adresse der Umgebung).
- Im Admin als `admin`: Umgebung "Beispiel" abgebaut (Lauffenster, 4 s), Adresse auf
  `http://foundation-fx-staging3-dvsnstaging.localhost:8991/beispiel` geändert, gebaut: fertig in 56 s, Vorprüfung 16,
  Abschlussprüfung 10 von 10. Kopie mit Foundation 3.0.0 und DvsnStaging 3.0.4, Mailversand aus, `/beispiel/`,
  `/beispiel/en`, `/beispiel/admin` mit 200.

## 17.12.2026 16:00: Version 3.0.1

- Die Nachträge aus der Angriffsprobe (Startseite, Medien-URL, Benachrichtigungen) als 3.0.1; 3.0.0 bleibt auf
  `91a2e3d`, Packagist kennt sie, kein Shop nutzt sie.

## 17.12.2026 14:20: Demoshops mit 3.0.1 neu aufgebaut

- Packagist liefert 3.0.1 (`e1cc395`). Neuaufbau mit `rebuild.sh` auf dem Server, 13:42 bis 14:18, kein zweiter Versuch.
- In allen 59 Shops Foundation 3.0.1 (`plugin:list` je Container); Überwachung (`demoshop-check`) 354 Prüfungen,
  `failed: 0`; Admin-Anmeldung im Browser 59 von 59 OK.

## 17.12.2026 14:50: Sicherheits-Plugin gesperrt (3.0.2)

- Im Live-Shop zeigte die Karte des Sicherheits-Plugins "Konfigurieren" und ein Menü. Seine Seite schaltet
  Sicherheits-Fixes ab (D23). Gesperrt in Oberfläche und API; im Staging-Prüfshop (Plugin aktiv) nachgeprüft: Karte ohne
  Konfigurieren und Menü, Kachel grau, Seite und Konfiguration leer, `save-config` und `clear-container-cache` 403, die
  Konfiguration des Staging-Plugins weiter mit allen Feldern.
- Prüf-Shop von `tests/run.sh` installiert das Sicherheits-Plugin wie live. Tests: Unit 113, PHPStan 0, Integration 77,
  E2E 17 (neu: Karte des Sicherheits-Plugins ohne Konfigurieren und Menü, Kachel grau, Seite und Konfiguration leer).


# Konzept: Sperren im Admin eines Demoshops

Status: umgesetzt in 3.0.0, auf `main`, ohne Tag

## Ausgangslage

Wer einen Demoshop besucht, meldet sich mit dem Benutzer `admin` an. Dieser Benutzer ist Administrator. Shopware prüft
für Administratoren keine Rechte, also darf er über die Admin-API alles, was die Oberfläche kann, und mehr. Die
Foundation blendet im Admin Knöpfe und Seiten aus, zum Beispiel das Hochladen von Erweiterungen, den Mailversand und die
Integrationen. Über die API, die Browser-Konsole oder ein Skript bleiben diese Wege offen.

## Selbst nachgewiesene Lücken (Shopware 6.7.17, Demo-Zugang `admin`)

| Weg | Wirkung |
|---|---|
| `POST /api/_action/extension/upload`, dann `install` und `activate` | eigener PHP-Code läuft im Shop |
| `PUT /api/_action/extension/deactivate/...`, `PATCH /api/plugin/{id}`, `POST /api/_action/sync` | Plugins, auch die Foundation, aus |
| `PATCH /api/payment-method/{id}` mit `plugin: {active: false}` | Plugin aus, verschachtelt über eine andere Entity |
| `POST /api/_action/system-config` und `/batch` | Mailversand an, fremder Mailserver |
| `PATCH /api/sales-channel/{id}` mit `systemConfigs` | Einstellungen verschachtelt über den Verkaufskanal |
| Import/Export mit Profil auf `system_config` | Einstellungen über eine Importdatei |
| Import/Export mit Profil auf `user` | Benutzer `admin` umbenannt und abgeschaltet, kein Besucher kommt mehr hinein |
| `PATCH /api/user/{id}`, `PATCH /api/_info/me` | Kennwort und Benutzername von `admin` geändert |
| `POST /api/integration` | Integration mit Administratorrecht |
| `POST /api/_mcp` (Werkzeug `shopware-entity-upsert`) | beliebige Daten, auch Plugins |
| `POST /api/_action/store/login`, `frw/*` | Shopware-Konto im öffentlichen Shop, Anmeldung am Benutzer `admin` gespeichert |
| `GET /api/_action/update/download-recovery`, `deactivate-plugins` | Installer im öffentlichen Ordner, Plugins aus |

## Lösung

Drei Schichten, alle mit Mitteln, die Shopware dafür vorsieht. Kein Listener auf alle Schreibvorgänge, keine Shopware-Klasse
ersetzt.

1. **Erweiterungen zur Laufzeit aus.** Die Foundation setzt Shopwares Schalter
   `shopware.deployment.runtime_extension_management` auf `false` (Compiler-Pass). Shopware lehnt dann Hochladen,
   Herunterladen, Installieren, Deinstallieren, Entfernen, Aktivieren, Deaktivieren und Aktualisieren selbst mit 403 ab,
   und der Admin blendet diese Knöpfe von sich aus aus. Konsole und Fixtures sind davon nicht betroffen.
2. **Schreibschutz je Entity.** Über `EntityExtension::extendProtections()` bekommen die Entities `plugin`, `app`,
   `app_action_button`, `app_cms_block`, `app_flow_action`, `app_payment_method`, `app_script_condition`,
   `app_template`, `script`, `webhook`, `integration`, `integration_role` und `system_config` den Schreibschutz
   `WriteProtection(Context::SYSTEM_SCOPE)`. Er gilt auf jedem Weg der Admin-API: Datenrouten, `sync`, verschachtelte
   Schreibvorgänge, Import/Export, MCP. Schreiben dürfen nur Konsole, Fixtures und Shopwares Hintergrundarbeit
   (Systemkontext). Die Einstellungsseiten schreiben über `SystemConfigService` an der Datenbank vorbei und bleiben
   bedienbar. Integrationen schreibt auch der Benutzerkontext (eine Fixture legt eine mit Admin-Quelle an); dort
   entsteht eine Integration ohne Rechte.
3. **Ersetzte Routen** über `Resources/config/routes_overwrite.php`, Shopwares Weg, Routen zu ersetzen. Gleicher Name,
   Pfad und dieselben Methoden wie im Kern.
   - Abgelehnt (403): Store-Anmeldung und Ersteinrichtung, Wiederherstellungs-Installer und Plugins-Abschalten des
     Updates, Feature-Flags, App-Geheimnis und Shop-ID, Shopware-Dienste, Nutzungsdaten, Integration anlegen und
     ändern, MCP, Kennwort über die Wiederherstellung.
   - Geprüft, dann an Shopwares Controller weitergereicht:
     - Einstellungen speichern: abgelehnt, wenn ein Schlüssel mit `core.mailerSettings.`, `core.store.`,
       `core.update.`, `core.usageData.`, `core.frw.`, `core.services.` oder `core.app.` beginnt. Alles andere, auch
       jede Plugin-Einstellung, wird gespeichert.
     - Benutzer `admin`: Kennwort, Benutzername, E-Mail, aktiv und Administratorrecht lassen sich nicht ändern, der
       Benutzer lässt sich nicht löschen. Andere Felder und andere Benutzer bleiben frei.
4. **Import.** Ein Datensatz, der den Benutzer `admin` trifft (auch verschachtelt), schlägt beim Import fehl
   (`ImportExportBeforeImportRecordEvent`, nur dieser Ablauf). Die übrigen Zeilen laufen durch.

## Nachträge aus der Angriffsprobe

Startseiten-Elemente nur im Systemkontext, URL-Prüfung beim Medien-Upload wieder an, `POST /api/notification`
abgelehnt (AGENTS-DECISIONS D22).

## Bewusst offen

- Shopwares eigene Schreibschutze bleiben, wie sie sind (`user`, `acl_role`).
- Der Demo-Zugang bleibt Administrator: eine Rolle mit allen Rechten außer den gesperrten lässt sich serverseitig nicht
  vollständig bauen, und `system_config:update` gilt für alle Schlüssel zugleich.
- Lesen bleibt offen: alles, was der Admin zeigt, darf ein Besucher sehen.

## Prüfung

- Unit: Schlüssel- und Feldregeln, Datensatzsuche im Import, jede ersetzte Route hat im Kern denselben Namen, Pfad und
  dieselben Methoden.
- Integration im Wegwerf-Shop über HTTP mit dem Demo-Zugang: jede Lücke der Tabelle oben ist zu, Einstellungen und
  andere Benutzer lassen sich weiter speichern, Konsole und Systemkontext schreiben weiter.
- E2E im Browser: "Meine Erweiterungen" ohne Fehlermeldung, Einstellungsseite speichert.

# DvsnDemoshopFoundation - Entwickler-Leitfaden

> IST-Dokumentation des Plugins - Architektur, Kernkonzepte, Datei-Map, Flows, Konfiguration und Stolperfallen.
> Referenz für künftige Anpassungen. Begründungen: `docs/AGENTS-DECISIONS.md`, Offenes: `docs/OFFENE-PUNKTE.md`.
> Anzeigename: "Demoshop Foundation" - das Grundgerüst eines öffentlichen Demo-Shops für ein Shopware-Plugin: eigene
> Startseite, Rechtsseiten, Testkunde, gesperrte Administration und eine Schnittstelle, über die ein Seed-Skript
> (Fixture) den Shop mit Beispieldaten füllt.

---

## 1. Was macht das Plugin?

Das Plugin macht aus einem frischen Shopware einen öffentlichen Demo-Shop, in dem Besucher ein anderes Plugin
ausprobieren. Es ist für keinen echten Shop gedacht: es ersetzt die Startseite, schaltet den Mailversand ab und sperrt
Teile der Administration.

1. **Startseite aus Elementen.** Die Route `/` (Routenname `frontend.home.page`) zeigt statt der Erlebniswelt eine Folge
   von Elementen aus der eigenen Tabelle: Hinweiskästen, freies HTML und Produktlisten, jeweils in Deutsch und Englisch.
2. **Rechtsseiten.** Impressum und Datenschutz unter `/impressum`, `/datenschutz`, `/imprint`, `/privacy-policy`, verlinkt
   aus einer eigenen Fußzeilen-Kategorie.
3. **Einrichtung beim Installieren.** Mailversand aus, zweite Sprache als Domain (Deutsch an der Wurzel, Englisch unter
   `/en`), Sprache der Administration Deutsch, Testkunde Max Mustermann.
4. **Schutz der öffentlichen Administration.** Vorausgefüllte Anmeldung; Seiten wie Mailer, Store, Integrationen,
   Webhooks, Updates, Nutzungsdaten und Ersteinrichtung sind leer; Erweiterungen lassen sich weder hochladen noch deinstallieren.
   Dieselben Sperren gelten serverseitig an der Admin-API (§2 "Sperren"), auch für Skripte, die Browser-Konsole und MCP.
5. **Hinweise für Besucher.** Roter Hinweis "Demo-Shop" in der Kasse, vorausgefüllte Kundenanmeldung, auf der
   Registrierungsseite der Kasse öffnet sich die Anmeldung von selbst.
6. **Fixture-Schnittstelle.** Drei öffentliche Dienste (`BaseService`, `OrderService`, `VariantService`), die ein
   Seed-Skript über den Container holt, um Kategorien, Produkte, Kunden, Bestellungen, Startseiten-Elemente und weitere
   Beispieldaten anzulegen.

## 2. Mentales Modell / Kernkonzepte

**Fixture-Schnittstelle als Vertrag.** Seed-Skripte holen die Dienste über ihre Service-ID als Zeichenkette
(`$container->get('Dvsn\DemoshopFoundation\Service\BaseService')`) und rufen deren Methoden mit Positionsargumenten.
Service-ID, Methodenname, Parameterreihenfolge, Vorgaben und Rückgabetyp sind deshalb ein Vertrag mit allen
Seed-Skripten; eine Änderung daran bricht Shops, die nicht im selben Repo liegen.

**Startseiten-Element.** Ein Datensatz mit `position` (Reihenfolge), `type` (`alert`, `content`, `products`), `payload`
(sprachunabhängig, JSON) und `translatablePayload` (je Sprache, JSON). Jeder Typ ist eine Klasse unter
`Service/HomeElement/Type/`, die Vorgaben ergänzt; die Vorlage rendert je Typ einen Baustein. Ein neuer Typ ist eine
Klasse mit `HomeElementTypeServiceInterface` und dem Tag `dvsn_demoshop_foundation.home_element_type`, dazu sein Baustein
in der Vorlage. HTML in `content` wird ungefiltert ausgegeben (`|raw`), der Platzhalter
`--timestamp--` wird beim Rendern durch die aktuelle Unix-Zeit ersetzt (Zähler-Bild ohne Cache).

**Platzhalter in Seed-Daten.** `parseArray()` und `parseSql()` ersetzen `product-<Produktnummer>` durch die ID des
Produkts der Live-Version und `language-de`/`language-en` durch die Sprach-IDs (in SQL mit `:` davor und `0x` vor der
ID). Ersetzt wird in Teilzeichenketten, der längste Treffer zuerst, sodass `product-SW10` nie als `product-SW1` gilt.

**Testkunde.** `max@mustermann.de` mit demselben Text als Kennwort, Kundennummer 9999 (`Defaults/DemoCustomer`). Ohne
ausdrücklichen Kunden bauen `getSalesChannelContext()` und `createRandomOrder()` auf ihm auf.

**Sprachen.** Deutsch liegt an der Wurzel-Domain, Englisch unter `/en`. Die Sprach-IDs liefert `getLanguages()` als
Array mit den Schlüsseln `de` und `en`.

**Nachschlagen.** Die Dienste unter `Service/Lookup/` liefern immer denselben Datensatz, auch wenn es mehrere passende
gibt: die älteste Storefront (`createdAt`, dann `id`), den Steuersatz der kleinsten Position, die älteste Regel mit der
Bedingung "immer gültig". Fehlt der Datensatz, werfen sie mit Namen dessen, was fehlt.

**Sperren.** Der Demo-Zugang `admin` ist Administrator, Shopware prüft für ihn keine Rechte. Was ein Demo-Shop behält,
sperrt die Foundation darum serverseitig, in drei Schichten mit Shopwares eigenen Mitteln:
1. *Erweiterungen zur Laufzeit aus:* `ExtensionManagementPass` setzt `shopware.deployment.runtime_extension_management`
   auf `false`; Shopware lehnt Hochladen, Herunterladen, Installieren, Deinstallieren, Entfernen, Aktivieren,
   Deaktivieren und Aktualisieren selbst ab und zeigt im Admin den Hinweis "Erweiterungsverwaltung eingeschränkt".
2. *Schreibschutz je Entity:* 13 Entity-Erweiterungen (`AbstractWriteProtectionExtension`) geben `plugin`, `app` mit
   seinen Teilen (`app_action_button`, `app_cms_block`, `app_flow_action`, `app_payment_method`, `app_script_condition`,
   `app_template`), `script`, `webhook`, `integration`, `integration_role` und `system_config` den Schutz
   `WriteProtection(Context::SYSTEM_SCOPE)`. Schreiben dürfen nur Konsole, Seed-Skripte und Shopwares Hintergrundarbeit;
   jeder Weg der Admin-API (Datenrouten, `sync`, verschachtelt über andere Entities, Import, MCP) bekommt 403.
   Ausnahme `integration`: auch der Benutzerkontext schreibt sie, weil Seed-Skripte sie mit `AdminApiSource` anlegen; so
   entsteht eine Integration ohne Rechte (Administrator-Schalter nur im Systemkontext, `integration_role` gesperrt).
3. *Ersetzte Routen* (`Resources/config/routes_overwrite.php`, gleicher Name, Pfad und dieselben Methoden wie im Kern):
   `RefusalController` lehnt 26 Routen ab (Shopware-Konto und Ersteinrichtung, Installer und Plugin-Schalter des Updates,
   Feature-Flags, App-Geheimnis und Shop-ID, Shopware-Dienste, Nutzungsdaten, Integration anlegen und ändern,
   Benachrichtigungen an alle Admin-Nutzer, MCP, Kennwort der Wiederherstellung) und die zwei schreibenden Routen des
   Sicherheits-Plugins von Shopware (Fixes schalten, Container-Cache leeren; Routennamen des Plugins). `SettingController` und `AdministratorController` prüfen und reichen dann an Shopwares
   Controller weiter: Einstellungen mit den Anfängen aus `Defaults/LockedSettings` werden nicht gespeichert, am
   Benutzer `admin` (`Defaults/DemoAdministrator`) ändern sich nur Name, Titel, Sprache, Bild und Zeitzone, und die zwei
   Routen, die im Systemkontext schreiben (eigenes Profil, Rollen), nehmen keine verschachtelten Daten an.
Dazu lässt `ImportRecordSubscriber` jede Importzeile scheitern, die den Benutzer `admin` erreicht; die eigenen
Startseiten-Elemente (Definition und Übersetzung) schreibt nur der Systemkontext, weil ihr HTML ungefiltert an jeden
Besucher geht; und `MediaUrlValidationPass` schaltet Shopwares Prüfung der Adresse beim Medien-Upload per URL wieder
ein, die der Entwicklungsmodus der Demoshops (`APP_ENV=dev`) abschaltet: private und interne Adressen lehnt Shopware
dann ab (`CONTENT__MEDIA_ILLEGAL_URL`). Antwort einer Sperre
der Foundation: 403 mit einem Code `DVSN_DEMOSHOP_FOUNDATION__LOCKED_*` (`LockedException`).

**Zufall.** Gezogen wird nur in `RandomSelectorService` über `mt_rand()` (Stelle, Zahl, IDs), aus Listen, die bei jedem
Lauf gleich sortiert sind (Produktnummer, Position, Name); ein Wächter-Test hält `mt_rand` aus allen anderen Dateien.
Ein Seed-Skript mit `mt_srand()` bekommt so bei jedem Lauf dieselbe Auswahl, und seine eigenen Züge danach bleiben
gleich.

## 3. Datenmodell

**`dvsn_demoshop_foundation_home_element`** (`HomeElementDefinition`, Entity `HomeElementEntity`):
`id`, `position` (INT, Pflicht), `type` (VARCHAR, Pflicht), `payload` (JSON, Pflicht), `translatablePayload`
(übersetzt), `translations`, `created_at`, `updated_at`.

**`dvsn_demoshop_foundation_home_element_translation`** (`HomeElementTranslationDefinition`):
`dvsn_demoshop_foundation_home_element_id`, `language_id`, `translatable_payload` (JSON), Fremdschlüssel mit
`ON DELETE CASCADE` auf Element und Sprache.

**Elementtypen und Payload-Schlüssel:**

| Typ | `payload` | `translatablePayload` |
|---|---|---|
| `alert` | `type` (`info`, `success`, `warning`, `danger`) | `content` (HTML) |
| `content` | keine | `content` (HTML, `--timestamp--` erlaubt) |
| `products` | `ids` (Produkt-IDs), `listingColumns` (Vorgabe `col-sm-6 col-lg-4 col-xl-3`), `boxLayout` (Vorgabe `standard`) | keine |

Migration: `Migration1711363393` legt beide Tabellen an. `Setup/DataHolder/DbTables.php` nennt beide Tabellen (Kinder
vor Eltern).

## 4. Verzeichnis-/Datei-Map

```
src/
├── DvsnDemoshopFoundation.php                 ★ Hauptklasse: Pfad-Parameter, Compiler-Pass, je Lebenszyklus-Schritt die Klasse aus Setup/
├── Api/Controller/Lock/                       ★ ersetzte Routen der Admin-API: RefusalController, SettingController, AdministratorController
├── Core/Content/HomeElement/                  Entity des Startseiten-Elements (Definition, Entity, Collection)
│   └── Aggregate/HomeElementTranslation/      Übersetzung (Definition, Entity, Collection)
├── Core/Framework/                            Schreibschutz: DataAbstractionLayer/AbstractWriteProtectionExtension, Plugin/, App/ (7), Script/, Webhook/
├── Core/System/                               Schreibschutz: Integration/ (Integration, Rolle), SystemConfig/
├── DependencyInjection/Compiler/              ★ ExtensionManagementPass (Erweiterungen zur Laufzeit aus), MediaUrlValidationPass
├── Migration/Migration1711363393.php          beide Tabellen
├── Service/
│   ├── BaseService.php                        ★ Fixture-Schnittstelle: reicht an die Dienste darunter weiter
│   ├── OrderService.php                       ★ Fixture-Schnittstelle: Zufallsbestellung
│   ├── VariantService.php                     ★ Fixture-Schnittstelle: Demo-T-Shirt um Gelb und Grün ergänzen
│   ├── Catalog/                               Anlegen: Kategorie, Produkt, Produktgruppe "Alle Produkte", Bild, T-Shirt-Varianten, SEO-URLs
│   ├── Checkout/CheckoutNoticeService.php     legt den Hinweis "Demo-Shop" als Meldung in die Sitzung
│   ├── Context/ContextBuilderService.php      Verkaufskanal-Kontext eines angemeldeten Kunden in der Sprache der Domain
│   ├── Customer/CustomerCreatorService.php    Zufallskunde mit deutscher Adresse
│   ├── Defaults/                              Testkunde, Demo-Zugang, gesperrte Einstellungen, Vorgaben für Produkte, Namenslisten, T-Shirt-Varianten
│   ├── HomeElement/                           ★ Startseite: Writer, Loader, Registry der Elementtypen, Type/ (alert, content, products)
│   ├── Lock/                                  ★ Wächter der Sperren: SettingGuard, AdministratorGuard, PayloadInspector, LockedException
│   ├── Lookup/                                Nachschlagen: Sprachen, Storefront, Steuersatz, Regel, letzte Kategorie, Kunde
│   ├── Order/                                 Zufallsbestellung über Warenkorb und Bestell-Route, Position mit Staffelpreis
│   ├── Placeholder/PlaceholderPatcherService  ersetzt product-<Nummer>, language-de, language-en in Seed-Daten und SQL
│   ├── Promotion/PromotionCreatorService.php  Aktion mit Code
│   ├── Random/                                ★ Zufall nur über mt_rand: RandomSelector, Finder für Produkte, Bilder, Regeln
│   └── SalesChannel/SalesChannelCreatorService  zweite deutsche Storefront mit den Sichtbarkeiten der ersten
├── Setup/                                     Lebenszyklus wie in jedem Plugin: Install, Update, Activate, Deactivate, Uninstall
│   ├── Custom/CustomProcessor.php             ★ Einrichtung des Demo-Shops beim Installieren (§5 A)
│   ├── DataHolder/                            leer bis auf DbTables (zwei Tabellen) und Settings (entfernter Schalter)
│   ├── Helper/                                AbstractLifecycle mit allen Diensten, auch denen der Einrichtung
│   └── Processor/                             die allgemeinen Prozessoren (Zusatzfelder, Abläufe, Tabellen …)
├── Struct/                                    Sprachpaar, Entwürfe für Kategorie, Produkt und Aktion, Bestellwunsch, Produkte eines Elements
├── Storefront/
│   ├── Controller/Home/HomeController.php     ★ Route `/` (`frontend.home.page`), ruft `HomePageLoader`
│   ├── Controller/Content/ContentController.php  vier Rechtsseiten, je Route ein Aufruf
│   └── Page/                                  Home/HomePage + HomePageLoader, Content/ImprintPage, PrivacyPolicyPage + ContentPageLoader
├── Subscriber/Core/Content/ImportExport/Event/ImportRecordSubscriber.php  Importzeile an den Benutzer admin scheitert
├── Subscriber/Storefront/Page/Checkout/
│   ├── Confirm/ConfirmNoticeSubscriber.php    Hinweis "Demo-Shop" auf "Bestellung abschließen"
│   └── Finish/FinishNoticeSubscriber.php      Hinweis "Demo-Shop" nach der Bestellung
└── Resources/
    ├── config/                                services.xml mit services/*.xml, routes.xml, routes_overwrite.php (ersetzte Routen)
    ├── app/administration/src/module/         Überschreibungen der Kern-Administration (§8)
    ├── app/storefront/src/                    Skript für die Registrierungsseite der Kasse
    ├── views/administration/index.html.twig   vorausgefüllte Anmeldung der Administration
    ├── views/storefront/                      Startseite, Produktliste, Rechtsseiten, Kundenanmeldung
    ├── product-images/                        fünf T-Shirt-Bilder für `updateTshirt()`
    └── snippet/                               storefront.de-DE.json, storefront.en-GB.json
```

## 5. Die wichtigen Flows

**A) Installation.** `DvsnDemoshopFoundation::install()` → `Setup\Install` (alle Prozessoren; die Datenhalter sind
leer) → `Custom\CustomProcessor::install()`: Mailversand aus (`core.mailerSettings.disableDelivery`) → neue
Wurzel-Kategorie "Katalog #2" mit dem Ordner "Rechtliche Hinweise" und den Link-Kategorien "Impressum" (`/impressum`, en
`/en/imprint`) und "Datenschutz" (`/datenschutz`, en `/en/privacy-policy`), gesetzt als Fußzeile aller aktiven
Storefronts → die zweite Sprache als Domain an der ältesten Storefront (bei Deutsch als Standard `https://<domain>/en`
dazu; bei Englisch die vorhandene Domain auf `/en`, Deutsch an die Wurzel) samt Sprache am Verkaufskanal → Sprache aller
Administrations-Benutzer Deutsch → Testkunde Max Mustermann, geschrieben mit `Context::SKIP_TRIGGER_FLOW`, sodass kein
Ablauf für ihn startet und kein Ablauf umgeschaltet wird. Danach `Setup\Update` mit `INSTALLATION`. Ein Fehler bricht die
Installation ab.

**B) Startseite.** `HomeController::index()` → `HomePageLoader::load()`: Seite aus dem `GenericPageLoader`, Elemente über
`HomeElementLoaderService` nach `position`; je Element holt `HomeElementTypeRegistryService` den Typ (Tag
`dvsn_demoshop_foundation.home_element_type`), und der Typ ergänzt Vorgaben und Inhalt (`ProductsTypeService` lädt die
Produkte als Erweiterung `products`). Seitentitel aus dem Snippet `dvsn-demoshop-foundation.home.meta.title`, Vorlage
`page/dvsn/demoshop-foundation/home/index.html.twig`. Ein unbekannter Typ bricht die Seite ab.

**C) Rechtsseiten.** `ContentController` → `ContentPageLoader` (Seite und Titel), je Route die feste Vorlage
(`imprint-de`, `imprint-en`, `privacy-policy-de`, `privacy-policy-en`), jede mit rotem Demo-Hinweis oben.

**D) Hinweis in der Kasse.** `ConfirmNoticeSubscriber` (`CheckoutConfirmPageLoadedEvent`) und `FinishNoticeSubscriber`
(`CheckoutFinishPageLoadedEvent`) rufen `CheckoutNoticeService::addNotice()`: hat die Anfrage eine Sitzung, kommt der
Snippet-Text `dvsn-demoshop-foundation.home.demoshop-alert` als Meldung `danger` hinein.

**E) Seed-Skript (Fixture).** Holt die drei Dienste über den Container, legt Daten an (`createCategory`,
`createProduct`, `createCustomer`, `parseArray` für eigene Datensätze), ruft `updateTshirt()`, `regenerateSeoUrls()` und
legt zum Schluss die Startseiten-Elemente an (`createHomeElementAlert`, `createHomeElementContent`,
`createHomeElementProducts`).

**F) Zufallsbestellung.** `OrderService::createRandomOrder()` → `OrderCreatorService::create()`: Kontext über
`ContextBuilderService` (Kunde, Vorgabe Testkunde; Verkaufskanal, Vorgabe die Storefront; erste Domain nach Adresse, also
die deutsche Wurzel, und deren Sprache) → so viele Zufallsprodukte wie verlangt, höchstens alle sichtbaren (`ProductFinderService`,
Vorgabe eins bis fünf) → je Produkt eine Position mit Staffelpreis (`LineItemBuilderService`, Menge nach Position, sonst eins bis
fünf) → Warenkorb berechnen → `CartOrderRoute`. Ein Fehler bricht das Seed-Skript ab; `null` kommt nie zurück.

**G) T-Shirt-Varianten.** `VariantService::updateTshirt()` → `VariantCreatorService::addTshirtColours()`: hat
`SWDEMO10005` mehr als sechs Varianten, endet der Aufruf; sonst lädt `MediaCreatorService` die fünf Bilder in die
Medienverwaltung, dann entstehen die Farben Gelb und Grün, drei Farbwerte der Farbgruppe werden korrigiert (über die DAL),
vier Varianten (`SWDEMO10005.7` bis `.10`) kommen dazu und jede Variante bekommt das Bild ihrer Farbe als Titelbild (Daten
in `Defaults/TshirtVariants`).

**H) Sperre an der Admin-API.** Anfrage an eine ersetzte Route → `RefusalController::refuse()` wirft
`LockedException::route()`; oder `SettingController` sammelt die Schlüssel (bei `/batch` je Verkaufskanal) →
`SettingGuardService::lockedKeys()` (Zeichen außer Buchstaben, Ziffern, Punkt, Bindestrich, Unterstrich oder ein Anfang
aus `LockedSettings`, ohne Groß-/Kleinschreibung) → leer: weiter an `SystemConfigController`; oder
`AdministratorController` → `PayloadInspectorService::containsNestedWrite()` (eigenes Profil, Rollen) und
`AdministratorGuardService::changesAdministrator()` (ID des Benutzers `admin` per Name, am eigenen Datensatz nur die
Felder aus `DemoAdministrator::CHANGEABLE_FIELDS` als einfache Werte, an jedem anderen Datensatz die ID von `admin`
nirgends im Inhalt) → weiter an Shopwares `UserController`. Schreibvorgänge der Datenschicht prüft Shopwares
`EntityProtectionValidator` gegen die Schutze der Entity-Erweiterungen.

## 6. Plugin-Konfiguration

Das Plugin hat keine Konfiguration (keine `config.xml`); es wirkt, sobald es installiert ist.

## 7. Plugin-spezifische Stolperfallen

### Einsatz
- **Nie in einem echten Shop installieren** - die Installation baut den Shop um (Startseite, Mailversand, Domains,
  Sprache der Administration), und `Setup\Uninstall` verweigert die Deinstallation immer, auch mit "Daten behalten".
- **Die Startseiten-Route trägt den Namen der Kern-Route** `frontend.home.page`; sie ersetzt Shopwares Startseite, solange
  das Plugin aktiv ist. `routes.xml` lädt alle Controller unter `Storefront/Controller/**/`.

### Sperren
- **Ersetzte Routen gelten nur, solange Shopware dieselbe Route hat.** `routes_overwrite.php` lädt `Api/Controller/` nach
  den Routen des Kerns; eine Route gleichen Namens tritt an die Stelle der Kern-Route. Benennt Shopware eine Route um oder
  ändert den Pfad, schlägt `RouteContractTest` an (Name, Pfad, Methoden, bei den weiterreichenden Routen auch Rechte).
- **Eine ersetzte Route rückt ans Ende der Routen.** Teilt sie Pfad und Methode mit einer früheren Route, antwortet
  die frühere: `POST /api/notification` trifft zuerst Shopwares Datenroute `api.notification.create`, die selbst
  ablehnt (Benachrichtigungen schreibt nur der Systemkontext); Shopwares eigene Route `api.notification` ist so nicht
  mehr erreichbar.
- **Schlüssel der Einstellungen vergleicht die Datenbank ohne Groß-/Kleinschreibung und Akzente** (`utf8mb4_unicode_ci`):
  `CORE.mäilerſettings.HOST` ist dort `core.mailerSettings.host`, und Shopware ersetzt beim Speichern die Zeile. Darum
  vergleicht `SettingGuardService` klein geschrieben und lehnt jedes andere Zeichen als Buchstaben, Ziffern, Punkt,
  Bindestrich und Unterstrich ab.
- **Shopware schreibt das eigene Profil und Rollen im Systemkontext**, an jedem Schreibschutz vorbei; verschachtelte Daten
  (etwa `avatarMedia.paymentMethods[].plugin`) würden so jede Entity erreichen. Diese Routen nehmen darum nur einfache
  Werte und Listen einfacher Werte an (`privileges`).
- **Kind-Datensätze erben den Fremdschlüssel:** `accessKeys[].user` ohne ID schreibt in den Elternbenutzer. Am Benutzer
  `admin` gilt deshalb eine Positivliste einfacher Felder, nicht eine Sperrliste.
- **Geschützte Entities schreibt nur der Systemkontext:** Import und MCP schreiben mit dem Kontext des
  Besuchers im Benutzerkontext (`user`), Datenrouten und `sync` im Kontext `crud`. Ein Seed-Skript, das mit
  `AdminApiSource` Plugins, Apps, Webhooks oder Einstellungen über die DAL schreibt, bekommt 403; über
  `SystemConfigService` bleibt jede Einstellung schreibbar. Integrationen sind ausgenommen: die Performance-Fixture legt
  eine mit `AdminApiSource` an.
- **Geprüft sind Shopwares Routen.** Ein Plugin, das Anfragedaten ungeprüft im Systemkontext schreibt, ginge am
  Schreibschutz vorbei; die Demo-Plugins schreiben im Systemkontext nur selbst gebaute Daten.
- **Der Admin zeigt bei einer Sperre seine eigene Meldung** (etwa "Deine Profilinformationen konnten nicht gespeichert
  werden"); den Grund nennt nur die Antwort der API.
- **"Installieren" an einer nicht installierten Erweiterung** (im Abbild das Sicherheits-Plugin) zeigt Shopware auch bei
  abgeschalteter Verwaltung, ein Klick brächte "Runtime extension management is disabled". Die Foundation blendet den
  Link über SCSS aus (`.sw-extension-card-base__open-extension`, in 6.7.17 nur an diesem Link).
- **Routen anderer Plugins** (Sicherheits-Plugin) ersetzt die Foundation über deren Routennamen, die Symfony aus
  Klasse und Methode bildet (`swag_security_api_config_saveconfig`); `RouteContractTest` kann sie nicht lesen und
  prüft nur Pfad und Methoden gegen die eigene Liste. Ist das Plugin nicht installiert, antwortet die Foundation dort
  mit 403.
- **Die Seite "Webhooks"** gibt es erst ab Shopware 6.7.17 (`sw-settings-webhook-list`, Route
  `sw.settings.webhook.index`); in älteren Versionen bleibt die Überschreibung ohne Wirkung.

### Fixture-Schnittstelle
- **Signaturen sind Vertrag** - Seed-Skripte rufen die Methoden mit Positionsargumenten und lesen die Rückgaben
  (`getLanguages()['de']`, Entities mit `->getId()`). Neue Parameter nur hinten und optional.
- **Gleicher Zufall, gleiche Adresse** - zwei Zufallskunden aus demselben Seed haben dieselbe E-Mail-Adresse; ein
  Shop nimmt sie nur einmal. Wer `mt_srand()` zweimal mit demselben Wert setzt, bekommt beim zweiten Kunden einen Fehler.
- **`getRandomProducts(n)`** liefert n verschiedene Produkte, die der Kunde im Verkaufskanal sehen und kaufen kann (ohne
  eigene Varianten); zeigt der Kanal weniger, alle davon. Seed-Skripte verlangen teils mehr, als ein Kanal zeigt.
- **`createRandomOrder()` wirft bei jedem Fehler**, auch bei einer unbekannten Kunden-ID; der Rückgabetyp bleibt
  `?OrderEntity`, weil Seed-Skripte `?? throw` schreiben.
- **Sprache des Kontexts** - `getSalesChannelContext()` nimmt die erste Domain nach Adresse (die deutsche Wurzel) und
  setzt deren Sprache; Bestellpositionen entstehen deshalb auf Deutsch.
- **`createProduct()`** bekommt eine eigene Bildzeile mit dem Bild des übergebenen oder eines zufälligen Produkts und
  nimmt sie als Titelbild; das Bild bleibt, wenn das andere Produkt gelöscht wird.
- **`createSalesChannel()`** legt eine deutsche Storefront mit den deutschen Textbausteinen der ersten an und kopiert
  deren Sichtbarkeiten in einem Schreibvorgang über die DAL.

### Startseite und Administration
- **`payload.cls`** liest die Vorlage für den Rahmen eines Textes; kein Schreibweg setzt es, das Attribut bleibt leer.
- **`views/administration/index.html.twig`** hängt an den Block `administration_content` des Kerns (`parent()`) ein
  Skript, das `window.startApplication` umschließt und danach `sw-login-login` mit Benutzername und Kennwort überschreibt.
  Die Anmeldeseite lädt keine Plugin-Skripte, darum steht die Vorbelegung in der Vorlage; den Block des Kerns nie
  kopieren, sonst fehlen dessen Ergänzungen (Ladebildschirm, Startwerte).
- **Überschreibungen der Administration** wirken über `computed`, `methods`, leere Blöcke und SCSS; das Admin-Paket unter
  `Resources/public/administration` baut `docs/werkzeug/admin-bauen.sh` (Wegwerf-Container, ohne Sourcemap).

### Build & Befehle
- **Admin-JS:** `docs/werkzeug/admin-bauen.sh` (baut nur dieses Plugin, ohne Installation).
- **Storefront-JS:** `bin/build-storefront.sh` in einem Shop mit installiertem Plugin.
- **Tests:** `tests/run.sh [unit|phpstan|integration|e2e|all]`, nur in Wegwerf-Containern; `tests/run.sh shop` baut nur
  den Wegwerf-Shop und lässt ihn stehen.
- **Cache/Container/Snippets:** `bin/console cache:clear`.

## 8. Bedienung (Storefront + Admin)

**Storefront**
- **Startseite** `/` (en `/en`): Kästen, Texte und Produktlisten in der Reihenfolge der Elemente; Produktliste ohne
  Sortierung und Seitenwechsel.
- **Fußzeile**: "Rechtliche Hinweise" mit "Impressum" und "Datenschutz" (en "Legal information", "Imprint",
  "Privacy policy").
- **Kundenanmeldung**: E-Mail und Kennwort mit `max@mustermann.de` vorausgefüllt, darüber ein Hinweis, dass ein Klick auf
  "Anmelden" genügt.
- **Kasse**: auf der Registrierungsseite öffnet sich der Anmeldebereich von selbst; auf "Bestellung abschließen" und der
  Abschluss-Seite steht der rote Hinweis, dass Bestellungen nicht bearbeitet werden.

**Admin** - kein eigenes Modul, keine Einstellungen mit Wirkung.
- **Anmeldung**: Benutzername und Kennwort vorausgefüllt.
- **Dashboard**: ohne die Banner für Nutzungsdaten und Dienste.
- **Einstellungen**: die Kacheln Nutzungsdaten, Ersteinrichtung, Integrationen, Mailer, Store, Updates, Dienste und
  Webhooks sind ausgegraut; die Seiten Mailer, Store, Integrationen, Nutzungsdaten, Updates, Ersteinrichtung und Webhooks
  bleiben leer, auch über die Adresse.
- **Erweiterungen**: kein Hochladen, keine Reiter Themes, Empfehlungen und Konto; an keiner Erweiterung Installieren,
  Deaktivieren, Entfernen, Deinstallieren oder Aktualisieren; die Store-Seite aktiviert nichts; oben Shopwares gelber Hinweis
  "Erweiterungsverwaltung eingeschränkt".
- **Sicherheits-Plugin von Shopware**: an seiner Karte weder "Konfigurieren" noch Menü, Kachel "Security Plugin" grau,
  seine Seite und seine Konfiguration leer, auch über die Adresse (`locked-extensions.js` nennt die gesperrten
  Erweiterungen).
- **Benutzer `admin`**: Name, Titel, Sprache, Bild und Zeitzone lassen sich ändern; Benutzername, Kennwort, E-Mail, aktiv
  und Administrator nicht, löschen auch nicht. Andere Benutzer und Rollen bleiben frei.
- **Einstellungen**: jede Einstellungsseite und jede Plugin-Konfiguration speichert, außer Mailversand, Shopware-Konto,
  Updates, Nutzungsdaten, Ersteinrichtung, Dienste und Shop-ID der Apps.

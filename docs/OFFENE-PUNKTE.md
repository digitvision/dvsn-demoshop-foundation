# Offene Punkte

Alles, was noch zu tun ist, an einer Stelle; Erledigtes wird gestrichen, mit Datum.

---

## 1. Klickprobe 2.0.0 mit allen 59 Fixtures

Jede Fixture der `compose.yml` mit dem Stand 2.0.0 bauen und im Browser durchklicken (`werkzeug/gesamtprobe/klicken.mjs`,
von `lauf.sh` mit `KLICKEN=1` vor dem Abbau aufgerufen). Die Ergebnisse liegen nur lokal unter
`werkzeug/gesamtprobe/klick-2.0.0/<Dienst>/` (`summary.json`, `klick/result.json`, Bilder); `alle.sh` lässt Dienste mit
Ergebnis aus und setzt beim nächsten Dienst fort.

**Stand 16.12.2026 14:00: 20 von 59 gebaut und geklickt, alle starten.**

- Ohne Fund, alle Prüfungen erfüllt (Startseiten de und en, Impressum über die Fußzeile mit Demo-Hinweis, Links der
  Startseite, Warenkorb, Registrierung mit selbst geöffneter Anmeldung, vorausgefüllte Kundenanmeldung, Kasse mit
  Demo-Hinweis, Bestellung, vorausgefüllte Admin-Anmeldung, Erweiterungen, Einstellungen, Seiten des Plugins,
  Bestellungen): affiliate, bundle, categorypromotion, crossselling, dbcleaner, mandator, productaccessory,
  productfixednet, productoption, productshippingsc, pseudoproduct, quickcart, returnshipment, seller, stockclearance,
  storestock, ticketsystem.
- Neu klicken, der Klickweg war dort noch ohne die heutige Nachbesserung:
  - contextprompt: das Auswahlfenster des Plugins (Land, Währung) lag über jeder Seite und blockierte die Klicks; der
    Klickweg bestätigt so ein Fenster inzwischen mit seinem Hauptknopf.
  - setconfigurator: das erste Kaufprodukt war ein Konfigurator, der ohne Auswahl nicht in den Warenkorb geht (Zweck des
    Plugins); der Klickweg nimmt dann inzwischen ein Produkt der Suche.
- checkoutrule: keine Bestellung, weil das Plugin 1.000 € Mindestbestellwert verlangt (Zweck des Plugins); darum dort auch
  kein Demo-Hinweis der Kasse. Kein Fund.
- Offen, 39: productsubscription, savedcart, pricetimer, promotiondistribution, productauction, liveshopping,
  registrationcode, affiliatemlm, productquestion, productalert, productvariantselection, performance,
  persistentcartcookie, cartoption, productvariantstock, customerbook, productinquiry, guestcustomer, partslist,
  dhltracking, searchbooster, productpromotionexclusion, productshippingexclusion, productrule, categoryrule, cmsrule,
  event, formbuilder, ambassador, checkoutbuilder, gift, projectmanager, personalproduct, shield, loyalty, giftregistry,
  shippingpage, buchhaltung, staging.
- Danach: für jeden Shop das Blatt bauen (`node blatt.mjs klick-2.0.0/<Dienst>/klick`) und jedes Blatt ansehen; bisher
  angesehen nur das Blatt von contextprompt und von checkoutrule Warenkorb und Kasse, alle anderen Blätter fehlen. Jeden Fund, der nicht am Plugin oder am Klickweg liegt, mit der vorigen
  Version gegenprüfen: denselben Dienst mit einem Ordner aus `git archive` des vorigen Tags bauen und klicken.

Fortsetzen (aus `docs/werkzeug/gesamtprobe/`, höchstens zwei Shops gleichzeitig, je 3 CPUs und 3 GB):

```bash
mkdir -p /tmp/foundation-2.0.0 && git archive HEAD | tar -x -C /tmp/foundation-2.0.0
rm -rf klick-2.0.0/dvsncontextprompt klick-2.0.0/dvsnsetconfigurator
KLICKEN=1 PARALLEL=2 PORT_BASE=9500 ./alle.sh /tmp/foundation-2.0.0 klick-2.0.0
```

Bekannte Eigenheiten der Plugins aus einem Klicktest der Live-Shops (11.12.2026), keine Funde der Foundation: customerbook
zeigt im Formular den rohen Schlüssel `general.requiredFields`; pricetimer fehlt ein Symbol in der Suchleiste; staging
antwortet im Dashboard auf `/api/_action/update/check` mit 500 (gesperrter Ausgang des Staging-Demos); productrule führt
nach der Kundenanmeldung keinen Gast-Link mehr.

## 2. Release 2.0.0

Erst nach der Klickprobe: Tag `2.0.0` auf den Release-Commit. Ein Tag gilt in der nächsten Nacht für alle 59 Shops
(D3). Am Morgen danach in allen Shops Überwachung und Anmeldung der Administration im Browser prüfen. Rückweg: die vorige
Version fest in der `compose.yml` eintragen.

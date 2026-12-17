# Entwickler-Dokumentation DvsnDemoshopFoundation

Alles in diesem Ordner ist **interne Arbeitsdokumentation**. Dateipfade in den Dokumenten sind relativ zum
**Plugin-Root**, also eine Ebene über diesem Ordner: `src/Service/...` meint `../src/Service/...`.

---

## Die vier Fragen, und wo sie beantwortet werden

| Frage | Datei |
|---|---|
| **Wie ist es heute gebaut?** | `../AGENTS.md` - der IST-Zustand, für jeden, der das Plugin zum ersten Mal aufmacht |
| **Warum ist es so?** | **`AGENTS-DECISIONS.md`** - die Entscheidungen, die den Code prägen, mit Begründung und Beleg |
| **Was wurde wann gemacht?** | **`WORKLOG.md`** - ein Eintrag je Arbeits- und Prüfschritt, chronologisch, Uhrzeit aus `date` |
| **Was ist noch zu tun?** | **`OFFENE-PUNKTE.md`** - alles Offene an einer Stelle |

**Vor jeder Änderung und jedem Audit zuerst das Register.** Ein Einwand gegen eine dort dokumentierte Entscheidung ist
nur dann ein Befund, wenn er neue Information trägt.

**Pflege bei jedem Arbeitsschritt (parallel zum Code, im selben Commit):**
- `WORKLOG.md`: ein Eintrag je Schritt (was gebaut, was geprüft, was korrigiert).
- `AGENTS-DECISIONS.md`: jede neue Entscheidung, bevor oder während sie gebaut wird.
- `OFFENE-PUNKTE.md`: neue Punkte eintragen, erledigte durchstreichen.
- `../AGENTS.md`: nachziehen, sobald sich der IST-Zustand ändert.
- `konzepte/`: ein Konzept je größerem Vorhaben, jede Datei mit Statuskopf: `KONZEPT-SPERREN.md` (Sperren der
  Administration an der Admin-API).

**Arbeitsort:** entwickelt wird in diesem Repo im Plugin-Ordner von sw67, dort aber **nie installiert** (das Plugin
baut einen Shop um). Getestet wird nur in Wegwerf-Containern aus dem Demo-Abbild `demoshop-env:6.7`, die den Ordner
schreibgeschützt einhängen und danach abgebaut werden.

---

## Werkzeuge (`werkzeug/`)

| Datei | Zweck |
|---|---|
| `admin-bauen.sh` | baut das Admin-Paket dieses Plugins in einem Wegwerf-Container (ohne Installation, ohne Sourcemap) |
| `aufrufe-zaehlen.py` | `python3 -I aufrufe-zaehlen.py <Ordner der Fixtures>`: je Methode der drei Dienste Aufrufe und Fixtures; vor jeder Änderung an der Fixture-Schnittstelle |
| `argumente-zaehlen.py` | `python3 -I argumente-zaehlen.py <Ordner> <Methode>`: Argumentzahl und Umfeld je Aufruf |
| `gesamtprobe/lauf.sh` | baut eine Fixture wie nachts (echte Demo-Adresse, Paket-Feed), die Foundation aus einem eingehängten Ordner; Ergebnis `gesamtprobe/<Lauf>/<Dienst>/summary.json` (nicht in Git) |
| `gesamtprobe/alle.sh` | alle Fixtures der `compose.yml` (oder die genannten), je 3 CPUs und 3 GB, setzt nach einem Abbruch fort; `PORT_BASE` für zwei Läufe nebeneinander |
| `gesamtprobe/auswerten.py` | verdichtet die Rohdaten eines Laufs (Start, Seiten, Texte, Zeilen je Tabelle, Abläufe, Positionen, Routen) |
| `gesamtprobe/vergleichen.py` | zwei Läufe Dienst für Dienst als Markdown-Bericht; `ONLY_BOTH=1` nur Dienste beider Läufe |
| `gesamtprobe/klicken.mjs` | klickt einen Shop durch (Chrome for Testing ohne Fenster): Startseiten, Impressum über die Fußzeile, Links der Startseite, Warenkorb, Registrierung, Testkunde, Kasse mit Demo-Hinweis, Bestellung; Admin-Anmeldung, Erweiterungen, Einstellungen, Seiten des Plugins, erste Bestellung. Bild je Schritt, Fehler je Schritt in `result.json`; mit `KLICKEN=1` ruft `lauf.sh` es vor dem Abbau auf, `KEEP=1` lässt den Shop stehen |
| `gesamtprobe/blatt.mjs` | `node blatt.mjs <Ordner eines Klicklaufs>`: alle Bilder eines Klicklaufs auf einem Blatt, Schritte mit Fund rot |

**Gesamtprobe vor einem Release:** die veröffentlichte Version (`git archive <Tag>`) und der neue Stand je in einen
Ordner, beide mit `alle.sh` bauen, am selben Tag, dann `vergleichen.py`. Jede Abweichung braucht eine Ursache. Bei
Fixtures, die von sich aus nicht jeden Tag gleich bauen, zeigt erst ein zweiter Lauf desselben Stands, ob eine
Abweichung aus der Fixture kommt.

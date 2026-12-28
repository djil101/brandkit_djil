# Brandkit: Projektkontext für Claude Code

Brandkit ist ein Webtool für Selbstständige und kleine Unternehmen (Arbeitstitel, eigenes Produkt).
Es hält die Markenidentität in einem Markenprofil fest, erzeugt daraus ein KI-Briefing zum Kopieren
und prüft Instagram-Posts, die mit externer KI (ChatGPT, Claude, Gemini) erstellt wurden, per Brand-Check.
Brandkit ist **kein Content-Generator**: Es führt durch die eigene Marke und gibt Rückmeldungen.

Kontext: Prototyp im Modul Interaktive Medien 5 (FHGR, HS26), Vorstufe zum Bachelor-Lehrprojekt.
Schlussabgabe 8. Januar 2027: öffentliches GitHub-Repo, funktionierendes Projekt, technische und prozessuale Doku.

## So arbeiten wir zusammen

- Ich (Damiana) verstehe Code, schreibe ihn aber nicht auswendig. **Erkläre, was du tust und warum**,
  kurz und verständlich. Ich muss jede Zeile an der Präsentation erklären können.
- Kleine Schritte: eine Funktion oder ein Screen pro Auftrag. Bei grösseren Aufgaben zuerst einen Plan zeigen.
- Keine grossen Umbauten, keine neuen Frameworks, Bibliotheken oder Build-Tools ohne Rückfrage.
- Halte dich an die bestehenden Muster aus dem IM4-Boilerplate, statt eigene Konventionen einzuführen.
- Wenn etwas unklar ist oder mehrere sinnvolle Wege gibt: fragen statt raten.
- Nach jedem funktionierenden Schritt vorschlagen, was ich committen soll (kurze Commit-Message auf Deutsch).

## Stack und Hosting

- Frontend: HTML, CSS, Vanilla JavaScript (fetch auf JSON-Endpunkte). Kein npm, kein Build-Schritt.
- Backend: PHP mit JSON-API-Endpunkten im Ordner `api/`.
- Datenbank: MariaDB 10.11, Zugriff nur über PDO mit Prepared Statements.
- Login: PHP-Sessions aus dem IM4-Boilerplate (Registrieren, Login, geschützte Seiten).
- Hosting: Hostpoint (FHGR-Server), Website https://brandkit.afopulax.myhostpoint.ch
- Deployment: PhpStorm SFTP-Upload, kein automatisches Deployment. Dateien, die du änderst,
  muss ich selbst hochladen. Weise mich nach Änderungen darauf hin, welche Dateien betroffen sind.
- KI-API für den Brand-Check: **OpenAI Responses API**, Modell `gpt-6.1-terra` (multimodal, Bild und Text).
  Antwort per `json_schema` (`strict`) erzwungen, `store: false`. Gesteuert über einen **niedrigen
  Reasoning-Effort** statt «tiefer Temperatur»: Geprüft am 9.11.2026, `gpt-6.1-terra` lehnt
  `temperature` ab (HTTP 400). `OPENAI_TEMPERATURE` bleibt `null`. Modell, Effort und Temperatur stehen als Konstanten an einer Stelle, nicht im Code
  verteilt, damit der Stabilitätstest Terra und Luna (`gpt-6-luna`) mit denselben Posts vergleichen kann.
  Den API-Aufruf in einer eigenen PHP-Funktion kapseln, damit der Anbieter austauschbar bleibt.
  Der API-Key steht als `$openaiApiKey` in `system/config.php`.

## Projektstruktur

Basis ist das IM4-Boilerplate (Login mit PHP-Sessions). Stand 28. Dezember 2026:

- Seiten im Root (`lang="de-CH"`): `index.html` (S01), `login.html`, `register.html`, `dashboard.html` (S06,
  früher `protected.html`), `onboarding.html` (S04), `vertiefung.html` (S05), `ki-briefing.html` (S08), `brand-check.html` (S09/S10).
  Alle Seiten binden `/favicon.svg` ein (lila Quadrat mit weissem «b»), `index.html` hat zusätzlich eine meta description.
- `.htaccess` im Root: `Cache-Control: no-cache` für HTML, JS und CSS (nach dem SFTP-Upload keine alten Skripte),
  sperrt den Download von `.user.ini`
- `.user.ini` im Root: PHP-Fehler nie im Browser anzeigen, nur ins Fehlerlog (`display_errors = Off`,
  `log_errors = On`). Gilt für alle Unterordner, auf Hostpoint am 28.12.2026 geprüft.
- `docs/`: `prozessdoku.md`, `design/` (Designvorlagen S09/S10 als PNG), `tests/` (Testprotokolle)
- `api/`: JSON-Endpunkte `register.php`, `login.php` (liefert `weiter`: S04, S05 oder Dashboard), `logout.php`,
  `protected.php`, `profile-get.php`, `profile-save.php` (alle `field_key`-Werte, auch für S05), `briefing-get.php` (S08),
  `brand-check.php`
- `js/`: ein Skript pro Seite (`login.js`, `register.js`, `dashboard.js`, `onboarding.js`, `vertiefung.js`,
  `ki-briefing.js`, `brand-check.js`) plus `auth.js`, `header.js`, `logout.js`, `bild-verkleinern.js`,
  `profil-speichern.js` (Profil laden, automatisch speichern, Onboarding-Schritt abschliessen; für S04 und S05),
  `profil-links.js` (Kriterium → Name und Anker der fehlenden Profilangabe; für S06, S08, S09/S10)
- `css/style.css`: einziges Stylesheet
- `system/`: per `.htaccess` gesperrt. `config.php` (nicht im Repo, für Claude gesperrt),
  `config.example.php` (Vorlage ohne echte Werte), `db.sql` (Tabellendefinitionen),
  `profile_fields.php` (Konstante `PROFILE_FIELDS`: erlaubte `field_key`-Werte und ihre Regeln),
  `profile.php` (Profil lesen, prüfen, speichern: Listen pro Feld löschen und neu einfügen in einer Transaktion),
  `brand_check.php` (Profiltext, Prompt füllen,
  Antwort prüfen und vervollständigen), `ki_briefing.php` (KI-Briefing aus der Vorlage), `ki_openai.php` (API-Aufruf), `prompts/` (Prompt-Vorlagen:
  `brand_check_v2.txt`, `brand_check_v3.txt`, `verbesserung_caption_v1.txt`, `verbesserung_bild_v1.txt`, `ki_briefing_v1.txt`)

Konventionen aus dem Boilerplate, bitte beibehalten:
- Jeder Endpunkt bindet `../system/config.php` ein. Die Datei stellt `$pdo` bereit
  (PDO, `ERRMODE_EXCEPTION`, `utf8mb4`).
- Request-Body als JSON (`json_decode(file_get_contents("php://input"), true)`),
  Antwort als JSON mit `status` (`success` oder `error`) und bei Fehlern `message`.
- Session-Keys: `$_SESSION['user_id']` und `$_SESSION['email']`. Nach dem Login
  `session_regenerate_id(true)`. Jeder Endpunkt setzt vor `session_start()` die Session-Cookies
  `httponly` und `samesite = Lax` (`ini_set`). Passwörter mit `password_hash` / `password_verify`.
- Geschützte Seiten laden zuerst `js/auth.js`. Das Promise `authReady` ruft `/api/protected.php` auf,
  leitet bei 401 auf `/login.html` um und liefert sonst `user_id` und `email`.
- Pfade im Frontend sind absolut ab Root (`/api/...`), die Website läuft im Root der Subdomain.
- Jede neue oder geänderte Tabelle auch in `system/db.sql` nachführen.

## Sicherheit und Datenschutz (nicht verhandelbar)

- `system/config.php` enthält DB-Passwort und API-Key. **Nie lesen, nie ausgeben, nie committen.**
  Für Konstanten und Variablennamen gilt `system/config.example.php` (ohne echte Werte).
- `config.php`, `.idea/` und `.vscode/` stehen in `.gitignore` und bleiben dort.
- Der Ordner `system/` ist per `.htaccess` (`Require all denied`) gesperrt. Nichts Öffentliches dort ablegen.
- Alle Datenbankzugriffe mit Prepared Statements. Benutzereingaben serverseitig validieren,
  Ausgaben mit `htmlspecialchars` escapen.
- Geschützte API-Endpunkte prüfen immer zuerst die Session.
- API-Key nur serverseitig in PHP verwenden, nie ins JavaScript oder in eine Antwort an den Browser.
- Technische Fehlergründe (`$e->getMessage()`, PHP-Warnungen) nur ins Fehlerlog (`error_log`), nie an den
  Browser. Die Anzeige regelt `.user.ini` an einer Stelle. Auch der DB-Fehler in `config.php` antwortet nur
  mit `status`/`message` (siehe `config.example.php`). Ausnahme: `BRAND_CHECK_DEBUG = true` (nur für Tests).
- **Bilder aus dem Brand-Check werden nicht dauerhaft gespeichert.** Nur für den API-Aufruf
  verarbeiten und danach löschen.
- **Keine Brand-Check-Historie** im IM5: Dauerhaft gespeichert wird nur das Markenprofil
  (plus angenommene oder abgelehnte Profilvorschläge).
- Keine echten Kund:innendaten, keine erkennbaren Personen in Testdaten. Als Beispielmarke
  «Studio Morgenlicht» (fiktiv, Familien- und Porträtfotografie in Chur) verwenden.

## Screens (gemäss User Flow V1.2 und Wireframes)

| Nr. | Screen | Hinweise |
|---|---|---|
| S01 | Landingpage | Gestaltung gemäss Figma «Landingpage V4» (Hero, «Kennst du das?», «So funktioniert’s», «Ein Blick ins Tool» mit den echten `bc-row`-Klassen, «Für wen», Abschluss-Aufruf, Footer ohne Impressum-Links). Alle Buttons zum Registrieren heissen «Marke erfassen» (Hero, Abschluss, öffentliches Menü in `header.js`) |
| S02 | Registrieren | aus dem Boilerplate |
| S03 | Login | Nach Login je nach `onboarding_status`: kein Profil oder `schnellstart` → S04, `vertiefung` → S05, `abgeschlossen` → S06 |
| S04 | Onboarding Schnellstart | Pflichtfelder; Logo nur als Platzhalter «Logo-Upload folgt später» (Upload nicht im IM5) |
| S05 | Onboarding Vertiefung | alles freiwillig; Karten «Meine Sprache» und «Mein Look», Buttons «Zurück», «Überspringen», «Profil abschliessen» |
| S06 | Dashboard | Begrüssung mit Markenname; bei nicht beurteilbaren Kriterien Hinweis mit den konkreten fehlenden Angaben (keine Prozentanzeige) und Link zum ersten Anker; Karten Markenprofil, KI-Briefing, Brand-Check (Hauptaktion); kein «Tipp der Woche» |
| S07 | Markenprofil bearbeiten | **keine eigene Seite** (Entscheid 8.12.2026): «Markenprofil» führt auf S04 (`onboarding.html`), von dort weiter auf S05 (`vertiefung.html`) |
| S08 | KI-Briefing | Text aus den Profildaten zusammengesetzt (Vorlage, **keine KI nötig**), Kopieren-Button |
| S09 | Brand-Check Eingabe | Upload Bild/Karussell, Caption, Plattform Instagram; Fehlerzustand |
| S10 | Prüfergebnis | Teil A, Teil B, weitere Beobachtungen, verbesserter Prompt; Lade- und Fehlerzustand |
| S11 | Profilvorschlag | **nicht im IM5** (Entscheid 8.12.2026): Prompt v3 liefert keine Profilvorschläge. Ausblick fürs Lehrprojekt |

Flow-Regeln:
- Onboarding-Abbruch speichert einen Profil-Entwurf. Beim nächsten Login geht es dort weiter.
- Unvollständiges Profil: Prüfen bleibt möglich, betroffene Kriterien werden «nicht beurteilbar».
- Fehlerzustände: Eingabe ungültig (Format, Grösse) → Meldung auf S09; KI nicht erreichbar oder
  ungültige Antwort → Fehlerzustand S10, Eingaben bleiben erhalten.
- Die KI ändert das Profil nie selbst: Sie schlägt vor, die Person bestätigt.
- Buttons auf S10: «Post verbessern», «Profil erweitern», «Abschliessen». «Profil erweitern» führt zum
  Bereich des ersten nicht beurteilbaren Kriteriums (sonst auf `/vertiefung.html`), nicht auf ein Overlay.
- Links zu fehlenden Angaben (`PROFILE_PARTS` in `js/profil-links.js`), genutzt für den Hinweis
  «Profil unvollständig» auf S09, «Angabe im Profil ergänzen →» und «Profil erweitern» auf S10,
  «Noch leer» auf S08 und den Profilhinweis auf S06:
  A2 → `/vertiefung.html#satz-duelle`, A3 → `#wortwahl`, A4 → `/onboarding.html#werte`,
  A5 → `/vertiefung.html#farben`, A6 → `#bildsprache`.
- Menüpunkt «Markenprofil» (`js/header.js`) führt auf `/onboarding.html`.
- Mobile ist für S09 und S10 Pflicht, die restlichen Screens sollen mindestens nutzbar sein.

## Markenprofil (Felder)

Pflicht: Markenname, Branche, Angebot in einem Satz, Ansprache (Du/Sie).
Freiwillig: Zielgruppe, Region, Werte (bis 3), Tonalität/Sprachfarbe (inkl. Satz-Duelle),
Hausregeln (Emojis, Mundart, Gendern, Anglizismen), Wortwahl (Lieblingswörter, No-Go-Wörter),
Markenfarben (Hex) inkl. erlaubter Ausnahmen, Bildsprache, Logo.
Jede Angabe kennt ihre Herkunft: selbst festgelegt oder von der KI vorgeschlagen und bestätigt.

Gespeichert in `brand_profile_entries`, eine Zeile pro Angabe (Listen: mehrere Zeilen, `position`
= Reihenfolge). Auswahlwerte werden als lesbares Wort gespeichert (z. B. `herzlich`), nicht als Code.
Erlaubte `field_key`-Werte (gelten auch für `profile_suggestions`):

| field_key | Pflicht | Typ | Werte | Screen | Kriterium |
|---|---|---|---|---|---|
| `markenname` | ja | einzeln | Freitext | S04 | Kontext |
| `branche` | ja | einzeln | Freitext | S04 | Kontext |
| `angebot` | ja | einzeln | Freitext, ein Satz | S04 | A4 |
| `ansprache` | ja | einzeln | `Du`, `Sie` | S04 | A1 |
| `zielgruppe` | nein | einzeln | Freitext | S04 | B2 |
| `region` | nein | einzeln | Freitext | S04 | Kontext |
| `wert` | nein | Liste, max. 3 | eigene Wörter | S04 | A4 |
| `satz_duell` | nein | Liste, 6 | gewählte Sprachfarbe `rot`, `blau`, `gruen`, `gelb`, `position` = Duell 1–6 | S05 | A2 |
| `tonalitaet` | nein | Liste | `locker`, `herzlich`, `fachlich`, `frech`, `ruhig` | S05 | A2 |
| `regel_emojis` | nein | einzeln | `keine`, `wenige`, `viele` | S05 | A1 |
| `regel_mundart` | nein | einzeln | `ja`, `nein` | S05 | A1 |
| `regel_gendern` | nein | einzeln | `Doppelpunkt`, `Binnen-I`, `neutral` | S05 | A1 |
| `regel_anglizismen` | nein | einzeln | `vermeiden`, `wenige`, `erlaubt` | S05 | A1 |
| `lieblingswort` | nein | Liste | einzelne Wörter (Eingabe am Komma getrennt) | S05 | A3 |
| `nogo_wort` | nein | Liste | einzelne Wörter (Eingabe am Komma getrennt) | S05 | A3 |
| `farbe` | nein | Liste | Hex, z. B. `#693DD2` | S05 | A5 |
| `farbe_ausnahme` | nein | Liste | Freitext, z. B. «Themenfarben bei Saisonposts» | – (nicht im IM5, ohne Screen; Code bleibt) | A5 |
| `bildsprache` | nein | Liste | `hell`, `natürlich`, `echte Menschen`, `Detailaufnahmen`, `farbig` | S05 | A6 |

- Logo ist kein `field_key`, sondern `brand_profiles.logo_path` (geplant: S04, SVG oder PNG, max. 5 MB).
  Spalte vorbereitet, Upload nicht im IM5.
- Beispielbilder (Wireframe S05) werden im IM5 **nicht** umgesetzt.
- Satz-Duelle nach den Sprachfarben von Hans-Peter Förster (Verhaltensstil: Rot emotional, Blau rational,
  Grün konservativ, Gelb intuitiv): 6 Duelle, jede Farbe einmal gegen jede andere, beide Sätze sagen
  inhaltlich dasselbe. Die Sätze stehen in `SATZ_DUELLE` (`system/profile_fields.php`) in Du- und Sie-Fassung,
  gespeichert wird nur die gewählte Farbe. Angezeigt und im verbesserten Prompt verwendet wird der Satz
  in der aktuellen Ansprache.
- Sprachfarbe = alle gewählten Farben mit Anzahl, häufigste zuerst (jede Farbe kommt in 3 Duellen vor).
  Erst ab 3 beantworteten Duellen, sonst keine Sprachfarbe (`sprachfarbe_text()` in `brand_check.php`).
  Im Profiltext für den Prompt und im KI-Briefing:
  «Sprachfarbe nach Förster (gewählt in so vielen ihrer 3 Duelle): Rot (emotional) 2, Gelb (intuitiv) 1».
- `onboarding_status` geht nur vorwärts: `schnellstart` → `vertiefung` (S04 abgeschlossen) → `abgeschlossen`
  (S05 abgeschlossen oder übersprungen). `profile-save.php` mit `abschliessen: "schnellstart"` bzw. `"vertiefung"`.
- «Nicht beurteilbar», wenn leer: A2 ohne `tonalitaet` und mit weniger als 3 beantworteten `satz_duell`
  (`SPRACHFARBE_MIN_DUELLE`, dieselbe Schwelle wie bei der Sprachfarbe), A3 ohne `lieblingswort`
  und `nogo_wort`, A4 ohne `wert`, A5 ohne `farbe`, A6 ohne `bildsprache`. A1 ist dank `ansprache`
  immer beurteilbar.

## Brand-Check

- Aktueller Prompt ist **v3**: `system/prompts/brand_check_v3.txt`. Die Konstante
  `BRAND_CHECK_PROMPT_VERSION` in `system/brand_check.php` schaltet zwischen `v3` und `v2` (Stand PoC,
  nur noch für den Vorher-nachher-Vergleich; S10 wird nur für v3 gebaut). Platzhalter `{{MARKENPROFIL}}`
  und `{{CAPTION}}` in PHP ersetzen. Prompts nicht im PHP-Code verstreuen und bestehende Vorlagen nicht
  ohne Rückfrage inhaltlich ändern (Änderungen = neue Version als eigene Datei).
- Kriterien Teil A (Marke): A1 Ansprache und Hausregeln, A2 Tonalität, A3 Wortwahl, A4 Werte,
  A5 Farben, A6 Bildsprache. Urteile: `gruen`, `gelb`, `rot`, `nicht_beurteilbar`.
- Kriterien Teil B (Qualität): B1 Verständlichkeit, B2 Relevanz für die Zielgruppe im Profil,
  B3 Konkret statt behauptet, B4 Glaubwürdigkeit. Urteile: `gruen`, `gelb`, `rot`.
- Ampel-Definition: gelb nur, wenn eine konkrete, umsetzbare Verbesserung benannt werden kann.
  Gelb ist kein Vorsichtsurteil.
- Erwartetes JSON der KI (v3, per `json_schema` erzwungen):

```json
{
  "marke": [{"kriterium": "A1", "urteil": "gruen|gelb|rot|nicht_beurteilbar", "begruendung": "...", "beleg": "..."}],
  "qualitaet": [{"kriterium": "B1", "urteil": "gruen|gelb|rot", "begruendung": "...", "beleg": "..."}],
  "hinweise": [{"kriterium": "A3", "text": "..."}],
  "weitere_beobachtungen": ["..."]
}
```

- Die Antwort serverseitig validieren (alle Kriterien genau einmal, erlaubte Werte). Bei ungültiger
  Struktur einmal neu versuchen, danach Fehlerzustand. Artefakte wie «[cite: 1]» aus Texten entfernen.
- Einzelne ungültige Hinweise lösen keinen neuen Versuch aus: Hinweise zu einem unbekannten Kriterium,
  zu einem Kriterium, das nicht gelb oder rot ist, mit leerem Text oder über 3 Stück werden verworfen,
  geloggt und als `hinweise_verworfen` gezählt (Messgrösse für den Stabilitätstest). Die Zahl steht nur
  mit `BRAND_CHECK_DEBUG = true` im `debug`-Block der Antwort, im Betrieb steht der Schalter auf `false`.
- PHP ergänzt danach zwei Felder, die Antwort an den Browser hat damit dieselben sechs Felder wie bei v2
  (`marke`, `qualitaet`, `hinweise`, `verbesserter_prompt`, `weitere_beobachtungen`, `fehlende_profilangaben`):
  - `fehlende_profilangaben`: Liste von `field_key`-Werten, nur die Felder, die ein «nicht beurteilbar»
    verursachen (Regel im Abschnitt «Markenprofil»), aus dem Profil berechnet.
  - `verbesserter_prompt`: aus Vorlagen zusammengesetzt, nicht von der KI (im Test 9.11.2026 lieferte
    die KI oft einen Prüfauftrag statt einer Überarbeitungsanweisung). Caption-Teil bei Hinweisen zu
    A1–A4 oder B1–B4 (Marke, Ansprache, Ton, Satz-Duelle als Beispiele, Werte, Lieblings- und
    No-Go-Wörter, Hausregeln, Hinweise, Caption, «Erfinde keine Details», Schweizer Hochdeutsch bzw.
    Mundart als Akzent bei `regel_mundart` = `ja`). Bild-Teil bei Hinweisen zu A5 oder A6 (Hinweise,
    Markenfarben, Farb-Ausnahmen, Bildsprache). Leere Profilfelder lassen ihre Zeile weg.
    Keine Hinweise: leerer Text.
- Anzeige im UI: gruen = «Passt», gelb = «Teilweise», rot = «Passt nicht»,
  nicht_beurteilbar = «Nicht beurteilbar» mit Link zur fehlenden Profilangabe.
- **Teil B ist eine zweite Meinung** (im PoC deutlich weniger zuverlässig als Teil A) und wird
  visuell zurückhaltender dargestellt, mit dem Hinweis, dass sie ein Denkanstoss ist.
- Der Brand-Check läuft nur mit `check_bereit` (Schnellstart abgeschlossen, Pflichtfelder komplett), sonst
  HTTP 409 und Karte mit Link zu S04. Kein Rückfall aufs Testprofil.
- Upload: JPG oder PNG, max. 10 MB pro Bild, bis 10 Bilder (Karussell). Nur Instagram.
- Der Browser verkleinert jedes Bild vor dem Upload auf max. 1500 px (lange Seite) und speichert es
  als JPEG. **Das Canvas vorher weiss füllen**, sonst werden transparente PNG-Bereiche schwarz und
  verfälschen A5 Farben. Gesendet wird als `FormData` (multipart), bewusste Ausnahme von der
  Boilerplate-Regel «Request-Body als JSON». Die Antwort bleibt JSON.

## Design

Visuelle Vorlage: Figma-Datei «Brand KI-Content Kit – Wireframes IM5 V1»
(https://www.figma.com/design/V6UWdgEuAlGBJaJwmFUFvc), Seiten «01 · Wireframes Desktop» und
«06 · Landingpage V4». Farben als CSS-Variablen in `:root` anlegen und überall verwenden:

```css
--color-primary: #693DD2;      /* Lila, Buttons und Akzente */
--color-accent: #F2A8D3;       /* Pink */
--color-text: #251742;
--color-text-muted: #6F6680;
--color-bg: #FBFAFD;
--color-surface: #FFFFFF;
--color-surface-tint: #F7F1FF;
--color-border: #E2D7EF;
--color-ok-bg: #D9F3EA;   --color-ok-text: #2A7659;      /* Passt */
--color-warn-bg: #FFF1D6; --color-warn-text: #94631D;    /* Teilweise */
--color-na-bg: #E9E8EF;   --color-na-text: #6A6675;      /* Nicht beurteilbar */
--color-bad-bg: #FBE4E9;  --color-bad-text: #B02A45;     /* Passt nicht, Fehler (Kontrast 5,3:1, WCAG AA) */
```

Schriften (Google Fonts): Nunito (Titel, Labels, Buttons), PT Sans (Fliesstext).
Mindestgrösse für Text 12 px. Kontraste nach WCAG AA prüfen.

## Texte und Sprache

- Alle UI-Texte auf Schweizer Hochdeutsch: **ss statt ß**, Anführungszeichen «».
- Du-Form. Genderneutral, sonst mit Doppelpunkt (Kund:innen).
- Keine Gedankenstriche (—) in UI-Texten.
- Code, Variablen und Kommentare dürfen englisch oder deutsch sein, aber einheitlich pro Datei.

## Offene Punkte

- Prompt v3: 10 Läufe mit `gpt-6.1-terra` zum Vorher-nachher-Vergleich mit v2, dabei `hinweise_verworfen`
  mitzählen (dafür `BRAND_CHECK_DEBUG` vorübergehend auf `true`). **Vorerst zurückgestellt** (Entscheid 8.12.2026).
- Stabilitätstest über die API (dieselben Posts mehrmals prüfen, Abweichungen festhalten).
- Auf dem Server prüfen, dass die alte `protected.html` und `js/protected.js` gelöscht sind (ersetzt durch
  `dashboard.html` und `js/dashboard.js`).
- `system/config.php` auf dem Server: `catch`-Block für den DB-Fehler wie in `config.example.php`
  (nur ins Log, JSON an den Browser). Damiana passt die Datei selbst an.

Bewusst nicht im IM5 (Ausblick Lehrprojekt): S07 als eigene Seite, S11 Profilvorschläge
(`profile_suggestions` vorbereitet), Logo-Upload (`logo_path` vorbereitet), Screen für `farbe_ausnahme`.
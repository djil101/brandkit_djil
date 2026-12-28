<!-- ENTWURF vom 28.12.2026: von Claude aus dem Projektverlauf zusammengestellt, von Damiana zu überarbeiten. Diese Zeile vor der Abgabe löschen. -->

# Brandkit

**Deine Marke. Dein Stil. Auch mit KI.**

Brandkit ist ein Webtool für Selbstständige und kleine Unternehmen, die Instagram-Posts mit KI erstellen
(ChatGPT, Claude, Gemini) und dabei ihre Marke nicht verlieren wollen. Es hält die Markenidentität in einem
Markenprofil fest, macht daraus ein KI-Briefing zum Kopieren und prüft fertige Posts mit einem Brand-Check:
Passt der Post zur Marke, und wie gut funktioniert er?

Brandkit ist **kein Content-Generator**. Die Posts entstehen weiterhin in der KI der Wahl. Brandkit führt
durch die eigene Marke und gibt nachvollziehbare Rückmeldungen.

- **Live:** https://brandkit.afopulax.myhostpoint.ch
- **Kontext:** Projekt im Modul Interaktive Medien 5, Multimedia Production, FH Graubünden (HS26),
  Vorstufe zum Lehrprojekt meiner Bachelorarbeit
- **Prozessdokumentation:** [docs/prozessdoku.md](docs/prozessdoku.md)

---

## Der Kreislauf

```
Markenprofil (S04, S05)  →  KI-Briefing (S08)  →  Post in externer KI erstellen
        ↑                                                     ↓
  fehlende Angaben ergänzen  ←  Prüfergebnis (S10)  ←  Brand-Check (S09)
```

1. **Markenprofil:** Schnellstart mit den Pflichtangaben (Markenname, Branche, Angebot, Ansprache), danach
   freiwillige Vertiefung: Satz-Duelle zur Sprachfarbe nach Hans-Peter Förster, Tonalität, Hausregeln,
   Wortwahl, Markenfarben, Bildsprache. Alles wird automatisch gespeichert.
2. **KI-Briefing:** Aus dem Profil entsteht ein Text, den man zu Beginn eines Chats in ChatGPT, Claude
   oder Gemini einfügt. Er wird aus einer Vorlage zusammengesetzt, ohne KI.
3. **Brand-Check:** Bild oder Karussell und Caption hochladen. Die KI beurteilt den Post anhand des Profils:
   - **Teil A Marken-Ampel:** A1 Ansprache und Hausregeln, A2 Tonalität, A3 Wortwahl, A4 Werte, A5 Farben,
     A6 Bildsprache. Urteile: Passt, Teilweise, Passt nicht, Nicht beurteilbar.
   - **Teil B Zweite Meinung:** B1 Verständlichkeit, B2 Relevanz für die Zielgruppe, B3 Konkret statt
     behauptet, B4 Glaubwürdigkeit. Bewusst zurückhaltend dargestellt, weil weniger zuverlässig
     (siehe Prozessdoku).
   - Dazu Hinweise zu den gelben und roten Kriterien und ein verbesserter Prompt zum Kopieren.
4. **Weiterentwickeln:** Fehlt im Profil eine Angabe, ist das Kriterium «nicht beurteilbar». Ein Link
   führt direkt zum passenden Abschnitt im Profil.

## Screens

| Nr. | Seite | Datei |
|---|---|---|
| S01 | Landingpage | `index.html` |
| S02, S03 | Registrieren, Login | `register.html`, `login.html` |
| S04 | Onboarding Schnellstart | `onboarding.html` |
| S05 | Onboarding Vertiefung | `vertiefung.html` |
| S06 | Dashboard | `dashboard.html` |
| S08 | KI-Briefing | `ki-briefing.html` |
| S09, S10 | Brand-Check: Eingabe, Laden, Ergebnis, Fehler | `brand-check.html` |

S07 (Profil bearbeiten) und S11 (Profilvorschlag) aus dem User Flow sind bewusst nicht umgesetzt,
Begründung in der Prozessdoku.

---

## Technik

| Bereich | Umsetzung |
|---|---|
| Frontend | HTML, CSS, Vanilla JavaScript, kein Framework, kein Build-Schritt |
| Backend | PHP (ab 8.1) mit JSON-Endpunkten in `api/` |
| Datenbank | MariaDB 10.11, Zugriff ausschliesslich über PDO mit Prepared Statements |
| Login | PHP-Sessions, Basis: IM4-Authentication-Boilerplate |
| KI | OpenAI Responses API, Modell `gpt-6.1-terra` (Bild und Text), Antwort per JSON-Schema erzwungen |
| Hosting | Hostpoint (FHGR-Server), Upload per SFTP/FTPS aus PhpStorm |

### Projektstruktur

```
├── index.html, login.html, register.html     Öffentliche Seiten
├── dashboard.html, onboarding.html,          Geschützte Seiten (Login nötig)
│   vertiefung.html, ki-briefing.html,
│   brand-check.html
├── .htaccess                                 Cache-Regel: HTML, JS, CSS immer neu prüfen
├── api/                                      JSON-Endpunkte
│   ├── register.php, login.php, logout.php, protected.php
│   ├── profile-get.php, profile-save.php     Markenprofil lesen und speichern
│   ├── briefing-get.php                      KI-Briefing
│   └── brand-check.php                       Brand-Check (Upload, KI-Aufruf, Ergebnis)
├── js/                                       Ein Skript pro Seite plus gemeinsame Module
│   ├── auth.js, header.js, logout.js
│   ├── profil-speichern.js                   Automatisches Speichern (S04, S05)
│   ├── profil-links.js                       Kriterium → fehlende Profilangabe
│   └── bild-verkleinern.js                   Bilder im Browser verkleinern
├── css/style.css                             Einziges Stylesheet, Farben als CSS-Variablen
├── img/landing/                              Grafiken der Landingpage
├── system/                                   Per .htaccess gesperrt
│   ├── config.example.php                    Vorlage für config.php
│   ├── db.sql                                Tabellendefinitionen
│   ├── profile_fields.php                    Erlaubte Profilfelder, Satz-Duelle
│   ├── profile.php                           Profil lesen, prüfen, speichern
│   ├── brand_check.php                       Profiltext, Prompt, Prüfung der KI-Antwort
│   ├── ki_briefing.php                       KI-Briefing aus Vorlage
│   ├── ki_openai.php                         API-Aufruf (einzige Stelle mit OpenAI)
│   └── prompts/                              Prompt-Vorlagen als Textdateien
└── docs/                                     Prozessdoku, Testprotokolle, Designvorlagen
```

### Datenbank

| Tabelle | Inhalt |
|---|---|
| `users` | E-Mail und Passwort-Hash (aus dem Boilerplate) |
| `brand_profiles` | Ein Profil pro Person, mit `onboarding_status` (`schnellstart` → `vertiefung` → `abgeschlossen`) |
| `brand_profile_entries` | Eine Zeile pro Angabe (`field_key`, `value`, `position`), Listen wie Werte oder Farben mit mehreren Zeilen |
| `profile_suggestions` | Für KI-Vorschläge vorbereitet (S11), im IM5 nicht genutzt |

Welche `field_key`-Werte erlaubt sind und wie sie geprüft werden, steht an einer Stelle in
`system/profile_fields.php`. Listenfelder werden pro Feld in einer Transaktion gelöscht und neu
eingefügt, damit nie ein halber Zustand gespeichert ist.

### API-Endpunkte

| Endpunkt | Methode | Zweck |
|---|---|---|
| `register.php`, `login.php`, `logout.php` | POST | Konto und Session. `login.php` liefert mit, wohin es weitergeht (S04, S05 oder Dashboard) |
| `protected.php` | GET | Prüft die Session, 401 ohne Login |
| `profile-get.php` | GET | Profil, fehlende Pflichtfelder, nicht beurteilbare Kriterien, Satz-Duelle |
| `profile-save.php` | POST | Speichert gesendete Felder nach den Regeln aus `PROFILE_FIELDS`, schliesst Onboarding-Schritte ab |
| `briefing-get.php` | GET | KI-Briefing und Profilübersicht, 409 ohne abgeschlossenen Schnellstart |
| `brand-check.php` | POST (multipart) | 1 bis 10 Bilder (JPG/PNG) und Caption → Prüfergebnis als JSON |

Alle Antworten sind JSON mit `status` (`success` oder `error`) und bei Fehlern `message`.

### Ablauf eines Brand-Checks

1. Der Browser verkleinert jedes Bild auf höchstens 1500 px und speichert es als JPEG. Das Canvas wird
   vorher weiss gefüllt, damit transparente PNG-Flächen nicht schwarz werden und A5 Farben verfälschen.
2. `brand-check.php` prüft Session, Profil (Schnellstart abgeschlossen), Dateitypen (mit `finfo`, nicht
   über die Endung), Grösse und Anzahl.
3. Das Profil wird als Text formatiert und in die Vorlage `system/prompts/brand_check_v3.txt` eingesetzt.
4. `ki_openai.php` schickt Prompt und Bilder an die OpenAI Responses API: niedriger Reasoning-Effort,
   Antwort per `json_schema` (strict) erzwungen, `store: false`.
5. PHP prüft die Antwort: jedes Kriterium genau einmal, nur erlaubte Urteile. Bei ungültiger Struktur
   wird einmal neu versucht, danach gibt es eine Fehlermeldung.
6. PHP ergänzt zwei Teile selbst, ohne KI: die fehlenden Profilangaben (aus dem Profil berechnet) und den
   verbesserten Prompt (aus den Vorlagen `verbesserung_caption_v1.txt` und `verbesserung_bild_v1.txt`).
7. Die Bilder werden nach dem Aufruf verworfen. Gespeichert wird kein Post und kein Ergebnis.

### Sicherheit und Datenschutz

- Zugangsdaten und API-Key nur in `system/config.php`. Die Datei ist in `.gitignore` und war nie im Repo.
- Der Ordner `system/` ist per `.htaccess` (`Require all denied`) von aussen nicht erreichbar.
- Der API-Key wird nur serverseitig in PHP verwendet, nie im JavaScript.
- Prepared Statements für alle Datenbankzugriffe, Passwörter mit `password_hash`.
- Session-Cookies mit `httponly` und `SameSite=Lax` (Schutz gegen CSRF bei den Speicher-Endpunkten).
- Jeder geschützte Endpunkt prüft zuerst die Session. Das Profil wird immer über die Session-User-ID
  geladen, nie über eine ID aus der Anfrage.
- Texte aus der KI-Antwort werden im Browser mit `textContent` eingesetzt, nie mit `innerHTML` (Schutz gegen XSS).
- Bilder werden nicht gespeichert, es gibt keine Brand-Check-Historie. Die Seite weist darauf hin, dass
  der Post zur Prüfung an OpenAI übermittelt wird.

### Einrichten

Voraussetzungen: PHP ab 8.1 mit den Erweiterungen `pdo_mysql`, `curl` und `fileinfo`, MariaDB oder MySQL,
ein OpenAI-API-Key.

1. Repository klonen und alle Dateien in den Webroot der Domain laden.
2. Datenbank anlegen und `system/db.sql` ausführen, zum Beispiel in phpMyAdmin.
3. `system/config.example.php` nach `system/config.php` kopieren und Datenbank-Zugang sowie
   `$openaiApiKey` eintragen.
4. Prüfen, dass `system/.htaccess` und die `.htaccess` im Root mit hochgeladen sind.
5. Website öffnen, Konto registrieren, Onboarding durchlaufen.

### Design

Gestaltung nach den Wireframes und der Landingpage V4 in Figma. Schriften Nunito (Titel, Buttons) und
PT Sans (Fliesstext), Farben als CSS-Variablen in `css/style.css`. Kontraste nach WCAG AA, Mindestgrösse
12 px, alle Funktionen mit der Tastatur bedienbar, auf dem Handy ab 390 px einspaltig.

---

Damiana Daffré · Multimedia Production, FH Graubünden · 2026

<!-- ENTWURF vom 28.12.2026: von Claude aus dem Projektverlauf zusammengestellt. Damiana überarbeitet ihn in eigenen Worten.
     Stellen mit [DEINE …] musst du selbst schreiben. Diesen Kommentar vor der Abgabe löschen. -->

# Prozessdokumentation Brandkit

Interaktive Medien 5 · Multimedia Production · FH Graubünden · HS26 · Damiana Daffré

## 1. Ausgangslage und Fragestellung

Selbstständige und Kleinstunternehmen nutzen KI immer häufiger für ihre Social-Media-Posts. Sie prompten
aber meist ohne Strategie, Ziel und Zielgruppe drauflos. Die Folge: Jeder Post sieht anders aus, es fehlt
ein roter Faden, und die KI-Bilder wirken generisch. Eine Markenagentur können sich viele nicht leisten.

**Fragestellung:** Wie kann ein Webtool Selbstständigen helfen, ihre Markenidentität festzuhalten und
KI-generierte Instagram-Posts so zu prüfen, dass sie zur eigenen Marke passen?

**Zielgruppe:** Dienstleister:innen ohne eigenes Marketing, zum Beispiel aus Beauty, Coiffeur oder
Reisebüro, mit wenig Zeit. Sie nutzen KI bereits für Texte und Grafiken, haben ein Logo und eine
Hausfarbe, aber sonst kaum ein definiertes Erscheinungsbild.

**Versprechen:** «Nach dem Tool weiss ich, wofür meine Marke steht, und kann es jeder KI in einer Minute
mitgeben. Und ich erkenne selbst, wenn ein KI-Post nicht zu mir passt.»

Das Projekt ist die Vorstufe zum Lehrprojekt meiner Bachelorarbeit. Im IM5 ging es darum, die Kernidee
zu testen: Funktioniert der Kreislauf aus Markenprofil, KI-Briefing und Brand-Check?

[DEINE ERGÄNZUNG: Warum dieses Thema für dich? Bezug zu deiner Arbeit mit Djil und als Social Media Managerin.]

## 2. Vorgehen im Überblick

| Datum | Phase | Ergebnis |
|---|---|---|
| 19.10. | Kick-off, Konzept | Idee, Konzept-Interview, Proposal auf Moodle, Fokus auf den Kreislauf statt Lernplattform |
| 20.10. | Setup | Hostpoint (Subdomain, FTP, Datenbank), GitHub-Repo, PhpStorm, Login-Boilerplate aus IM4 |
| 21.10. | Proof of Concept | Brand-Check mit einer realen Testmarke manuell in ChatGPT und Gemini getestet (v1 und v2) |
| 22.10. bis 2.11. | User Flow | FigJam, Version 1 bis 1.2 mit Fehlerfällen und Screen-Nummern S01 bis S11 |
| 3.11. | Wireframes und Look | Wireframes in Figma, Entscheid für eigenes Produkt «Brandkit», Landingpage V4 |
| 9.11. | Start Umsetzung | Feedback Korreferent, CLAUDE.md, Datenbank, Grundlayout, KI-Anbindung, Stabilitätstest, Prompt v3 |
| 23. bis 26.11. | Kern | Brand-Check-Seite S09/S10, Onboarding S04, Login-Weiterleitung, Satz-Duelle S05 |
| 8.12. | Kreislauf komplett | S05 fertig, KI-Briefing S08, Dashboard S06, Landingpage, Umfang gekürzt |
| Dez./Jan. | Abschluss | Aufräumen, Abschluss-Test, Dokumentation |

## 3. Konzept

Die erste Vision war breiter: Onboarding, ein Lernpfad mit Videos und Quizzes und eine Wissensbasis, die
mitwächst. Nach Feedback (Dozent, eigene Reflexion mit ChatGPT) habe ich am 19. Oktober bewusst eingegrenzt:

- **Kein Content-Generator, keine Lernplattform**, sondern ein Markenassistent mit einem Kreislauf:
  Markenprofil → KI-Briefing → Post extern erstellen → Brand-Check → Profil ergänzen.
- **Nur Instagram, nur Social Media**, branchenoffen.
- **Der Brand-Check in zwei Teilen:** A «Passt der Post zur Marke?» und B «Wie gut funktioniert er?».
  Dazu ein vierter Zustand «nicht beurteilbar», damit die KI nichts erfindet, wenn im Profil etwas fehlt.
- **Die KI ändert das Profil nie selbst.** Sie gibt Hinweise, die Person entscheidet.
- **Onboarding in zwei Stufen:** ein kurzer Schnellstart mit wenigen Pflichtfragen, danach freiwillige
  Vertiefung. Statt einer Prozentanzeige konkrete Hinweise, was fehlt.

Der Rat des Dozenten war, zuerst den Workflow an einer Idee zu testen und nicht alles auf einmal umzusetzen.
Darum kam vor dem Programmieren der Proof of Concept.

## 4. Proof of Concept (21. Oktober)

**Ziel:** Bevor ich Zeit ins Programmieren stecke, prüfen, ob eine KI einen Post überhaupt zuverlässig
gegen ein Markenprofil beurteilen kann.

**Vorgehen:** Ich habe für eine reale Testmarke (eine Organisation aus meiner Arbeit, hier anonymisiert)
ein Markenprofil erstellt und fünf Posts selbst nach denselben Kriterien bewertet. Danach habe ich dieselben
Posts mit einem Prompt in ChatGPT und Gemini prüfen lassen und die Urteile verglichen.

**Ergebnisse:**
- Prompt v1, ChatGPT: 34 von 50 Urteilen gleich wie meine (68 %).
- Prompt v2 (Ampel genauer definiert, «Gelb ist kein Vorsichtsurteil»): ChatGPT 26/40, Gemini 27/40.
- **Teil A (Marke) stimmte zu 75 bis 79 % überein, Teil B (Qualität) nur zu 50 %.**
- Zusatztest bestanden: Fehlen Farben und Bildsprache im Profil, urteilt die KI «nicht beurteilbar» und
  erfindet nichts.
- Eigene Beobachtung: Beim Post, den ich selbst gestaltet hatte, war ich am wenigsten streng.

**Entscheid:** Die Kernidee trägt. Teil B wird im Tool als «zweite Meinung» dargestellt, nicht als
gleichwertiges Urteil.

Der Prompt v2 aus dem Proof of Concept ist als [brand_check_v2.txt](prompts/brand_check_v2.txt) dokumentiert.

[DEINE ERGÄNZUNG: Was hat dich am PoC überrascht?]

## 5. User Flow und Wireframes

Den User Flow habe ich in FigJam in drei Versionen erarbeitet. Version 1.2 ergänzte nach einem Review
die Fehlerfälle (Upload ungültig, KI nicht erreichbar), den Abbruch im Onboarding, einheitliche Namen und
die Screen-Nummern S01 bis S11, die ich danach bis in den Code durchgezogen habe.

Für die Wireframes habe ich mit einem KI-Entwurf in Figma gestartet und ihn danach überarbeitet. Wichtige
Entscheide:
- **Eigenes Produkt «Brandkit»** statt eines Djil-Produkts, mit eigenem Look (Lila und Pink, Nunito und
  PT Sans). Eine Verknüpfung mit Djil bleibt später möglich. «Brandkit» ist ein Arbeitstitel, weil es
  bereits eine eingetragene Marke mit diesem Namen gibt.
- **Teil B ohne Ampel-Urteil:** In S10 zeige ich bei Teil B nur Kriterium und Begründung, keine Farbe.
  Später durch den Stabilitätstest bestätigt (B2 nur 5/10 stabil).
- **Zustände als eigene Screens:** Laden, Fehler und mobile Ansichten von S09 und S10.
- **Fiktive Beispielmarke** «Studio Morgenlicht» in allen Entwürfen statt realer Kundendaten.

Am 9. November habe ich User Flow und Wireframes dem Korreferenten gezeigt. Er hat grünes Licht gegeben.

### Designvorlagen

Die Vorlagen für den Brand-Check (S09 und S10) liegen als Bilder im Ordner `docs/design/`:

- S09 Eingabe: [Desktop](design/S09_eingabe.png), [Fehlerzustand](design/S09_fehler.png), [Mobile](design/S09_mobile.png)
- S10 Prüfergebnis: [Ergebnis](design/S10_ergebnis.png), [Laden](design/S10_laedt.png),
  [KI nicht erreichbar](design/S10_ki_fehler.png), [Mobile](design/S10_mobile.png)

## 6. Umsetzung

### Arbeitsweise
Programmiert habe ich mit **Claude Code im Terminal von PhpStorm**. Damit das nachvollziehbar bleibt,
habe ich folgende Regeln eingeführt:
- Eine **CLAUDE.md** im Repo mit Stack, Sicherheitsregeln, Screens, Datenmodell und Sprachregeln. Sie ist
  gleichzeitig die laufende technische Entscheidungsliste.
- **Zuerst ein Plan, dann Code.** Jeden Plan habe ich geprüft, Ergänzungen eingefordert und erst danach
  freigegeben.
- **Kleine Schritte mit je einem Commit**, nach jedem Schritt Upload und Test im Browser.
- **Sperren für sensible Dateien:** `config.php` mit API-Key und Datenbank-Passwort ist für Claude Code
  gesperrt.

### Reihenfolge: Risiko zuerst
Ich habe nicht mit der Landingpage angefangen, sondern mit dem Brand-Check, weil dort am meisten offen war
(Bilder an die API, Upload-Grenzen, gültiges JSON, Stabilität). Dafür habe ich zuerst ein fixes Testprofil
verwendet und erst danach die Profilseiten gebaut. Die Landingpage kam am Schluss.

### Wichtige technische Entscheide

| Entscheid | Begründung |
|---|---|
| Hosting auf dem FHGR-Server statt eigener Domain | Vorgabe des Moduls |
| Login mit Konto statt persönlichem Bearbeitungslink | Das Boilerplate brachte einen sicheren Login mit, der Flow wurde einfacher |
| Kopfzeile per JavaScript statt PHP-Include | Passt zur Architektur aus statischem HTML und JSON-API |
| OpenAI `gpt-6.1-terra` statt `gpt-6-luna` | Modellvergleich, siehe Kapitel 7 |
| Keine Temperatur, niedriger Reasoning-Effort | Das Modell lehnt `temperature` ab (HTTP 400 im ersten Test) |
| Bilder im Browser verkleinern (1500 px), weiss hinterlegen | Upload-Grenzen, Kosten, transparente PNG würden schwarz |
| Upload als `FormData` statt JSON | Bilder bleiben kleiner, PHP prüft echte Dateien mit `finfo` |
| Verbesserter Prompt aus PHP-Vorlage statt von der KI | Die KI lieferte oft einen Prüfauftrag statt einer Anweisung, siehe Kapitel 7 |
| Hinweise der KI mit Kriterium | Ermöglicht getrennte Caption- und Bild-Teile im verbesserten Prompt |
| Fehlende Profilangaben in PHP berechnen | Zuverlässig, und Links führen direkt zum richtigen Feld |
| KI-Briefing ohne KI | Eine Vorlage reicht, kostet nichts und ist immer gleich zuverlässig |
| Automatisches Speichern im Onboarding | Auch wer den Tab schliesst, verliert höchstens ein Feld |
| Cache-Regel in `.htaccess` | Nach Uploads liefen im Browser noch alte Skripte |

### Satz-Duelle nach Förster
Für die Sprache der Marke wollte ich nicht einfach nach Adjektiven fragen. Ich habe darum die vier
Sprachfarben von Hans-Peter Förster aus dem Modul Corporate Wording genutzt: Rot (emotional),
Blau (rational), Grün (konservativ), Gelb (intuitiv).
- **Sechs Duelle:** jede Farbe tritt genau einmal gegen jede andere an. Beide Sätze eines Duells sagen
  inhaltlich dasselbe, nur in einer anderen Farbe, damit nach dem Ton und nicht nach dem Inhalt gewählt wird.
- **Gespeichert wird die Farbe, nicht der Satz.** So passen die Beispielsätze automatisch zur Ansprache
  (Du oder Sie), auch wenn diese später geändert wird.
- **Keine «Siegerfarbe»:** Ins Briefing und in den Prompt kommen alle gewählten Farben mit ihrer Anzahl.
  Eine Gleichstand-Regel wäre willkürlich gewesen. Unter drei beantworteten Duellen gibt es keine Sprachfarbe.

[DEINE ERGÄNZUNG: Wie hast du die Sätze der Duelle formuliert und überprüft?]

### Kürzungen am Umfang (8. Dezember)
Nach der Coaching-Phase habe ich den Umfang bewusst gekürzt, damit der Kern bis zur Abgabe fertig wird:
- **S07 Profil bearbeiten** ist keine eigene Seite. Die Onboarding-Seiten S04 und S05 speichern ohnehin
  automatisch und können alles, was S07 können müsste.
- **S11 Profilvorschlag** kommt ins Lehrprojekt. Prompt v3 liefert keine Profilvorschläge, dafür wären ein
  neuer Prompt-Teil, neue Tests und eine neue Oberfläche nötig gewesen. «Profil erweitern» führt stattdessen
  zur fehlenden Angabe.
- **Nicht umgesetzt:** Logo-Upload, Beispielbilder für die Bildsprache, Lernimpulse über den einen
  Infotext hinaus, Tipp der Woche.

## 7. Tests

### Stabilitätstest und Modellvergleich (9. November)
Derselbe Post (ein Bild, dieselbe Caption, fiktives Testprofil) wurde je zehnmal geprüft. Das Profil
enthielt zwei absichtliche Prüfsteine: Die Bildsprache fehlte (A6 muss «nicht beurteilbar» sein), und die
Caption enthielt ein No-Go-Wort (A3 muss gelb oder rot sein).

| | gpt-6.1-terra | gpt-6-luna |
|---|---|---|
| A1, A2, A3, A6, B1 | 10/10 gleich | 9 bis 10/10 |
| A4 Werte | 7/10 | 9/10 |
| A5 Farben | 9/10 | 6/10 |
| B2 Relevanz | 5/10 | 6/10 |
| B3, B4 | 10/10 | 8 bis 9/10 |
| Verbesserter Prompt brauchbar | 7/10 | 0/10 |

Ein Gegentest mit einem Neonbild statt der ruhigen Szene ergab bei A5 «Passt nicht» statt «Passt».
Die KI erkennt Farbabweichungen also tatsächlich.

**Folgerungen:**
- Teil A ist verlässlich, Teil B bestätigt den PoC: B2 ist bei identischem Post ein Münzwurf.
- Entscheid für Terra: Luna ist nicht schneller, nur günstiger, schwankt aber bei A5.
- Der verbesserte Prompt scheiterte bei beiden Modellen, weil die KI im selben Schritt prüfen und einen
  Prompt für eine andere KI schreiben sollte. Darum entsteht er seit Prompt v3 aus einer Vorlage.
- Antwortzeit 12 bis 18 Sekunden. Über einen Handy-Hotspot dauerte es bis 88 Sekunden, das lag am Upload.

Rohdaten und Tabellen: [docs/tests/2026-11-09_stabilitaet_modellvergleich.md](tests/2026-11-09_stabilitaet_modellvergleich.md)

### Prompt v3
Änderungen gegenüber v2: klare Perspektive («du» ist die Markeninhaberin), A4 nur noch Werte (Abgrenzung
zu B3), B2 schärfer definiert, Hinweise mit Kriterium, kein verbesserter Prompt mehr von der KI.
**Ein Vorher-nachher-Test mit zehn Läufen ist noch offen.** Ich habe ihn zugunsten der Umsetzung
zurückgestellt. Ob v3 die Stabilität von A4 und B2 verbessert, ist darum nicht belegt.

### Funktionstests
[DEIN ABSCHLUSS-TEST: Durchgang mit neuem Konto, Registrieren bis Brand-Check, Desktop und Handy,
mit Screenshots. Dazu der ganze Kreislauf: Briefing in ChatGPT einfügen, Post erstellen lassen, mit
dem Brand-Check prüfen.]

## 8. Arbeit mit KI

| Werkzeug | Wofür |
|---|---|
| Claude (Chat) | Konzept schärfen, PoC auswerten, Wireframe-Entwurf in Figma, Pläne von Claude Code prüfen, Entwurf dieser Doku |
| Claude Code (PhpStorm) | Programmieren nach Plänen, die ich freigegeben habe |
| ChatGPT | Feedback zum Konzept, erster User Flow, Gestaltung und Texte der Landingpage |
| Gemini | Vergleich im Proof of Concept |
| OpenAI API | Teil des Produkts: der Brand-Check selbst |

Was ich selbst entschieden und gemacht habe:
[DEINE REFLEXION, zum Beispiel:
- Welche Entscheide kamen von dir, wo hast du KI-Vorschläge verworfen oder korrigiert?
- Wo war die KI hilfreich, wo hat sie Fehler gemacht, die du erst beim Testen gefunden hast
  (z. B. Gleichstand-Regel bei der Sprachfarbe, Fokusrahmen, Link auf eine nicht vorhandene Seite)?
- Wie hast du sichergestellt, dass du den Code verstehst und erklären kannst?
- Was würdest du beim nächsten Mal anders machen?]

## 9. Grenzen und Ausblick

**Grenzen des Prototyps:**
- Getestet mit einer fiktiven Testmarke und KI-generierten Bildern, noch nicht mit der Zielgruppe.
- Prompt v3 nicht systematisch getestet (siehe Kapitel 7).
- Teil B bleibt unzuverlässig und ist darum nur eine zweite Meinung.
- Nur Instagram, nur Bild und Caption, keine Videos.
- Konto und Profil lassen sich noch nicht selbst löschen.
- Bilder gehen zur Prüfung an OpenAI in den USA. Darauf weist die Seite hin, eine Datenschutzerklärung fehlt.

**Ausblick ins Lehrprojekt:**
- S11 Profilvorschläge: Die KI schlägt Ergänzungen vor, die Person bestätigt (Tabelle ist schon vorbereitet).
- Usability-Tests mit Selbstständigen aus der Zielgruppe.
- Lernimpulse und eigene Lernvideos rund um Marke und KI.
- Logo-Upload, Beispielbilder für die Bildsprache, weitere Plattformen.
- Erneuter Stabilitätstest mit Prompt v3 und mehreren Testmarken.

## 10. Fazit

[DEIN FAZIT: Hat sich die Kernidee bestätigt? Was nimmst du ins Lehrprojekt mit?]

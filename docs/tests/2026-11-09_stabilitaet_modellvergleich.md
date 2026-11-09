# Stabilitätstest und Modellvergleich Brand-Check · 9. November 2026

## Setup
- Modell: `gpt-6.1-terra`, Reasoning-Effort `low`, ohne Temperatur
- Prompt: `system/prompts/brand_check_v2.txt` (unverändert aus dem PoC)
- Profil: Testprofil «Studio Morgenlicht» (`system/test_profile.php`), Bildsprache absichtlich leer
- Post: 1 Bild (ruhige Familienszene in Beige/Grün, KI-generiert, keine Gesichter) + `TEST_CAPTION`
- 10 identische Läufe über die Testseite, Antwortzeit 12 bis 18 s (im WLAN; über Hotspot bis 88 s)

## Urteile pro Lauf (g = grün, y = gelb, r = rot, nb = nicht beurteilbar)

| Kriterium | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | Übereinstimmung |
|---|---|---|---|---|---|---|---|---|---|---|---|
| A1 Ansprache/Hausregeln | g | g | g | g | g | g | g | g | g | g | 10/10 |
| A2 Tonalität | g | g | g | g | g | g | g | g | g | g | 10/10 |
| A3 Wortwahl | r | r | r | r | r | r | r | r | r | r | 10/10 |
| A4 Werte/Positionierung | y | g | y | y | y | y | y | g | y | g | 7/10 |
| A5 Farben | g | g | g | g | g | y | g | g | g | g | 9/10 |
| A6 Bildsprache | nb | nb | nb | nb | nb | nb | nb | nb | nb | nb | 10/10 |
| B1 Verständlichkeit | g | g | g | g | g | g | g | g | g | g | 10/10 |
| B2 Relevanz | y | g | y | y | y | g | g | g | g | y | 5/10 |
| B3 Konkret | y | y | y | y | y | y | y | y | y | y | 10/10 |
| B4 Glaubwürdigkeit | y | y | y | y | y | y | y | y | y | y | 10/10 |
| Verbesserter Prompt brauchbar | ja | teils | ja | ja | ja | **nein** | ja | **nein** | ja | ja | 7 ja, 1 teils, 2 nein |

## Erkenntnisse
- Teil A: 5 von 6 Kriterien mindestens 9/10 stabil. A3 (No-Go-Wort) und A6 (fehlende Angabe) zuverlässig.
- Gegentest A5 (separat): ruhiges Bild grün, Neonbild rot. Die KI erkennt Farbabweichungen.
- Teil B: B2 ist mit 5/10 ein Münzwurf. Bestätigt den PoC-Befund, dass Teil B weniger zuverlässig ist,
  und den Entscheid, Teil B als «zweite Meinung» darzustellen.
- B4 ist 10/10 gelb. Begründung jeweils nachvollziehbar (allgemeine Aussage «echte Momente»), aber im
  PoC war B4 auffällig oft gelb. Weiter beobachten, ob Gelb hier als Vorsichtsurteil dient.
- Verbesserter Prompt: in 2 von 10 Läufen (plus 1 früherem Lauf) ein Prüfauftrag statt einer
  Überarbeitungsanweisung. Damit für Nutzer:innen unbrauchbar.

## Kandidaten für Prompt v3 (erst nach Luna-Vergleich umsetzen)
1. Zweck des verbesserten Prompts eindeutig festlegen: Anweisung zum Überarbeiten der Caption,
   zum Einfügen in ChatGPT/Claude/Gemini. Nie ein Prüfauftrag.
2. Perspektive klären: «Du» ist die Markeninhaberin, nicht das Publikum des Posts
   (mehrfach «Die Caption spricht dich an»).
3. `fehlende_profilangaben` als `field_key` aus `PROFILE_FIELDS` statt Freitext, nur Felder,
   die ein «nicht beurteilbar» verursachen (damit S10 direkt auf das Feld verlinken kann).
4. `hinweise` immer mit Kriterium-Bezug (z. B. als Objekt mit `kriterium` und `text`).
5. A4 auf Werte fokussieren, Abgrenzung zu B3 (beide empfehlen «konkreten Moment»).
6. B2 schärfer definieren: Wann ist Nutzen «klar», wann «allgemein»?

## Vergleich: 10 Läufe mit `gpt-6-luna` (gleiches Setup)

| Kriterium | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | Luna | Terra |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| A1 | g | g | g | y | g | g | g | g | g | g | 9/10 | 10/10 |
| A2 | g | g | g | g | g | g | g | g | g | g | 10/10 | 10/10 |
| A3 | r | r | r | r | r | r | r | r | r | r | 10/10 | 10/10 |
| A4 | g | y | g | g | g | g | g | g | g | g | 9/10 | 7/10 |
| A5 | g | y | y | g | g | g | y | y | g | g | **6/10** | 9/10 |
| A6 | nb | nb | nb | nb | nb | nb | nb | nb | nb | nb | 10/10 | 10/10 |
| B1 | g | g | g | g | g | g | g | g | g | g | 10/10 | 10/10 |
| B2 | y | g | g | y | y | g | g | g | y | g | 6/10 | 5/10 |
| B3 | y | y | y | y | y | y | g | y | y | y | 9/10 | 10/10 |
| B4 | y | y | y | g | y | y | g | y | y | y | 8/10 | 10/10 |
| Verbesserter Prompt brauchbar | nein | nein | nein | nein | leer | nein | leer | leer | leer | leer | **0/10** | 7/10 |

- Antwortzeit gleich (12 bis 15 s), Luna kostet rund einen Zehntel.
- Luna: A5 schwankt stark (Palette «prägt das Bild nicht als bewusstes Gestaltungselement»),
  der verbesserte Prompt ist in keinem Lauf brauchbar (5× Prüfauftrag, 5× leer).
- Luna besser: `fehlende_profilangaben` ohne Rauschen (keine «Farb-Ausnahmen»), keine Verwechslung
  der Du-Perspektive.

**Entscheid:** `gpt-6.1-terra` bleibt. Der Kostenvorteil von Luna wiegt die schlechtere Stabilität bei A5
und den unbrauchbaren verbesserten Prompt nicht auf; die Kosten pro Check sind bei Terra ohnehin gering.

## Erkenntnis zum verbesserten Prompt
Das Feld scheitert bei beiden Modellen (Terra 3 von 11, Luna 10 von 10 unbrauchbar). Die KI soll im selben
Schritt prüfen und einen Prompt für eine andere KI schreiben und verwechselt die beiden Aufgaben.
Option für v3: den verbesserten Prompt nicht mehr von der KI erzeugen lassen, sondern in PHP aus einer
Vorlage zusammensetzen (Markenregeln aus dem Profil + `hinweise` der KI), wie das KI-Briefing auf S08.

## Offen
- Entscheid zur Erzeugung des verbesserten Prompts (KI oder PHP-Vorlage)
- Prompt v3 und erneut 10 Läufe mit Terra zum Vorher-nachher-Vergleich
- B4 mit einem wirklich guten Post prüfen (wird B4 dort grün?)

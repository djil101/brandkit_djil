<?php
// profile_fields.php
// Alle erlaubten field_key-Werte für brand_profile_entries und profile_suggestions.
// Quelle: CLAUDE.md, Abschnitt «Markenprofil (Felder)». Bei Änderungen beide Stellen nachführen.
//
// Pro Feld:
//   label     Bezeichnung für den Prompt-Text und später für die Oberfläche (S07)
//   required  true = Pflichtfeld (Profil gilt sonst als unvollständig)
//   list      true = mehrere Zeilen erlaubt (eine pro Eintrag), false = genau ein Wert
//   max       höchstens so viele Einträge (bei Einzelwerten immer 1)
//   format    'text'    = Freitext
//             'hex'     = Farbcode wie #693DD2
//             'auswahl' = nur Werte aus 'options' erlaubt
//   options   erlaubte Werte, nur bei format 'auswahl'
//   criterion Brand-Check-Kriterium, das dieses Feld braucht (null = nur Kontext)

const PROFILE_FIELDS = [
    // ---------- S04 Schnellstart ----------
    'markenname' => [
        'label' => 'Markenname',
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'branche' => [
        'label' => 'Branche',
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'angebot' => [
        'label' => 'Angebot',
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => 'A4',
    ],
    'ansprache' => [
        'label' => 'Ansprache',
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['Du', 'Sie'],
    ],
    'zielgruppe' => [
        'label' => 'Zielgruppe',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => 'B2',
    ],
    'region' => [
        'label' => 'Region',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'wert' => [
        'label' => 'Werte',
        'required' => false, 'list' => true, 'max' => 3, 'format' => 'text', 'criterion' => 'A4',
    ],

    // ---------- S05 Vertiefung: Meine Sprache ----------
    // Gespeichert wird pro Duell die gewählte Sprachfarbe, position = Nummer des Duells (1 bis 6).
    // Die Sätze selbst stehen in SATZ_DUELLE (unten), die Sprachfarbe berechnet brand_check.php.
    'satz_duell' => [
        'label' => 'Sprachfarbe nach Förster',
        'required' => false, 'list' => true, 'max' => 6, 'format' => 'auswahl', 'criterion' => 'A2',
        'options' => ['rot', 'blau', 'gruen', 'gelb'],
    ],
    'tonalitaet' => [
        'label' => 'Tonalität',
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'auswahl', 'criterion' => 'A2',
        'options' => ['locker', 'herzlich', 'fachlich', 'frech', 'ruhig'],
    ],
    'regel_emojis' => [
        'label' => 'Emojis',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['keine', 'wenige', 'viele'],
    ],
    'regel_mundart' => [
        'label' => 'Mundart',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['ja', 'nein'],
    ],
    'regel_gendern' => [
        'label' => 'Gendern',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['Doppelpunkt', 'Binnen-I', 'neutral'],
    ],
    'regel_anglizismen' => [
        'label' => 'Anglizismen',
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['vermeiden', 'wenige', 'erlaubt'],
    ],
    'lieblingswort' => [
        'label' => 'Lieblingswörter',
        'required' => false, 'list' => true, 'max' => 20, 'format' => 'text', 'criterion' => 'A3',
    ],
    'nogo_wort' => [
        'label' => 'No-Go-Wörter',
        'required' => false, 'list' => true, 'max' => 20, 'format' => 'text', 'criterion' => 'A3',
    ],

    // ---------- S05 Vertiefung: Mein Look (farbe_ausnahme nur in S07) ----------
    'farbe' => [
        'label' => 'Markenfarben',
        'required' => false, 'list' => true, 'max' => 10, 'format' => 'hex', 'criterion' => 'A5',
    ],
    'farbe_ausnahme' => [
        'label' => 'Erlaubte Farb-Ausnahmen',
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'text', 'criterion' => 'A5',
    ],
    'bildsprache' => [
        'label' => 'Bildsprache',
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'auswahl', 'criterion' => 'A6',
        'options' => ['hell', 'natürlich', 'echte Menschen', 'Detailaufnahmen', 'farbig'],
    ],
];

// ---------- Sprachfarben nach Hans-Peter Förster ----------
// Quelle: https://hans-peter-foerster.de/die-methode («Auf einen Blick»)
//   Rot   Kontaktfunktion (Sympathie, Herz, Emotion),          Verhaltensstil emotional
//   Blau  Informationsfunktion (Zahlen, Daten, Fakten),        Verhaltensstil rational
//   Grün  Garantiefunktion (Garantie, Nachweis, Ordnung),      Verhaltensstil konservativ
//   Gelb  Erlebnisfunktion (Vision, Idee, Begeisterung),       Verhaltensstil intuitiv
// Name und Verhaltensstil erscheinen im Profiltext für den Prompt, z. B. «Rot (emotional)».
const SPRACHFARBEN = [
    'rot'   => ['name' => 'Rot',  'beschreibung' => 'emotional'],
    'blau'  => ['name' => 'Blau', 'beschreibung' => 'rational'],
    'gruen' => ['name' => 'Grün', 'beschreibung' => 'konservativ'],
    'gelb'  => ['name' => 'Gelb', 'beschreibung' => 'intuitiv'],
];

// ---------- Satz-Duelle (S05) ----------
// 6 Duelle: jede Sprachfarbe einmal gegen jede andere. Beide Sätze eines Duells sagen inhaltlich dasselbe,
// nur in einer anderen Sprachfarbe. Reihenfolge im Array = Anzeige (erste Farbe = Karte A, zweite = Karte B).
// Gespeichert wird nur die Farbe. Der Satz wird in der Ansprache des Profils angezeigt ('du' oder 'sie').
//
// ENTWURF: Die Sätze sind Platzhalter, bis Damianas Tabelle eingesetzt ist. Die Technik hängt nicht davon ab.
const SATZ_DUELLE = [
    1 => [ // Thema: Erstgespräch
        'rot'  => ['du'  => 'Ich freue mich riesig darauf, dich bei einem Kaffee kennenzulernen!',
                   'sie' => 'Ich freue mich riesig darauf, Sie bei einem Kaffee kennenzulernen!'],
        'blau' => ['du'  => 'Buche jetzt dein Erstgespräch: 30 Minuten, kostenlos und unverbindlich.',
                   'sie' => 'Buchen Sie jetzt Ihr Erstgespräch: 30 Minuten, kostenlos und unverbindlich.'],
    ],
    2 => [ // Thema: Begleitung im Projekt
        'gruen' => ['du'  => 'Seit über zehn Jahren begleiten wir Projekte wie deines, zuverlässig und Schritt für Schritt.',
                    'sie' => 'Seit über zehn Jahren begleiten wir Projekte wie Ihres, zuverlässig und Schritt für Schritt.'],
        'gelb'  => ['du'  => 'Lass uns gemeinsam herausfinden, was alles in deinem Projekt steckt.',
                    'sie' => 'Lassen Sie uns gemeinsam herausfinden, was alles in Ihrem Projekt steckt.'],
    ],
    3 => [ // Thema: neue Öffnungszeiten
        'blau'  => ['du'  => 'Neu: Samstags von 9 bis 13 Uhr für dich geöffnet.',
                    'sie' => 'Neu: Samstags von 9 bis 13 Uhr für Sie geöffnet.'],
        'gruen' => ['du'  => 'Wie gewohnt sind wir für dich da, neu auch am Samstagvormittag.',
                    'sie' => 'Wie gewohnt sind wir für Sie da, neu auch am Samstagvormittag.'],
    ],
    4 => [ // Thema: neues Angebot
        'gelb' => ['du'  => 'Etwas Neues entsteht: Lass dich überraschen, wohin uns diese Idee führt.',
                   'sie' => 'Etwas Neues entsteht: Lassen Sie sich überraschen, wohin uns diese Idee führt.'],
        'rot'  => ['du'  => 'Wir sind so stolz auf unser neues Angebot und können es kaum erwarten, es dir zu zeigen!',
                   'sie' => 'Wir sind so stolz auf unser neues Angebot und können es kaum erwarten, es Ihnen zu zeigen!'],
    ],
    5 => [ // Thema: Dank an die Kundschaft
        'gruen' => ['du'  => 'Danke für dein Vertrauen. Wir schätzen unsere langjährige Zusammenarbeit sehr.',
                    'sie' => 'Danke für Ihr Vertrauen. Wir schätzen unsere langjährige Zusammenarbeit sehr.'],
        'rot'   => ['du'  => 'Danke, du bist einfach grossartig! Ohne dich wäre das alles nicht möglich.',
                    'sie' => 'Danke, Sie sind einfach grossartig! Ohne Sie wäre das alles nicht möglich.'],
    ],
    6 => [ // Thema: Einladung zum Workshop
        'gelb' => ['du'  => 'Hol dir neue Impulse und entdecke Möglichkeiten, an die du noch nie gedacht hast.',
                   'sie' => 'Holen Sie sich neue Impulse und entdecken Sie Möglichkeiten, an die Sie noch nie gedacht haben.'],
        'blau' => ['du'  => 'Workshop am 12. März: 3 Stunden, 8 Plätze, Unterlagen inklusive.',
                   'sie' => 'Workshop am 12. März: 3 Stunden, 8 Plätze, Unterlagen inklusive.'],
    ],
];

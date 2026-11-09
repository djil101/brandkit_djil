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
    // Gespeichert wird der gewählte Satz, position = Nummer des Duells (1 bis 5)
    'satz_duell' => [
        'label' => 'Satz-Duelle (gewählte Sätze, die nach der Marke klingen)',
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'text', 'criterion' => 'A2',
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

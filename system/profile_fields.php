<?php
// profile_fields.php
// Alle erlaubten field_key-Werte für brand_profile_entries und profile_suggestions.
// Quelle: CLAUDE.md, Abschnitt «Markenprofil (Felder)». Bei Änderungen beide Stellen nachführen.
//
// Pro Feld:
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
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'branche' => [
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'angebot' => [
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => 'A4',
    ],
    'ansprache' => [
        'required' => true, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['Du', 'Sie'],
    ],
    'zielgruppe' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => 'B2',
    ],
    'region' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'text', 'criterion' => null,
    ],
    'wert' => [
        'required' => false, 'list' => true, 'max' => 3, 'format' => 'text', 'criterion' => 'A4',
    ],

    // ---------- S05 Vertiefung: Meine Sprache ----------
    // Gespeichert wird der gewählte Satz, position = Nummer des Duells (1 bis 5)
    'satz_duell' => [
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'text', 'criterion' => 'A2',
    ],
    'tonalitaet' => [
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'auswahl', 'criterion' => 'A2',
        'options' => ['locker', 'herzlich', 'fachlich', 'frech', 'ruhig'],
    ],
    'regel_emojis' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['keine', 'wenige', 'viele'],
    ],
    'regel_mundart' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['ja', 'nein'],
    ],
    'regel_gendern' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['Doppelpunkt', 'Binnen-I', 'neutral'],
    ],
    'regel_anglizismen' => [
        'required' => false, 'list' => false, 'max' => 1, 'format' => 'auswahl', 'criterion' => 'A1',
        'options' => ['vermeiden', 'wenige', 'erlaubt'],
    ],
    'lieblingswort' => [
        'required' => false, 'list' => true, 'max' => 20, 'format' => 'text', 'criterion' => 'A3',
    ],
    'nogo_wort' => [
        'required' => false, 'list' => true, 'max' => 20, 'format' => 'text', 'criterion' => 'A3',
    ],

    // ---------- S05 Vertiefung: Mein Look (farbe_ausnahme nur in S07) ----------
    'farbe' => [
        'required' => false, 'list' => true, 'max' => 10, 'format' => 'hex', 'criterion' => 'A5',
    ],
    'farbe_ausnahme' => [
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'text', 'criterion' => 'A5',
    ],
    'bildsprache' => [
        'required' => false, 'list' => true, 'max' => 5, 'format' => 'auswahl', 'criterion' => 'A6',
        'options' => ['hell', 'natürlich', 'echte Menschen', 'Detailaufnahmen', 'farbig'],
    ],
];

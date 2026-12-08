<?php
// brand_check.php
// Hilfsfunktionen für den Brand-Check, die nichts mit dem KI-Anbieter zu tun haben:
//   - format_profile_for_prompt():    Profilzeilen als lesbaren Text für den Prompt
//   - build_brand_check_prompt():     Prompt-Vorlage mit Profil und Caption füllen
//   - brand_check_json_schema():      erwartete Struktur der KI-Antwort (JSON Schema)
//   - validate_brand_check_result():  KI-Antwort auf ihre Struktur prüfen und bereinigen
//   - finalize_brand_check_result():  Hinweise filtern, fehlende Profilangaben und
//                                     verbesserten Prompt in PHP ergänzen (ab v3)

require_once __DIR__ . '/profile_fields.php';

// Prompt-Version: 'v3' (aktuell) oder 'v2' (Stand Proof of Concept, nur für den Vorher-nachher-Vergleich).
// Neue Version = neue Datei in prompts/, bestehende Vorlagen nicht inhaltlich ändern.
const BRAND_CHECK_PROMPT_VERSION = 'v3';
const BRAND_CHECK_PROMPT_FILE    = __DIR__ . '/prompts/brand_check_' . BRAND_CHECK_PROMPT_VERSION . '.txt';

// Vorlagen für den verbesserten Prompt (ab v3 in PHP zusammengesetzt statt von der KI geschrieben)
const IMPROVE_CAPTION_FILE = __DIR__ . '/prompts/verbesserung_caption_v1.txt';
const IMPROVE_IMAGE_FILE   = __DIR__ . '/prompts/verbesserung_bild_v1.txt';

// Kriterien und erlaubte Urteile (CLAUDE.md, Abschnitt «Brand-Check»)
const CRITERIA_MARKE     = ['A1', 'A2', 'A3', 'A4', 'A5', 'A6'];
const CRITERIA_QUALITAET = ['B1', 'B2', 'B3', 'B4'];
const VERDICTS_MARKE     = ['gruen', 'gelb', 'rot', 'nicht_beurteilbar'];
const VERDICTS_QUALITAET = ['gruen', 'gelb', 'rot'];

const MAX_HINTS = 3;
// Hinweise zu diesen Kriterien betreffen das Bild, alle anderen die Caption
const CRITERIA_IMAGE = ['A5', 'A6'];

// Welche Profilfelder ein Kriterium braucht. Sind ALLE leer, ist das Kriterium «nicht beurteilbar»
// und die Felder landen in fehlende_profilangaben (CLAUDE.md, Abschnitt «Markenprofil»).
// A1 fehlt absichtlich: Die Ansprache ist Pflicht, A1 ist immer beurteilbar.
const CRITERION_PROFILE_FIELDS = [
    'A2' => ['tonalitaet', 'satz_duell'],
    'A3' => ['lieblingswort', 'nogo_wort'],
    'A4' => ['wert'],
    'A5' => ['farbe'],
    'A6' => ['bildsprache'],
];

// ---------- Profil und Prompt ----------

/**
 * Sammelt die Profilzeilen nach field_key, sortiert nach position:
 *   ['wert' => ['herzlich', 'ehrlich', 'verspielt'], 'markenname' => ['Studio Morgenlicht'], ...]
 * Unbekannte Keys und leere Werte fallen weg. Zeilenumbrüche werden zu Leerzeichen,
 * damit jede Angabe im Prompt auf einer Zeile bleibt.
 */
function profile_values(array $entries): array
{
    $values = [];
    foreach ($entries as $entry) {
        $key = $entry['field_key'];
        if (!isset(PROFILE_FIELDS[$key])) {
            continue;
        }
        $value = trim(preg_replace('/\s+/u', ' ', $entry['value']));
        if ($value === '') {
            continue;
        }
        $values[$key][(int) $entry['position']] = $value;
    }

    foreach ($values as $key => $list) {
        ksort($list); // nach position sortieren
        // Schlüssel wieder 0, 1, 2 … Ausnahme satz_duell: Schlüssel = Nummer des Duells (1 bis 6),
        // sie wird gebraucht, um den gewählten Satz in SATZ_DUELLE zu finden.
        $values[$key] = $key === 'satz_duell' ? $list : array_values($list);
    }
    return $values;
}

// ---------- Sprachfarbe (Förster) aus den Satz-Duellen ----------

// Jede Farbe kommt in genau 3 der 6 Duelle vor (jede gegen jede). Die Zahl hinter der Farbe sagt,
// in wie vielen davon sie gewählt wurde. Erst ab 3 beantworteten Duellen gibt es eine Sprachfarbe.
const SPRACHFARBE_MIN_DUELLE = 3;
// Bezeichnung im Profiltext für den Prompt. In der Vorlage ki_briefing_v1.txt steht derselbe Text.
const SPRACHFARBE_LABEL = 'Sprachfarbe nach Förster (gewählt in so vielen ihrer 3 Duelle)';

/**
 * Wie oft jede Farbe gewählt wurde, häufigste zuerst, z. B. ['rot' => 2, 'gelb' => 1].
 * Nur Farben, die mindestens einmal gewählt wurden. Gleich häufige in der Reihenfolge von
 * SPRACHFARBEN (rot, blau, gruen, gelb), weil arsort() seit PHP 8 die Reihenfolge beibehält.
 * Weniger als SPRACHFARBE_MIN_DUELLE beantwortete Duelle: [].
 */
function sprachfarben(array $duelChoices): array
{
    if (count($duelChoices) < SPRACHFARBE_MIN_DUELLE) {
        return [];
    }
    $counts = [];
    foreach (array_keys(SPRACHFARBEN) as $color) {
        $n = count(array_keys($duelChoices, $color, true));
        if ($n > 0) {
            $counts[$color] = $n;
        }
    }
    arsort($counts); // häufigste zuerst
    return $counts;
}

/** «Rot (emotional) 2, Gelb (intuitiv) 1». Unter 3 beantworteten Duellen: ''. */
function sprachfarbe_text(array $duelChoices): string
{
    $parts = [];
    foreach (sprachfarben($duelChoices) as $color => $n) {
        $parts[] = SPRACHFARBEN[$color]['name'] . ' (' . SPRACHFARBEN[$color]['beschreibung'] . ') ' . $n;
    }
    return implode(', ', $parts);
}

/** Die gewählten Sätze der Duelle in der Ansprache des Profils ('Du' oder 'Sie'). */
function duel_sentences(array $duelChoices, string $ansprache): array
{
    $form = $ansprache === 'Sie' ? 'sie' : 'du';
    $sentences = [];
    foreach ($duelChoices as $nr => $color) {
        if (isset(SATZ_DUELLE[$nr][$color])) {
            $sentences[] = SATZ_DUELLE[$nr][$color][$form];
        }
    }
    return $sentences;
}

/**
 * Macht aus den Profilzeilen einen Text wie:
 *   Markenname: Studio Morgenlicht
 *   Werte: herzlich, ehrlich, verspielt
 *   Bildsprache: keine Angabe
 *
 * $entries hat dieselbe Form wie die Zeilen aus brand_profile_entries
 * (field_key, value, position), z. B. aus profile_entries() in profile.php.
 * Reihenfolge und Bezeichnungen kommen aus PROFILE_FIELDS. Leere Felder werden als
 * «keine Angabe» ausgeschrieben, damit die KI dort «nicht_beurteilbar» wählt (Regel 3 im Prompt).
 */
function format_profile_for_prompt(array $entries): string
{
    $values = profile_values($entries);

    $lines = [];
    foreach (PROFILE_FIELDS as $key => $field) {
        if (empty($values[$key])) {
            $lines[] = $field['label'] . ': keine Angabe';
        } elseif ($key === 'satz_duell') {
            // «Sprachfarbe nach Förster (gewählt in so vielen ihrer 3 Duelle): Rot (emotional) 2, Gelb (intuitiv) 1»
            $text    = sprachfarbe_text($values[$key]);
            $lines[] = SPRACHFARBE_LABEL . ': ' . ($text === '' ? 'keine Angabe' : $text);
        } else {
            $lines[] = $field['label'] . ': ' . implode(', ', $values[$key]);
        }
    }
    return implode("\n", $lines);
}

/** Ganze Sätze in «» setzen, damit klar ist, wo ein Satz aufhört. */
function quote_sentences(array $sentences, string $separator): string
{
    return implode($separator, array_map(fn($s) => '«' . $s . '»', $sentences));
}

/**
 * Liest die Prompt-Vorlage und setzt Profiltext und Caption ein.
 * strtr ersetzt beide Platzhalter in einem Durchgang: Schreibt jemand «{{MARKENPROFIL}}»
 * in die Caption, wird das nicht nachträglich durch das Profil ersetzt.
 */
function build_brand_check_prompt(string $profileText, string $caption): string
{
    return strtr(read_template(BRAND_CHECK_PROMPT_FILE), [
        '{{MARKENPROFIL}}' => $profileText,
        '{{CAPTION}}'      => $caption,
    ]);
}

function read_template(string $file): string
{
    $template = file_get_contents($file);
    if ($template === false) {
        throw new RuntimeException('Prompt-Vorlage nicht gefunden: ' . $file);
    }
    return $template;
}

// ---------- Antwort der KI: Struktur ----------

/**
 * JSON Schema der erwarteten Antwort. Die KI-API erzwingt damit die Struktur
 * (Feldnamen, Datentypen, erlaubte Urteile). Dass jedes Kriterium genau einmal
 * vorkommt, kann das Schema nicht ausdrücken: Das prüft validate_brand_check_result().
 * Regeln für strict: jedes Objekt mit additionalProperties false, alle Felder in required.
 */
function brand_check_json_schema(): array
{
    $verdictItem = fn(array $criteria, array $verdicts) => [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['kriterium', 'urteil', 'begruendung', 'beleg'],
        'properties' => [
            'kriterium'   => ['type' => 'string', 'enum' => $criteria],
            'urteil'      => ['type' => 'string', 'enum' => $verdicts],
            'begruendung' => ['type' => 'string'],
            'beleg'       => ['type' => 'string'],
        ],
    ];
    $stringList = ['type' => 'array', 'items' => ['type' => 'string']];

    $properties = [
        'marke'     => ['type' => 'array', 'items' => $verdictItem(CRITERIA_MARKE, VERDICTS_MARKE)],
        'qualitaet' => ['type' => 'array', 'items' => $verdictItem(CRITERIA_QUALITAET, VERDICTS_QUALITAET)],
    ];

    if (BRAND_CHECK_PROMPT_VERSION === 'v2') {
        // v2: Hinweise als Texte, verbesserter Prompt und fehlende Angaben kommen von der KI
        $properties += [
            'hinweise'               => $stringList,
            'verbesserter_prompt'    => ['type' => 'string'],
            'weitere_beobachtungen'  => $stringList,
            'fehlende_profilangaben' => $stringList,
        ];
    } else {
        // v3: jeder Hinweis gehört zu einem Kriterium
        $properties += [
            'hinweise' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['kriterium', 'text'],
                'properties' => [
                    'kriterium' => ['type' => 'string', 'enum' => array_merge(CRITERIA_MARKE, CRITERIA_QUALITAET)],
                    'text'      => ['type' => 'string'],
                ],
            ]],
            'weitere_beobachtungen' => $stringList,
        ];
    }

    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => array_keys($properties),
        'properties' => $properties,
    ];
}

/**
 * Prüft die (bereits mit json_decode umgewandelte) Antwort der KI auf ihre Struktur und gibt sie
 * bereinigt zurück: Kriterien sortiert (A1 bis A6, B1 bis B4), Artefakte wie «[cite: 1]» entfernt,
 * Texte getrimmt. Bei einem Strukturfehler: UnexpectedValueException. Der Aufrufer versucht es
 * dann einmal neu. Inhaltliche Fehler einzelner Hinweise führen nicht zu einem neuen Versuch,
 * die filtert finalize_brand_check_result() heraus.
 */
function validate_brand_check_result(mixed $data): array
{
    if (!is_array($data)) {
        throw new UnexpectedValueException('Antwort ist kein JSON-Objekt');
    }

    $result = [
        'marke'     => validate_verdicts($data['marke'] ?? null, 'marke', CRITERIA_MARKE, VERDICTS_MARKE),
        'qualitaet' => validate_verdicts($data['qualitaet'] ?? null, 'qualitaet', CRITERIA_QUALITAET, VERDICTS_QUALITAET),
    ];

    if (BRAND_CHECK_PROMPT_VERSION === 'v2') {
        return $result + [
            'hinweise'               => validate_string_list($data['hinweise'] ?? null, 'hinweise'),
            'verbesserter_prompt'    => validate_string($data['verbesserter_prompt'] ?? null, 'verbesserter_prompt'),
            'weitere_beobachtungen'  => validate_string_list($data['weitere_beobachtungen'] ?? null, 'weitere_beobachtungen'),
            'fehlende_profilangaben' => validate_string_list($data['fehlende_profilangaben'] ?? null, 'fehlende_profilangaben'),
        ];
    }

    return $result + [
        'hinweise'              => validate_hint_list($data['hinweise'] ?? null),
        'weitere_beobachtungen' => validate_string_list($data['weitere_beobachtungen'] ?? null, 'weitere_beobachtungen'),
    ];
}

/** Jedes Kriterium genau einmal, nur erlaubte Urteile. Gibt die Liste sortiert zurück. */
function validate_verdicts(mixed $list, string $name, array $criteria, array $verdicts): array
{
    if (!is_array($list)) {
        throw new UnexpectedValueException("$name fehlt oder ist keine Liste");
    }

    $byCriterion = [];
    foreach ($list as $item) {
        $criterion = is_array($item) ? ($item['kriterium'] ?? null) : null;
        if (!in_array($criterion, $criteria, true)) {
            throw new UnexpectedValueException("$name: unbekanntes Kriterium");
        }
        if (isset($byCriterion[$criterion])) {
            throw new UnexpectedValueException("$name: $criterion kommt doppelt vor");
        }
        if (!in_array($item['urteil'] ?? null, $verdicts, true)) {
            throw new UnexpectedValueException("$name: $criterion hat ein ungültiges Urteil");
        }
        $byCriterion[$criterion] = [
            'kriterium'   => $criterion,
            'urteil'      => $item['urteil'],
            'begruendung' => validate_string($item['begruendung'] ?? null, "$criterion.begruendung"),
            'beleg'       => validate_string($item['beleg'] ?? null, "$criterion.beleg"),
        ];
    }

    // Alle Kriterien vorhanden? Gleichzeitig in die feste Reihenfolge bringen.
    $sorted = [];
    foreach ($criteria as $criterion) {
        if (!isset($byCriterion[$criterion])) {
            throw new UnexpectedValueException("$name: $criterion fehlt");
        }
        $sorted[] = $byCriterion[$criterion];
    }
    return $sorted;
}

/** v3: Liste von {kriterium, text}. Nur die Struktur wird geprüft, der Inhalt später. */
function validate_hint_list(mixed $list): array
{
    if (!is_array($list) || !array_is_list($list)) {
        throw new UnexpectedValueException('hinweise fehlt oder ist keine Liste');
    }
    return array_map(function ($hint) {
        if (!is_array($hint) || !is_string($hint['kriterium'] ?? null)) {
            throw new UnexpectedValueException('hinweise: Eintrag ohne Kriterium');
        }
        return [
            'kriterium' => $hint['kriterium'],
            'text'      => validate_string($hint['text'] ?? null, 'hinweise.text'),
        ];
    }, $list);
}

function validate_string_list(mixed $list, string $name): array
{
    if (!is_array($list) || !array_is_list($list)) {
        throw new UnexpectedValueException("$name fehlt oder ist keine Liste");
    }
    $clean = array_map(fn($text) => validate_string($text, $name), $list);
    return array_values(array_filter($clean, fn($text) => $text !== '')); // leere Einträge weglassen
}

/** Muss ein Text sein. Entfernt «[cite: 1]», «[cite: 2, 3]» usw. und überflüssige Leerzeichen. */
function validate_string(mixed $text, string $name): string
{
    if (!is_string($text)) {
        throw new UnexpectedValueException("$name ist kein Text");
    }
    $text = preg_replace('/\s*\[cite[^\]]*\]/iu', '', $text);
    return trim($text);
}

// ---------- Ergebnis vervollständigen (ab v3) ----------

/**
 * Macht aus der geprüften KI-Antwort das Ergebnis für den Browser. Ab v3:
 *   1. Hinweise filtern: nur bekannte Kriterien mit gelb oder rot, nicht leer, höchstens 3.
 *      Verworfene Hinweise werden geloggt und gezählt, aber nicht neu angefragt.
 *   2. fehlende_profilangaben aus dem Profil berechnen.
 *   3. verbesserter_prompt aus den Vorlagen zusammensetzen.
 * Das Ergebnis hat bei v2 und v3 dieselben Felder in derselben Reihenfolge.
 *
 * Gibt ['result' => ..., 'hinweise_verworfen' => Anzahl] zurück.
 */
function finalize_brand_check_result(array $result, array $entries, string $caption): array
{
    if (BRAND_CHECK_PROMPT_VERSION === 'v2') {
        return ['result' => $result, 'hinweise_verworfen' => 0];
    }

    // Urteil pro Kriterium nachschlagen können: ['A1' => 'gruen', ...]
    $verdicts = array_column(array_merge($result['marke'], $result['qualitaet']), 'urteil', 'kriterium');

    $hints = [];
    $dropped = 0;
    foreach ($result['hinweise'] as $hint) {
        $verdict = $verdicts[$hint['kriterium']] ?? null;
        $reason = match (true) {
            $verdict === null                          => 'unbekanntes Kriterium',
            !in_array($verdict, ['gelb', 'rot'], true) => "Kriterium ist $verdict",
            $hint['text'] === ''                       => 'leerer Text',
            count($hints) >= MAX_HINTS                 => 'mehr als ' . MAX_HINTS . ' Hinweise',
            default                                    => null,
        };
        if ($reason !== null) {
            $dropped++;
            error_log("Brand-Check: Hinweis zu {$hint['kriterium']} verworfen ($reason)");
            continue;
        }
        $hints[] = $hint;
    }

    $values = profile_values($entries);

    return [
        'result' => [
            'marke'                  => $result['marke'],
            'qualitaet'              => $result['qualitaet'],
            'hinweise'               => $hints,
            'verbesserter_prompt'    => build_improved_prompt($values, $hints, $caption),
            'weitere_beobachtungen'  => $result['weitere_beobachtungen'],
            'fehlende_profilangaben' => missing_profile_fields($values),
        ],
        'hinweise_verworfen' => $dropped,
    ];
}

/**
 * Zählt ein Profilfeld für die Beurteilbarkeit? Normal: sobald es einen Wert hat.
 * Ausnahme satz_duell: erst ab SPRACHFARBE_MIN_DUELLE beantworteten Duellen, dieselbe Schwelle wie bei der
 * Sprachfarbe. Sonst stünde im Prompt «Sprachfarbe: keine Angabe», A2 gälte aber als beurteilbar.
 */
function profile_field_filled(array $values, string $key): bool
{
    if ($key === 'satz_duell') {
        return count($values[$key] ?? []) >= SPRACHFARBE_MIN_DUELLE;
    }
    return !empty($values[$key]);
}

/** Kriterien (z. B. 'A5'), bei denen alle nötigen Profilfelder leer sind: «nicht beurteilbar». */
function unrateable_criteria(array $values): array
{
    $criteria = [];
    foreach (CRITERION_PROFILE_FIELDS as $criterion => $fields) {
        $allEmpty = true;
        foreach ($fields as $key) {
            if (profile_field_filled($values, $key)) {
                $allEmpty = false;
            }
        }
        if ($allEmpty) {
            $criteria[] = $criterion;
        }
    }
    return $criteria;
}

/** field_key-Werte der Kriterien, bei denen alle nötigen Profilfelder leer sind. */
function missing_profile_fields(array $values): array
{
    $missing = [];
    foreach (unrateable_criteria($values) as $criterion) {
        $missing = array_merge($missing, CRITERION_PROFILE_FIELDS[$criterion]);
    }
    return $missing;
}

/**
 * Setzt den verbesserten Prompt zum Einfügen in ChatGPT, Claude oder Gemini zusammen:
 *   - Caption-Teil, wenn es Hinweise zu A1 bis A4 oder B1 bis B4 gibt
 *   - Bild-Teil, wenn es Hinweise zu A5 oder A6 gibt
 * Keine Hinweise: leerer Text (dann gibt es nichts zu verbessern).
 */
function build_improved_prompt(array $values, array $hints, string $caption): string
{
    $captionHints = [];
    $imageHints = [];
    foreach ($hints as $hint) {
        if (in_array($hint['kriterium'], CRITERIA_IMAGE, true)) {
            $imageHints[] = $hint['text'];
        } else {
            $captionHints[] = $hint['text'];
        }
    }

    // Profilwert als Text, null wenn leer (dann fällt die Zeile in der Vorlage weg)
    $list = fn(string $key) => empty($values[$key]) ? null : implode(', ', $values[$key]);
    $bullets = fn(array $texts) => implode("\n", array_map(fn($t) => '- ' . $t, $texts));

    $parts = [];

    if ($captionHints) {
        $duelSentences = duel_sentences($values['satz_duell'] ?? [], $values['ansprache'][0] ?? 'Du');
        $mundart = ($values['regel_mundart'][0] ?? null) === 'ja';
        $parts[] = fill_template(read_template(IMPROVE_CAPTION_FILE), [
            'MARKENNAME'        => $list('markenname'),
            'BRANCHE'           => $list('branche'),
            'ANSPRACHE'         => $list('ansprache'),
            'TONALITAET'        => $list('tonalitaet'),
            // Gewählte Sätze als Beispiele für den Ton (gespeichert ist nur die Farbe, der Satz kommt aus SATZ_DUELLE)
            'SATZ_DUELLE'       => $duelSentences ? quote_sentences($duelSentences, ' ') : null,
            'WERTE'             => $list('wert'),
            'LIEBLINGSWOERTER'  => $list('lieblingswort'),
            'NOGO_WOERTER'      => $list('nogo_wort'),
            'REGEL_EMOJIS'      => $list('regel_emojis'),
            'REGEL_MUNDART'     => $list('regel_mundart'),
            'REGEL_GENDERN'     => $list('regel_gendern'),
            'REGEL_ANGLIZISMEN' => $list('regel_anglizismen'),
            'HINWEISE'          => $bullets($captionHints),
            'CAPTION'           => $caption,
            // Schalter: '' = Zeile behalten, null = Zeile weglassen
            'OHNE_MUNDART'      => $mundart ? null : '',
            'MIT_MUNDART'       => $mundart ? '' : null,
        ]);
    }

    if ($imageHints) {
        $alone = empty($parts);
        $parts[] = fill_template(read_template(IMPROVE_IMAGE_FILE), [
            'FARBEN'         => $list('farbe'),
            'FARB_AUSNAHMEN' => $list('farbe_ausnahme'),
            'BILDSPRACHE'    => $list('bildsprache'),
            'HINWEISE'       => $bullets($imageHints),
            'ALLEIN'         => $alone ? '' : null,
            'ZUSAMMEN'       => $alone ? null : '',
        ]);
    }

    return implode("\n\n", $parts);
}

/**
 * Füllt eine Vorlage Zeile für Zeile:
 *   - Ist ein Platzhalter einer Zeile null, fällt die ganze Zeile weg
 *     (z. B. «- Bildsprache: {{BILDSPRACHE}}» bei leerem Profilfeld).
 *   - Sonst werden die Platzhalter der Zeile ersetzt (strtr: in einem Durchgang,
 *     Platzhalter in der Caption werden nicht nochmals ersetzt).
 */
function fill_template(string $template, array $values): string
{
    $replace = [];
    foreach ($values as $key => $value) {
        $replace['{{' . $key . '}}'] = $value;
    }

    $lines = [];
    foreach (explode("\n", $template) as $line) {
        preg_match_all('/\{\{[A-Z_]+\}\}/', $line, $matches);
        foreach ($matches[0] as $placeholder) {
            if (($replace[$placeholder] ?? null) === null) {
                continue 2; // Zeile weglassen
            }
        }
        $lines[] = strtr($line, array_filter($replace, fn($v) => $v !== null));
    }
    return trim(implode("\n", $lines));
}

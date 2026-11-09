<?php
// brand_check.php
// Hilfsfunktionen für den Brand-Check, die nichts mit dem KI-Anbieter zu tun haben:
//   - format_profile_for_prompt():   Profilzeilen als lesbaren Text für den Prompt
//   - build_brand_check_prompt():    Prompt-Vorlage mit Profil und Caption füllen
//   - brand_check_json_schema():     erwartete Struktur der KI-Antwort (JSON Schema)
//   - validate_brand_check_result(): KI-Antwort prüfen und bereinigen

require_once __DIR__ . '/profile_fields.php';

// Prompt-Vorlage (getestete Version v2 aus dem Proof of Concept). Neue Version = neue Datei.
const BRAND_CHECK_PROMPT_FILE = __DIR__ . '/prompts/brand_check_v2.txt';

/**
 * Macht aus den Profilzeilen einen Text wie:
 *   Markenname: Studio Morgenlicht
 *   Werte: herzlich, ehrlich, verspielt
 *   Bildsprache: keine Angabe
 *
 * $entries hat dieselbe Form wie die Zeilen aus brand_profile_entries
 * (field_key, value, position), z. B. aus test_profile_entries().
 * Reihenfolge und Bezeichnungen kommen aus PROFILE_FIELDS. Leere Felder werden als
 * «keine Angabe» ausgeschrieben, damit die KI dort «nicht_beurteilbar» wählt (Regel 3 im Prompt).
 */
function format_profile_for_prompt(array $entries): string
{
    // 1. Werte nach field_key sammeln, unbekannte Keys ignorieren
    $valuesByField = [];
    foreach ($entries as $entry) {
        $key = $entry['field_key'];
        if (!isset(PROFILE_FIELDS[$key])) {
            continue;
        }
        // Zeilenumbrüche aus Freitext entfernen, damit jede Angabe eine Zeile bleibt
        $value = trim(preg_replace('/\s+/u', ' ', $entry['value']));
        if ($value === '') {
            continue;
        }
        $valuesByField[$key][(int) $entry['position']] = $value;
    }

    // 2. In der Reihenfolge von PROFILE_FIELDS je eine Zeile schreiben
    $lines = [];
    foreach (PROFILE_FIELDS as $key => $field) {
        if (empty($valuesByField[$key])) {
            $lines[] = $field['label'] . ': keine Angabe';
            continue;
        }

        $values = $valuesByField[$key];
        ksort($values); // nach position sortieren

        // Ganze Sätze in «» setzen, damit klar ist, wo ein Satz aufhört
        if ($key === 'satz_duell') {
            $values = array_map(fn($v) => '«' . $v . '»', $values);
        }

        $lines[] = $field['label'] . ': ' . implode(', ', $values);
    }

    return implode("\n", $lines);
}

/**
 * Liest die Prompt-Vorlage und setzt Profiltext und Caption ein.
 * strtr ersetzt beide Platzhalter in einem Durchgang: Schreibt jemand «{{MARKENPROFIL}}»
 * in die Caption, wird das nicht nachträglich durch das Profil ersetzt.
 */
function build_brand_check_prompt(string $profileText, string $caption): string
{
    $template = file_get_contents(BRAND_CHECK_PROMPT_FILE);
    if ($template === false) {
        throw new RuntimeException('Prompt-Vorlage nicht gefunden: ' . BRAND_CHECK_PROMPT_FILE);
    }

    return strtr($template, [
        '{{MARKENPROFIL}}' => $profileText,
        '{{CAPTION}}'      => $caption,
    ]);
}

// ---------- Antwort der KI ----------

// Kriterien und erlaubte Urteile (CLAUDE.md, Abschnitt «Brand-Check»)
const CRITERIA_MARKE      = ['A1', 'A2', 'A3', 'A4', 'A5', 'A6'];
const CRITERIA_QUALITAET  = ['B1', 'B2', 'B3', 'B4'];
const VERDICTS_MARKE      = ['gruen', 'gelb', 'rot', 'nicht_beurteilbar'];
const VERDICTS_QUALITAET  = ['gruen', 'gelb', 'rot'];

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

    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['marke', 'qualitaet', 'hinweise', 'verbesserter_prompt',
                       'weitere_beobachtungen', 'fehlende_profilangaben'],
        'properties' => [
            'marke'                  => ['type' => 'array', 'items' => $verdictItem(CRITERIA_MARKE, VERDICTS_MARKE)],
            'qualitaet'              => ['type' => 'array', 'items' => $verdictItem(CRITERIA_QUALITAET, VERDICTS_QUALITAET)],
            'hinweise'               => $stringList,
            'verbesserter_prompt'    => ['type' => 'string'],
            'weitere_beobachtungen'  => $stringList,
            'fehlende_profilangaben' => $stringList,
        ],
    ];
}

/**
 * Prüft die (bereits mit json_decode umgewandelte) Antwort der KI und gibt sie bereinigt zurück:
 * Kriterien sortiert (A1 bis A6, B1 bis B4), Artefakte wie «[cite: 1]» entfernt, Texte getrimmt.
 * Bei einem Fehler: UnexpectedValueException mit Grund. Der Aufrufer versucht es dann einmal neu.
 */
function validate_brand_check_result(mixed $data): array
{
    if (!is_array($data)) {
        throw new UnexpectedValueException('Antwort ist kein JSON-Objekt');
    }

    return [
        'marke'                  => validate_verdicts($data['marke'] ?? null, 'marke', CRITERIA_MARKE, VERDICTS_MARKE),
        'qualitaet'              => validate_verdicts($data['qualitaet'] ?? null, 'qualitaet', CRITERIA_QUALITAET, VERDICTS_QUALITAET),
        'hinweise'               => validate_string_list($data['hinweise'] ?? null, 'hinweise'),
        'verbesserter_prompt'    => validate_string($data['verbesserter_prompt'] ?? null, 'verbesserter_prompt'),
        'weitere_beobachtungen'  => validate_string_list($data['weitere_beobachtungen'] ?? null, 'weitere_beobachtungen'),
        'fehlende_profilangaben' => validate_string_list($data['fehlende_profilangaben'] ?? null, 'fehlende_profilangaben'),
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

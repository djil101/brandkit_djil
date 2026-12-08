<?php
// profile.php
// Markenprofil lesen und speichern (Tabellen brand_profiles und brand_profile_entries).
// Gebraucht von api/profile-get.php und api/profile-save.php, später auch von login.php und brand-check.php.
// $pdo kommt aus system/config.php und wird jeder Funktion übergeben.
//
// Eingabefehler werfen eine InvalidArgumentException. Ihre Meldung ist für Menschen geschrieben
// und geht so an den Browser (HTTP 400).

require_once __DIR__ . '/profile_fields.php';
require_once __DIR__ . '/brand_check.php'; // profile_values(), unrateable_criteria(), missing_profile_fields()

const PROFILE_MAX_TEXT = 300; // höchstens so viele Zeichen pro Angabe

// ---------- Profil finden und anlegen ----------

/** Das Profil der Person (id, onboarding_status) oder null, wenn es noch keines gibt. */
function profile_find(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT id, onboarding_status FROM brand_profiles WHERE user_id = :u');
    $stmt->execute([':u' => $userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    return $profile ?: null;
}

/** Legt das Profil an (Status «schnellstart» = Entwurf) und gibt es zurück. */
function profile_create(PDO $pdo, int $userId): array
{
    // ON DUPLICATE KEY: Verlässt jemand zwei Felder schnell nacheinander, kommen zwei Anfragen
    // gleichzeitig an. Dank UNIQUE auf user_id entsteht trotzdem nur ein Profil, die zweite tut nichts.
    $stmt = $pdo->prepare(
        'INSERT INTO brand_profiles (user_id) VALUES (:u) ON DUPLICATE KEY UPDATE user_id = user_id'
    );
    $stmt->execute([':u' => $userId]);
    return profile_find($pdo, $userId);
}

function profile_set_status(PDO $pdo, int $profileId, string $status): void
{
    $stmt = $pdo->prepare('UPDATE brand_profiles SET onboarding_status = :s WHERE id = :p');
    $stmt->execute([':s' => $status, ':p' => $profileId]);
}

// ---------- Lesen ----------

/** Alle Zeilen des Profils, gleiche Form wie test_profile_entries() (field_key, value, position, source). */
function profile_entries(PDO $pdo, int $profileId): array
{
    $stmt = $pdo->prepare(
        'SELECT field_key, value, position, source FROM brand_profile_entries
         WHERE profile_id = :p ORDER BY field_key, position'
    );
    $stmt->execute([':p' => $profileId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Profil für den Browser:
 *   onboarding_status       'schnellstart' (Entwurf), 'vertiefung' oder 'abgeschlossen'
 *   felder                  Einzelfelder als Text, Listen als Array, satz_duell als {"1": "…", "3": "…"}
 *   fehlende_pflichtfelder  field_keys der leeren Pflichtfelder
 *   nicht_beurteilbar       Kriterien, die der Brand-Check mangels Angaben nicht prüfen kann
 *   fehlende_profilangaben  die dafür fehlenden field_keys
 *   check_bereit            true = der Brand-Check darf laufen
 *   satz_duelle             die 6 Duelle mit Sätzen in der Ansprache des Profils (für S05)
 *   sprachfarbe             z. B. «Rot (emotional) 2, Gelb (intuitiv) 1», '' unter 3 beantworteten Duellen
 */
function profile_summary(array $profile, array $entries): array
{
    $felder = [];
    foreach ($entries as $entry) {
        $key = $entry['field_key'];
        if (!isset(PROFILE_FIELDS[$key])) {
            continue;
        }
        if ($key === 'satz_duell') {
            // position = Nummer des Duells, Wert = Farbe. json_encode macht daraus ein Objekt, weil die Liste bei 1 beginnt.
            $felder[$key][(int) $entry['position']] = $entry['value'];
        } elseif (PROFILE_FIELDS[$key]['list']) {
            $felder[$key][] = $entry['value']; // Reihenfolge stimmt dank ORDER BY position
        } else {
            $felder[$key] = $entry['value'];
        }
    }

    $values = profile_values($entries);
    $missingRequired = [];
    foreach (PROFILE_FIELDS as $key => $field) {
        if ($field['required'] && empty($values[$key])) {
            $missingRequired[] = $key;
        }
    }

    return [
        'onboarding_status'      => $profile['onboarding_status'],
        'felder'                 => (object) $felder, // (object): leeres Profil wird {} statt []
        'fehlende_pflichtfelder' => $missingRequired,
        'nicht_beurteilbar'      => unrateable_criteria($values),
        'fehlende_profilangaben' => missing_profile_fields($values),
        'check_bereit'           => $profile['onboarding_status'] !== 'schnellstart' && $missingRequired === [],
        // S05: Duelle in der Ansprache des Profils und die daraus berechnete Sprachfarbe ('' = noch keine)
        'satz_duelle'            => satz_duelle_for($values['ansprache'][0] ?? 'Du'),
        'sprachfarbe'            => sprachfarbe_text($values['satz_duell'] ?? []),
    ];
}

// ---------- Eingaben prüfen ----------

/**
 * Prüft die gesendeten Felder nach den Regeln aus PROFILE_FIELDS und gibt sie bereinigt zurück:
 *   ['markenname' => [0 => 'Studio Morgenlicht'], 'wert' => [0 => 'herzlich', 1 => 'ehrlich'], 'region' => []]
 * Schlüssel = position. Leeres Array = Feld wird geleert.
 * $keepRequired = true: Pflichtfelder dürfen nicht geleert werden (nach dem Schnellstart).
 * Wirft beim ersten ungültigen Feld eine InvalidArgumentException, dann wird nichts gespeichert.
 */
function validate_profile_input(array $felder, bool $keepRequired): array
{
    $clean = [];
    foreach ($felder as $key => $raw) {
        if (!isset(PROFILE_FIELDS[$key])) {
            throw new InvalidArgumentException('Unbekanntes Feld im Markenprofil.');
        }
        $field = PROFILE_FIELDS[$key];

        if ($key === 'satz_duell') {
            $values = clean_duels($field, $raw);
        } elseif ($field['list']) {
            $values = clean_list($field, $raw);
        } else {
            $value  = clean_profile_value($field, $raw);
            $values = $value === '' ? [] : [0 => $value];
        }

        if ($keepRequired && $field['required'] && $values === []) {
            throw new InvalidArgumentException("{$field['label']} darf nicht leer sein.");
        }
        $clean[$key] = $values;
    }
    return $clean;
}

/** Ein einzelner Wert: Text bereinigen und Format prüfen. '' = leer. */
function clean_profile_value(array $field, mixed $raw): string
{
    if (!is_string($raw)) {
        throw new InvalidArgumentException("{$field['label']}: ungültiger Wert.");
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        throw new InvalidArgumentException("{$field['label']}: enthält ungültige Zeichen.");
    }
    // Zeilenumbrüche und doppelte Leerzeichen zu einem Leerzeichen: jede Angabe ist einzeilig
    $value = trim(preg_replace('/\s+/u', ' ', $raw));
    if ($value === '') {
        return '';
    }
    if (mb_strlen($value) > PROFILE_MAX_TEXT) {
        throw new InvalidArgumentException("{$field['label']}: höchstens " . PROFILE_MAX_TEXT . ' Zeichen.');
    }
    if ($field['format'] === 'auswahl' && !in_array($value, $field['options'], true)) {
        throw new InvalidArgumentException("{$field['label']}: «{$value}» ist keine erlaubte Auswahl.");
    }
    if ($field['format'] === 'hex') {
        if (!preg_match('/^#[0-9A-F]{6}$/i', $value)) {
            throw new InvalidArgumentException("{$field['label']}: «{$value}» ist kein Farbcode wie #693DD2.");
        }
        $value = strtoupper($value);
    }
    return $value;
}

/** Listenfeld: Array von Texten. Leere und doppelte Einträge fallen weg, höchstens 'max' Stück. */
function clean_list(array $field, mixed $raw): array
{
    if (!is_array($raw) || !array_is_list($raw)) {
        throw new InvalidArgumentException("{$field['label']}: ungültige Liste.");
    }
    $values = [];
    $seen   = [];
    foreach ($raw as $item) {
        $value = clean_profile_value($field, $item);
        $lower = mb_strtolower($value); // «Herzlich» und «herzlich» gelten als doppelt
        if ($value === '' || isset($seen[$lower])) {
            continue;
        }
        $seen[$lower] = true;
        $values[]     = $value; // position = 0, 1, 2 … ohne Lücken
    }
    if (count($values) > $field['max']) {
        throw new InvalidArgumentException("{$field['label']}: höchstens {$field['max']} Einträge.");
    }
    return $values;
}

/**
 * Satz-Duelle: Objekt {"1": "rot", "4": "gelb"}. Schlüssel = Nummer des Duells (1 bis 6) = position,
 * Wert = gewählte Sprachfarbe. Die Farbe muss eine der beiden Farben dieses Duells sein.
 */
function clean_duels(array $field, mixed $raw): array
{
    if (!is_array($raw)) {
        throw new InvalidArgumentException('Satz-Duelle: ungültige Angabe.');
    }
    $values = [];
    foreach ($raw as $nr => $item) {
        // JSON-Schlüssel "1" wird in PHP automatisch zur Zahl 1
        if (!is_int($nr) || !isset(SATZ_DUELLE[$nr])) {
            throw new InvalidArgumentException('Satz-Duelle: Die Nummer muss zwischen 1 und ' . count(SATZ_DUELLE) . ' liegen.');
        }
        $color = clean_profile_value($field, $item); // prüft auch: rot, blau, gruen oder gelb
        if ($color === '') {
            continue; // Duell nicht beantwortet
        }
        if (!isset(SATZ_DUELLE[$nr][$color])) {
            throw new InvalidArgumentException("Satz-Duell {$nr}: «{$color}» gehört nicht zu diesem Duell.");
        }
        $values[$nr] = $color;
    }
    ksort($values);
    return $values;
}

/**
 * Die Duelle für den Browser, Sätze in der Ansprache des Profils:
 *   [{ "nr": 1, "optionen": [{ "farbe": "rot", "satz": "…" }, { "farbe": "blau", "satz": "…" }] }, …]
 * Ohne Ansprache (Entwurf) in der Du-Form.
 */
function satz_duelle_for(string $ansprache): array
{
    $form = $ansprache === 'Sie' ? 'sie' : 'du';
    $duels = [];
    foreach (SATZ_DUELLE as $nr => $options) {
        $list = [];
        foreach ($options as $color => $sentences) {
            $list[] = ['farbe' => $color, 'satz' => $sentences[$form]];
        }
        $duels[] = ['nr' => $nr, 'optionen' => $list];
    }
    return $duels;
}

// ---------- Speichern ----------

/**
 * Speichert die bereinigten Felder. Pro Feld: alle Zeilen löschen und neu einfügen,
 * alles in EINER Transaktion: Entweder sind danach alle Felder neu oder alle wie vorher.
 * Ist ein Wert gleich wie vorher, behält er seine Herkunft (source, suggestion_id),
 * damit ein bestätigter KI-Vorschlag nicht zu «selbst festgelegt» wird.
 */
function profile_save_fields(PDO $pdo, int $profileId, array $clean): void
{
    if ($clean === []) {
        return;
    }

    $select = $pdo->prepare(
        'SELECT value, source, suggestion_id FROM brand_profile_entries WHERE profile_id = :p AND field_key = :k'
    );
    $delete = $pdo->prepare('DELETE FROM brand_profile_entries WHERE profile_id = :p AND field_key = :k');
    $insert = $pdo->prepare(
        'INSERT INTO brand_profile_entries (profile_id, field_key, value, position, source, suggestion_id)
         VALUES (:p, :k, :v, :pos, :s, :sid)'
    );

    $pdo->beginTransaction();
    try {
        foreach ($clean as $key => $values) {
            // 1. Herkunft der bisherigen Werte merken
            $select->execute([':p' => $profileId, ':k' => $key]);
            $origin = [];
            foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $origin[$row['value']] = $row;
            }

            // 2. Alle Zeilen dieses Feldes löschen
            $delete->execute([':p' => $profileId, ':k' => $key]);

            // 3. Neu einfügen, position = Schlüssel aus validate_profile_input()
            foreach ($values as $position => $value) {
                $old = $origin[$value] ?? null;
                $insert->execute([
                    ':p'   => $profileId,
                    ':k'   => $key,
                    ':v'   => $value,
                    ':pos' => $position,
                    ':s'   => $old['source'] ?? 'nutzer',
                    ':sid' => $old['suggestion_id'] ?? null,
                ]);
            }
        }

        // Profil als geändert markieren (z. B. für «zuletzt bearbeitet» auf dem Dashboard)
        $touch = $pdo->prepare('UPDATE brand_profiles SET updated_at = CURRENT_TIMESTAMP WHERE id = :p');
        $touch->execute([':p' => $profileId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack(); // nichts halb gespeichert
        throw $e;
    }
}

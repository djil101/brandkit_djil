<?php
// brand-check.php
// Nimmt Caption und 1 bis 10 Bilder entgegen (FormData: caption, bilder[]),
// prüft sie mit der KI gegen das Markenprofil und gibt das Ergebnis als JSON zurück.
// Bilder werden nicht gespeichert: Sie liegen nur als temporäre Upload-Dateien vor
// und werden am Ende gelöscht, auch im Fehlerfall (register_shutdown_function).

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // Cookie nicht bei Anfragen von fremden Seiten mitsenden
session_start();
header('Content-Type: application/json');

// Nur für Tests auf true setzen (z. B. Stabilitätstest): Fehlerantworten enthalten dann den
// technischen Grund («detail»), Erfolgsantworten den Block «debug». Im Betrieb false.
// Der technische Grund steht unabhängig davon immer im Fehlerlog (error_log).
const BRAND_CHECK_DEBUG = false;

const MAX_IMAGES      = 10;
const MAX_IMAGE_BYTES = 10 * 1024 * 1024; // 10 MB
const MAX_CAPTION     = 2200;             // Zeichenlimit von Instagram
const ALLOWED_MIME    = ['image/jpeg', 'image/png'];

/** Antwort senden und Skript beenden. */
function respond(int $httpCode, array $data): never
{
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function respond_error(int $httpCode, string $message, ?string $detail = null): never
{
    $data = ['status' => 'error', 'message' => $message];
    if (BRAND_CHECK_DEBUG && $detail !== null) {
        $data['detail'] = $detail;
    }
    respond($httpCode, $data);
}

// ---------- 1. Session prüfen (immer zuerst) ----------
if (!isset($_SESSION['user_id'])) {
    respond_error(401, 'Bitte melde dich an.');
}
// Session freigeben: Der KI-Aufruf dauert lange, andere Seiten sollen in der Zeit nicht blockiert sein
session_write_close();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_error(405, 'Ungültige Anfrage.');
}

require_once '../system/config.php';    // $pdo und $openaiApiKey
require_once '../system/ki_openai.php'; // ki_brand_check(), bindet brand_check.php ein
require_once '../system/profile.php';   // Markenprofil aus der Datenbank

// Zwei KI-Versuche à max. 90 s sollen nicht am Zeitlimit von PHP scheitern
set_time_limit(200);

// ---------- 2. Eingaben prüfen ----------

// Ist der ganze Upload grösser als post_max_size, sind $_POST und $_FILES leer
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    respond_error(413, 'Die Bilder sind zusammen zu gross.');
}

$caption = trim($_POST['caption'] ?? '');
if ($caption === '') {
    respond_error(400, 'Bitte gib eine Caption ein.');
}
if (!mb_check_encoding($caption, 'UTF-8')) {
    respond_error(400, 'Die Caption enthält ungültige Zeichen.');
}
if (mb_strlen($caption) > MAX_CAPTION) {
    respond_error(400, 'Die Caption ist länger als ' . MAX_CAPTION . ' Zeichen.');
}

// $_FILES['bilder'] hat pro Eigenschaft eine Liste (name[], tmp_name[], error[] ...).
// Hier in eine Liste mit einem Eintrag pro Bild umbauen.
$uploads = [];
if (isset($_FILES['bilder']) && is_array($_FILES['bilder']['tmp_name'])) {
    foreach ($_FILES['bilder']['tmp_name'] as $i => $tmpName) {
        $uploads[] = [
            'tmp_name' => $tmpName,
            'error'    => $_FILES['bilder']['error'][$i],
            'size'     => $_FILES['bilder']['size'][$i],
        ];
    }
}

// Upload-Dateien am Ende in jedem Fall löschen, auch nach einer Fehlermeldung.
// register_shutdown_function statt finally, weil respond() mit exit endet und exit finally überspringt.
register_shutdown_function(function () use ($uploads) {
    foreach ($uploads as $upload) {
        if (is_file($upload['tmp_name'])) {
            unlink($upload['tmp_name']);
        }
    }
});

// ---------- Profil prüfen (ohne Profil gibt es nichts zu vergleichen) ----------
// Erst hier, nach register_shutdown_function: So werden die Bilder auch bei dieser Meldung gelöscht.
// Der Brand-Check läuft nur mit abgeschlossenem Schnellstart und allen Pflichtfeldern.
// Kein Rückfall aufs Testprofil. 409 = «Konflikt»: Die Anfrage ist gültig, aber der Zustand passt noch nicht.
try {
    $profile = profile_find($pdo, (int) $_SESSION['user_id']);
    $entries = $profile ? profile_entries($pdo, (int) $profile['id']) : [];
} catch (Throwable $e) {
    error_log('Brand-Check Profil laden: ' . $e->getMessage());
    respond_error(500, 'Dein Profil konnte nicht geladen werden. Bitte versuch es nochmals.', $e->getMessage());
}
if ($profile === null) {
    respond_error(409, 'Lege zuerst dein Markenprofil an.');
}
if (!profile_summary($profile, $entries)['check_bereit']) {
    respond_error(409, 'Schliesse zuerst den Schnellstart ab.');
}

try {
    if (count($uploads) < 1) {
        respond_error(400, 'Bitte lade mindestens ein Bild hoch.');
    }
    if (count($uploads) > MAX_IMAGES) {
        respond_error(400, 'Du kannst höchstens ' . MAX_IMAGES . ' Bilder hochladen.');
    }

    $finfo  = new finfo(FILEINFO_MIME_TYPE);
    $images = [];
    foreach ($uploads as $i => $upload) {
        $nr = $i + 1;

        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
            respond_error(400, "Bild $nr ist zu gross (max. 10 MB).");
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            respond_error(400, "Bild $nr konnte nicht hochgeladen werden.");
        }
        if ($upload['size'] > MAX_IMAGE_BYTES) {
            respond_error(400, "Bild $nr ist zu gross (max. 10 MB).");
        }

        // Echten Dateityp aus dem Inhalt lesen, nicht aus Dateiname oder Browser-Angabe
        $mime = $finfo->file($upload['tmp_name']);
        if (!in_array($mime, ALLOWED_MIME, true) || getimagesize($upload['tmp_name']) === false) {
            respond_error(400, "Bild $nr ist kein JPG oder PNG.");
        }

        $images[] = ['path' => $upload['tmp_name'], 'mime' => $mime];
    }

    // ---------- 3. Prompt bauen ($entries wurde oben aus der Datenbank geladen) ----------
    $profileText = format_profile_for_prompt($entries);
    $prompt      = build_brand_check_prompt($profileText, $caption);

    // ---------- 4. KI aufrufen (inkl. Validierung und einem Wiederholungsversuch) ----------
    $start  = microtime(true);
    $result = ki_brand_check($prompt, $images);

    // ---------- 5. Ergebnis vervollständigen: Hinweise filtern, fehlende Angaben, verbesserter Prompt ----------
    $final = finalize_brand_check_result($result, $entries, $caption);

    $data = ['status' => 'success', 'result' => $final['result']];
    if (BRAND_CHECK_DEBUG) {
        $data['debug'] = [
            'modell'             => OPENAI_MODEL,
            'prompt'             => basename(BRAND_CHECK_PROMPT_FILE), // z. B. brand_check_v3.txt
            'dauer_s'            => round(microtime(true) - $start, 1),
            'anz_bilder'         => count($images),
            'hinweise_verworfen' => $final['hinweise_verworfen'], // Messgrösse für den Stabilitätstest
        ];
    }
    respond(200, $data);

} catch (UnexpectedValueException $e) {
    // Zweimal ungültige Antwort (muss vor RuntimeException stehen, weil es eine Unterart davon ist)
    error_log('Brand-Check ungültige Antwort: ' . $e->getMessage());
    respond_error(502, 'Die KI hat keine gültige Antwort geliefert. Bitte versuch es nochmals.', $e->getMessage());

} catch (RuntimeException $e) {
    // Netzwerk, Timeout, HTTP-Fehler, Verweigerung, fehlender Key
    error_log('Brand-Check Fehler: ' . $e->getMessage());
    respond_error(503, 'Die KI ist gerade nicht erreichbar. Bitte versuch es später nochmals.', $e->getMessage());

} catch (Throwable $e) {
    error_log('Brand-Check unerwarteter Fehler: ' . $e->getMessage());
    respond_error(500, 'Etwas ist schiefgelaufen. Bitte versuch es nochmals.', $e->getMessage());

}

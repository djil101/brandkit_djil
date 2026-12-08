<?php
// briefing-get.php
// GET: KI-Briefing (S08) der eingeloggten Person, aus dem Markenprofil zusammengesetzt (ohne KI).
// Antwort: { status: "success", briefing: "Du hilfst mir …", profile: { … wie profile-get.php … } }
//      409 { status: "error", message } ohne Profil oder ohne abgeschlossenen Schnellstart
//          (wie beim Brand-Check: Ohne Pflichtangaben gibt es kein sinnvolles Briefing)

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // Cookie nicht bei Anfragen von fremden Seiten mitsenden
session_start();
header('Content-Type: application/json');

/** Antwort senden und Skript beenden. */
function respond(int $httpCode, array $data): never
{
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Session prüfen (immer zuerst)
if (!isset($_SESSION['user_id'])) {
    respond(401, ['status' => 'error', 'message' => 'Bitte melde dich an.']);
}
$userId = (int) $_SESSION['user_id'];
session_write_close(); // Session wird nur gelesen, andere Anfragen sollen nicht warten

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(405, ['status' => 'error', 'message' => 'Ungültige Anfrage.']);
}

require_once '../system/config.php';      // $pdo
require_once '../system/profile.php';     // profile_find(), profile_entries(), profile_summary()
require_once '../system/ki_briefing.php'; // build_ki_briefing()

try {
    $profile = profile_find($pdo, $userId);
    if ($profile === null) {
        respond(409, ['status' => 'error', 'message' => 'Lege zuerst dein Markenprofil an.']);
    }
    $entries = profile_entries($pdo, (int) $profile['id']);
    $summary = profile_summary($profile, $entries);
    if (!$summary['check_bereit']) {
        respond(409, ['status' => 'error', 'message' => 'Schliesse zuerst den Schnellstart ab.']);
    }

    respond(200, [
        'status'   => 'success',
        'briefing' => build_ki_briefing(profile_values($entries)),
        'profile'  => $summary, // für die Karte «Daraus besteht dein Briefing»
    ]);
} catch (Throwable $e) {
    error_log('KI-Briefing fehlgeschlagen: ' . $e->getMessage());
    respond(500, ['status' => 'error', 'message' => 'Dein Briefing konnte nicht erstellt werden. Bitte versuch es nochmals.']);
}

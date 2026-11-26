<?php
// profile-get.php
// GET: gibt das Markenprofil der eingeloggten Person zurück.
// Antwort: { status: "success", profile: null } (noch kein Profil)
//      oder { status: "success", profile: { onboarding_status, felder, fehlende_pflichtfelder,
//                                            nicht_beurteilbar, fehlende_profilangaben, check_bereit } }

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

require_once '../system/config.php';  // $pdo
require_once '../system/profile.php';

try {
    $profile = profile_find($pdo, $userId);
    $summary = $profile ? profile_summary($profile, profile_entries($pdo, (int) $profile['id'])) : null;
    respond(200, ['status' => 'success', 'profile' => $summary]);
} catch (Throwable $e) {
    error_log('Profil lesen fehlgeschlagen: ' . $e->getMessage());
    respond(500, ['status' => 'error', 'message' => 'Dein Profil konnte nicht geladen werden. Bitte versuch es nochmals.']);
}

<?php
// profile-save.php
// POST (JSON): speichert Felder des Markenprofils. Gilt für jeden field_key aus PROFILE_FIELDS,
// damit S04, S05 und S07 denselben Endpunkt nutzen.
//
// Body: { "felder": { "markenname": "Studio Morgenlicht", "wert": ["herzlich", "ehrlich"] },
//         "abschliessen": "schnellstart" }
//   - Nur die gesendeten Felder werden geändert, alle anderen bleiben, wie sie sind.
//   - Leerer Wert ("" oder []) leert das Feld.
//   - Das erste Speichern legt das Profil an (Status «schnellstart» = Entwurf).
//   - abschliessen (optional): welcher Onboarding-Schritt fertig ist. Der Status geht nur vorwärts:
//       "schnellstart" (S04): Pflichtfelder müssen gefüllt sein, schnellstart → vertiefung
//       "vertiefung"   (S05): Schnellstart muss abgeschlossen sein, vertiefung → abgeschlossen
// Antwort: { status: "success", profile: {...} } in derselben Form wie profile-get.php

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
session_write_close();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['status' => 'error', 'message' => 'Ungültige Anfrage.']);
}

$data = json_decode(file_get_contents('php://input'), true);
$felder = $data['felder'] ?? null;
if (!is_array($felder)) {
    respond(400, ['status' => 'error', 'message' => 'Ungültige Anfrage.']);
}
$abschliessen = $data['abschliessen'] ?? null;
if ($abschliessen !== null && !in_array($abschliessen, ['schnellstart', 'vertiefung'], true)) {
    respond(400, ['status' => 'error', 'message' => 'Ungültige Anfrage.']);
}

require_once '../system/config.php';  // $pdo
require_once '../system/profile.php';

try {
    // 1. Zuerst prüfen, dann schreiben: Bei einem ungültigen Feld wird nichts gespeichert.
    //    Nach dem Schnellstart dürfen Pflichtfelder nicht mehr geleert werden.
    $profile = profile_find($pdo, $userId);
    $status  = $profile['onboarding_status'] ?? 'schnellstart';
    $clean   = validate_profile_input($felder, $status !== 'schnellstart');

    // 2. Profil beim ersten Speichern anlegen (= Entwurf), dann die Felder speichern
    $profile ??= profile_create($pdo, $userId);
    $profileId = (int) $profile['id'];
    profile_save_fields($pdo, $profileId, $clean);

    $summary = profile_summary($profile, profile_entries($pdo, $profileId));

    // 3. Onboarding-Schritt abschliessen (Status geht nur vorwärts, nie zurück)
    if ($abschliessen !== null) {
        // Für beide Schritte gilt: Pflichtfelder müssen gefüllt sein.
        // Die Felder sind trotzdem gespeichert (Entwurf), nur der Status bleibt.
        if ($summary['fehlende_pflichtfelder'] !== []) {
            respond(400, [
                'status'                 => 'error',
                'message'                => 'Bitte fülle alle Pflichtfelder aus.',
                'fehlende_pflichtfelder' => $summary['fehlende_pflichtfelder'],
            ]);
        }

        $current = $profile['onboarding_status'];
        $next    = null;
        if ($abschliessen === 'schnellstart' && $current === 'schnellstart') {
            $next = 'vertiefung';
        } elseif ($abschliessen === 'vertiefung') {
            if ($current === 'schnellstart') {
                respond(400, ['status' => 'error', 'message' => 'Schliesse zuerst den Schnellstart ab.']);
            }
            if ($current === 'vertiefung') {
                $next = 'abgeschlossen';
            }
        }
        // Alle anderen Fälle (z. B. S04 nochmals abschliessen, obwohl schon «abgeschlossen»): nichts ändern

        if ($next !== null) {
            profile_set_status($pdo, $profileId, $next);
            $profile['onboarding_status'] = $next;
            $summary = profile_summary($profile, profile_entries($pdo, $profileId));
        }
    }

    respond(200, ['status' => 'success', 'profile' => $summary]);

} catch (InvalidArgumentException $e) {
    // Ungültige Eingabe: Meldung ist für Menschen geschrieben (aus validate_profile_input)
    respond(400, ['status' => 'error', 'message' => $e->getMessage()]);

} catch (Throwable $e) {
    error_log('Profil speichern fehlgeschlagen: ' . $e->getMessage());
    respond(500, ['status' => 'error', 'message' => 'Speichern hat nicht geklappt. Bitte versuch es nochmals.']);
}

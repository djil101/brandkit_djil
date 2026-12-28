<?php
// protected.php
// Gibt zurück, wer angemeldet ist (user_id, email). Wird von js/auth.js auf jeder geschützten Seite aufgerufen.
// Nicht angemeldet: HTTP 401, auth.js leitet dann auf /login.html um.
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // Cookie nicht bei Anfragen von fremden Seiten mitsenden
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    // Statt Weiterleitung eine JSON-Antwort mit 401, wie bei allen anderen Endpunkten
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Bitte melde dich an.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'status'  => 'success',
    'user_id' => $_SESSION['user_id'],
    'email'   => $_SESSION['email'],
], JSON_UNESCAPED_UNICODE);

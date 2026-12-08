<?php
// login.php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // Cookie nicht bei Anfragen von fremden Seiten mitsenden
// ini_set('session.cookie_secure', 1); // if using HTTPS
session_start();
header('Content-Type: application/json');

require_once '../system/config.php';
require_once '../system/profile.php'; // profile_find()

/**
 * Seite nach dem Login (Flow-Regel S03):
 * kein Profil oder Schnellstart nicht abgeschlossen (Entwurf) → S04,
 * Vertiefung angefangen, aber nicht abgeschlossen → S05, sonst → Dashboard.
 */
function next_page_after_login(PDO $pdo, int $userId): string
{
    $profile = profile_find($pdo, $userId);
    if ($profile === null || $profile['onboarding_status'] === 'schnellstart') {
        return '/onboarding.html';
    }
    if ($profile['onboarding_status'] === 'vertiefung') {
        return '/vertiefung.html';
    }
    return '/dashboard.html';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    $email    = trim($data['email'] ?? '');
    $password = trim($data['password'] ?? '');

    if (!$email || !$password) {
        echo json_encode(["status" => "error", "message" => "Email and password are required"]);
        exit;
    }

    // Check user in DB
    $stmt = $pdo->prepare("SELECT id, password FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify password
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email']   = $email;

        // "weiter": Die Regel steht auf dem Server, login.js leitet nur dorthin
        echo json_encode([
            "status" => "success",
            "weiter" => next_page_after_login($pdo, (int) $user['id']),
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
}

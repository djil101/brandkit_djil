<?php
// config.php
$host = 'localhost';
$db   = 'myapp';  // Change to your DB name
$user = 'root';   // Change to your DB user
$pass = '';       // Change to your DB pass if needed

// OpenAI-API-Key für den Brand-Check. Nur hier in config.php, nie ins Repo oder ins JavaScript.
$openaiApiKey = ''; // z. B. 'sk-...'

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    // Optional: Set error mode
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    // Technischer Grund nur ins Fehlerlog: Die Meldung kann Host und DB-Benutzer enthalten
    error_log('DB-Verbindung fehlgeschlagen: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Der Server ist gerade nicht erreichbar. Bitte versuch es später nochmals.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

<?php
// logout.php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // Cookie nicht bei Anfragen von fremden Seiten mitsenden
session_start();
$_SESSION = [];
session_destroy();

// Return a success response instead of redirecting
header('Content-Type: application/json');
echo json_encode(["status" => "success"]);
exit;

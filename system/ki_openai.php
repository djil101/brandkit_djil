<?php
// ki_openai.php
// KI-Aufruf für den Brand-Check über die OpenAI Responses API.
// Der Endpunkt kennt nur ki_brand_check(). Für einen anderen Anbieter (z. B. Claude) wird eine
// neue Datei mit derselben Funktion geschrieben und im Endpunkt statt dieser eingebunden.
//
// Braucht $openaiApiKey aus system/config.php (wird vom Endpunkt vorher eingebunden).

require_once __DIR__ . '/brand_check.php';

// ---------- Einstellungen: nur hier ändern (z. B. Terra und Luna im Stabilitätstest vergleichen) ----------
const OPENAI_URL              = 'https://api.openai.com/v1/responses';
const OPENAI_MODEL            = 'gpt-6.1-terra';  // Alternative: 'gpt-6-luna' (im Test 9.11.2026 weniger stabil)
const OPENAI_REASONING_EFFORT = 'low';            // niedrig: wenig «Nachdenken», stabilere Urteile
const OPENAI_TEMPERATURE      = null;             // gpt-6.1-terra lehnt temperature ab (HTTP 400), Steuerung über reasoning effort
const OPENAI_MAX_OUTPUT       = 6000;             // Obergrenze Tokens inkl. Reasoning
const OPENAI_CONNECT_TIMEOUT  = 10;               // Sekunden für den Verbindungsaufbau
const OPENAI_TIMEOUT          = 90;               // Sekunden für die ganze Antwort
const OPENAI_IMAGE_DETAIL     = 'high';           // Bilder sind schon auf max. 1500 px verkleinert

/**
 * Führt den Brand-Check aus und gibt die geprüfte, bereinigte Antwort zurück.
 *
 * $images: Liste von ['path' => Pfad zur Datei, 'mime' => 'image/jpeg' oder 'image/png']
 *
 * Ungültige Antwort (kein JSON, Kriterium fehlt, falsches Urteil, abgeschnitten):
 * einmal neu versuchen, danach UnexpectedValueException.
 * Netzwerkfehler, Timeout, HTTP-Fehler, Verweigerung: RuntimeException, ohne neuen Versuch.
 */
function ki_brand_check(string $prompt, array $images): array
{
    $payload = openai_build_payload($prompt, $images);

    for ($attempt = 1; $attempt <= 2; $attempt++) {
        try {
            $text = openai_request($payload);
            $data = json_decode($text, true);
            if ($data === null) {
                throw new UnexpectedValueException('Antwort ist kein gültiges JSON');
            }
            return validate_brand_check_result($data);
        } catch (UnexpectedValueException $e) {
            if ($attempt === 2) {
                throw $e;
            }
            error_log('Brand-Check: ungültige Antwort, neuer Versuch. Grund: ' . $e->getMessage());
        }
    }
}

/**
 * Baut den Request-Body für OpenAI: Prompt als Text, jedes Bild als Base64-Data-URL,
 * Antwortformat per JSON Schema erzwungen.
 */
function openai_build_payload(string $prompt, array $images): array
{
    $content = [
        ['type' => 'input_text', 'text' => $prompt],
    ];

    foreach ($images as $image) {
        $bytes = file_get_contents($image['path']);
        if ($bytes === false) {
            throw new RuntimeException('Bild konnte nicht gelesen werden');
        }
        $content[] = [
            'type'      => 'input_image',
            'image_url' => 'data:' . $image['mime'] . ';base64,' . base64_encode($bytes),
            'detail'    => OPENAI_IMAGE_DETAIL,
        ];
    }

    $payload = [
        'model' => OPENAI_MODEL,
        'input' => [
            ['role' => 'user', 'content' => $content],
        ],
        'text' => [
            'format' => [
                'type'   => 'json_schema',
                'name'   => 'brand_check',
                'schema' => brand_check_json_schema(),
                'strict' => true,
            ],
        ],
        'reasoning'         => ['effort' => OPENAI_REASONING_EFFORT],
        'max_output_tokens' => OPENAI_MAX_OUTPUT,
        'store'             => false, // OpenAI soll Anfrage und Antwort nicht für später aufbewahren
    ];

    if (OPENAI_TEMPERATURE !== null) {
        $payload['temperature'] = OPENAI_TEMPERATURE;
    }

    return $payload;
}

/**
 * Schickt den Request per cURL und gibt den Antworttext der KI zurück (noch nicht geprüft).
 */
function openai_request(array $payload): string
{
    global $openaiApiKey; // aus system/config.php

    if (empty($openaiApiKey)) {
        throw new RuntimeException('$openaiApiKey fehlt in system/config.php');
    }

    $curl = curl_init(OPENAI_URL);
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $openaiApiKey,
        ],
        CURLOPT_RETURNTRANSFER => true, // Antwort als String zurückgeben statt direkt ausgeben
        CURLOPT_CONNECTTIMEOUT => OPENAI_CONNECT_TIMEOUT,
        CURLOPT_TIMEOUT        => OPENAI_TIMEOUT,
    ]);

    $body     = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($curl);

    // 1. Gar keine Antwort: Netzwerkfehler oder Timeout
    if ($body === false) {
        throw new RuntimeException('KI nicht erreichbar: ' . $curlErr);
    }

    $response = json_decode($body, true);

    // 2. HTTP-Fehler (z. B. 400 bei einem Parameter, den das Modell nicht kennt, 401 bei falschem Key)
    if ($httpCode !== 200) {
        $message = $response['error']['message'] ?? 'unbekannter Fehler';
        throw new RuntimeException("OpenAI HTTP $httpCode: $message");
    }

    // 3. Antwort nicht fertig, z. B. bei max_output_tokens abgeschnitten: als ungültig behandeln
    if (($response['status'] ?? null) !== 'completed') {
        $reason = $response['incomplete_details']['reason'] ?? ($response['status'] ?? 'kein Status');
        throw new UnexpectedValueException('Antwort unvollständig: ' . $reason);
    }

    // 4. Text aus output[].content[] holen. Eine Verweigerung (refusal) ist ein echter Fehler.
    foreach ($response['output'] ?? [] as $item) {
        foreach ($item['content'] ?? [] as $part) {
            if (($part['type'] ?? null) === 'refusal') {
                throw new RuntimeException('KI hat die Prüfung verweigert: ' . ($part['refusal'] ?? ''));
            }
            if (($part['type'] ?? null) === 'output_text') {
                return $part['text'];
            }
        }
    }

    throw new UnexpectedValueException('Kein Antworttext gefunden');
}

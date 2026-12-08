<?php
// ki_briefing.php
// KI-Briefing (S08): Text aus dem Markenprofil, den man zu Beginn eines Chats in ChatGPT, Claude
// oder Gemini einfügt. Wird aus einer Vorlage zusammengesetzt, es braucht keine KI.
// Nutzt dieselben Hilfsfunktionen wie der verbesserte Prompt im Brand-Check (brand_check.php).

require_once __DIR__ . '/brand_check.php'; // fill_template(), read_template(), sprachfarbe_text(), duel_sentences()

// Neue Version = neue Datei in prompts/, bestehende Vorlagen nicht inhaltlich ändern (wie beim Brand-Check).
const KI_BRIEFING_FILE = __DIR__ . '/prompts/ki_briefing_v1.txt';

/**
 * Füllt die Briefing-Vorlage mit den Profilwerten.
 * $values hat die Form von profile_values(): ['wert' => ['herzlich', 'ehrlich'], 'satz_duell' => [1 => 'rot'], ...]
 * Leere Profilfelder lassen ihre Zeile weg (fill_template). Name, Ansprache und die Bild-Regel (mit oder ohne
 * Markenfarben) stehen immer da, deshalb hat jeder Abschnitt mindestens eine Zeile unter seinem Titel.
 */
function build_ki_briefing(array $values): string
{
    // Profilwert als Text, null wenn leer (dann fällt die Zeile in der Vorlage weg)
    $list = fn(string $key) => empty($values[$key]) ? null : implode(', ', $values[$key]);

    $duelChoices   = $values['satz_duell'] ?? [];
    $duelSentences = duel_sentences($duelChoices, $values['ansprache'][0] ?? 'Du');
    $sprachfarbe   = sprachfarbe_text($duelChoices);
    $mundart       = ($values['regel_mundart'][0] ?? null) === 'ja';

    return fill_template(read_template(KI_BRIEFING_FILE), [
        'MARKENNAME'        => $list('markenname'),
        'BRANCHE'           => $list('branche'),
        'ANGEBOT'           => $list('angebot'),
        'ZIELGRUPPE'        => $list('zielgruppe'),
        'REGION'            => $list('region'),
        'WERTE'             => $list('wert'),
        'ANSPRACHE'         => $list('ansprache'),
        'TONALITAET'        => $list('tonalitaet'),
        'SPRACHFARBE'       => $sprachfarbe === '' ? null : $sprachfarbe,
        // Gewählte Sätze als Beispiele für den Ton (gespeichert ist nur die Farbe, der Satz kommt aus SATZ_DUELLE)
        'SATZ_DUELLE'       => $duelSentences ? quote_sentences($duelSentences, ' ') : null,
        'LIEBLINGSWOERTER'  => $list('lieblingswort'),
        'NOGO_WOERTER'      => $list('nogo_wort'),
        'REGEL_EMOJIS'      => $list('regel_emojis'),
        'REGEL_GENDERN'     => $list('regel_gendern'),
        'REGEL_ANGLIZISMEN' => $list('regel_anglizismen'),
        'FARBEN'            => $list('farbe'),
        'FARB_AUSNAHMEN'    => $list('farbe_ausnahme'),
        'BILDSPRACHE'       => $list('bildsprache'),
        // Schalter: '' = Zeile behalten, null = Zeile weglassen
        'OHNE_MUNDART'      => $mundart ? null : '',
        'MIT_MUNDART'       => $mundart ? '' : null,
        'MIT_FARBEN'        => empty($values['farbe']) ? null : '',
        'OHNE_FARBEN'       => empty($values['farbe']) ? '' : null,
    ]);
}

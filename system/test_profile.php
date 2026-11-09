<?php
// test_profile.php
// Fiktives Testprofil «Studio Morgenlicht» für den Brand-Check, solange die Profilseiten fehlen.
//
// Gleiche Form wie die Zeilen aus brand_profile_entries, damit es später 1:1 durch die
// Datenbankabfrage ersetzt werden kann, z. B.:
//   SELECT field_key, value, position, source FROM brand_profile_entries
//   WHERE profile_id = :id ORDER BY field_key, position
//
// Bewusst so gebaut, dass der Test etwas beweist:
//   - bildsprache fehlt absichtlich  → A6 muss «nicht_beurteilbar» ergeben (Zusatztest aus dem PoC)
//   - nogo_wort «perfekt» ist gesetzt → die Test-Caption («Perfekte Familienfotos») muss bei A3
//     gelb oder rot ergeben
//   - farbe_ausnahme ist leer, das ist erlaubt
//
// Positionen: Listen ab 0, Einzelwerte 0. Ausnahme satz_duell: position = Nummer des Duells (1 bis 5).

function test_profile_entries(): array
{
    $rows = [
        // S04 Schnellstart
        ['markenname', 'Studio Morgenlicht', 0],
        ['branche', 'Familien- und Porträtfotografie', 0],
        ['angebot', 'Natürliche Familien- und Paarshootings draussen oder bei dir zu Hause, ohne gestellte Posen.', 0],
        ['ansprache', 'Du', 0],
        ['zielgruppe', 'Junge Familien und Paare in der Region Chur, die echte Erinnerungen statt Studiobilder möchten.', 0],
        ['region', 'Chur und Umgebung', 0],
        ['wert', 'herzlich', 0],
        ['wert', 'ehrlich', 1],
        ['wert', 'verspielt', 2],

        // S05 Meine Sprache
        ['satz_duell', 'Ich freue mich riesig, dich kennenzulernen!', 1],
        ['satz_duell', 'Bei uns darf gelacht, gekleckert und getobt werden.', 2],
        ['satz_duell', 'Echte Momente sind mir wichtiger als gestellte Posen.', 3],
        ['satz_duell', 'Lass uns einfach losspazieren und schauen, was passiert.', 4],
        ['satz_duell', 'Deine Familie, so wie sie ist.', 5],
        ['tonalitaet', 'herzlich', 0],
        ['tonalitaet', 'locker', 1],
        ['regel_emojis', 'wenige', 0],
        ['regel_mundart', 'nein', 0],
        ['regel_gendern', 'Doppelpunkt', 0],
        ['regel_anglizismen', 'wenige', 0],
        ['lieblingswort', 'echte Momente', 0],
        ['lieblingswort', 'gemeinsam', 1],
        ['lieblingswort', 'begleiten', 2],
        ['lieblingswort', 'Erinnerungen', 3],
        ['nogo_wort', 'perfekt', 0],
        ['nogo_wort', 'Schnäppchen', 1],
        ['nogo_wort', 'Paket', 2],

        // S05 Mein Look (bildsprache absichtlich leer, siehe oben)
        ['farbe', '#E8B58A', 0],
        ['farbe', '#6B8F71', 1],
        ['farbe', '#F7F1E8', 2],
    ];

    return array_map(
        fn($r) => ['field_key' => $r[0], 'value' => $r[1], 'position' => $r[2], 'source' => 'nutzer'],
        $rows
    );
}

// Test-Caption passend zur fiktiven Marke. Enthält absichtlich das No-Go-Wort «perfekt».
const TEST_CAPTION = "Gestern durften wir eine Familie bei ihrem ersten Shooting begleiten 🌿 "
    . "Perfekte Familienfotos entstehen nicht durch Posen, sondern durch echte Momente. "
    . "Hast du Lust auf dein eigenes Shooting? Link in der Bio! #familienfotografie #chur #fotografin";

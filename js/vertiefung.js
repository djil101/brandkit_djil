// vertiefung.js: Onboarding Vertiefung (S05). Alles freiwillig.
// Der Login-Schutz kommt von auth.js. Laden und Speichern kommen aus profil-speichern.js.
// Ablauf: Profil laden (ohne abgeschlossenen Schnellstart zurück zu S04) → Formular füllen
// → jede Änderung automatisch speichern.
// Stand Schritt 3: Karte «Meine Sprache». «Mein Look» und die Buttons folgen in Schritt 4.

const RULE_FIELDS = ["regel_emojis", "regel_mundart", "regel_gendern", "regel_anglizismen"];
const WORD_FIELDS = ["lieblingswort", "nogo_wort"];

const vertiefungForm = document.getElementById("vertiefungForm");
const duelList = document.getElementById("duelList");
const duelCounter = document.getElementById("duelCounter");
const prevDuelBtn = document.getElementById("prevDuelBtn");
const nextDuelBtn = document.getElementById("nextDuelBtn");
const tplDuel = document.getElementById("tplDuel");
const tplDuelOption = document.getElementById("tplDuelOption");

let duelChoices = {}; // gewählte Farbe pro Duell, z. B. { 1: "rot", 4: "gelb" }
let duelFieldsets = []; // ein <fieldset> pro Duell, in der Reihenfolge der Duelle
let currentDuel = 0; // Index des sichtbaren Duells (0 = Duell 1)

// ---------- Satz-Duelle ----------

/** Baut die Duelle aus profile.satz_duelle: [{ nr, optionen: [{ farbe, satz }, { farbe, satz }] }]. */
function renderDuels(duels) {
  duelFieldsets = duels.map((duel) => {
    const fieldset = tplDuel.content.firstElementChild.cloneNode(true);
    // Für Screenreader: Frage und Nummer stehen in der (unsichtbaren) Legende jedes Duells
    fieldset.querySelector("legend").textContent = `Satz-Duell ${duel.nr} von ${duels.length}: Welcher Satz klingt mehr nach dir?`;
    const options = fieldset.querySelector(".ob-duel-options");

    duel.optionen.forEach((option, index) => {
      const label = tplDuelOption.content.firstElementChild.cloneNode(true);
      const radio = label.querySelector("input");
      radio.name = `duell-${duel.nr}`;
      radio.value = option.farbe; // gespeichert wird die Farbe, nicht der Satz
      radio.checked = duelChoices[duel.nr] === option.farbe;
      radio.addEventListener("change", () => chooseDuel(duel.nr, option.farbe));
      label.querySelector(".ob-duel-letter").textContent = index === 0 ? "A" : "B";
      label.querySelector(".ob-duel-text").textContent = `«${option.satz}»`;
      options.append(label);
    });
    return fieldset;
  });
  duelList.replaceChildren(...duelFieldsets);

  // Mit dem ersten noch offenen Duell beginnen (alle beantwortet: mit dem ersten)
  const firstOpen = duels.findIndex((duel) => !duelChoices[duel.nr]);
  showDuel(firstOpen === -1 ? 0 : firstOpen);
}

/** Zeigt genau ein Duell an und passt Zähler und Blätter-Buttons an. */
function showDuel(index) {
  currentDuel = index;
  duelFieldsets.forEach((fieldset, i) => (fieldset.hidden = i !== index));
  duelCounter.textContent = `Satz-Duell ${index + 1} von ${duelFieldsets.length}`;

  // Am Anfang bzw. Ende ist der Button gesperrt. Hatte er gerade den Fokus,
  // springt der Fokus auf den anderen Button, damit er nicht verloren geht.
  const atStart = index === 0;
  const atEnd = index === duelFieldsets.length - 1;
  if (atStart && document.activeElement === prevDuelBtn) nextDuelBtn.focus();
  if (atEnd && document.activeElement === nextDuelBtn) prevDuelBtn.focus();
  prevDuelBtn.disabled = atStart;
  nextDuelBtn.disabled = atEnd;
}

/** Ein Duell wurde beantwortet: Farbe merken und alle Duelle zusammen speichern. */
function chooseDuel(nr, color) {
  duelChoices[nr] = color;
  // Kopie senden ({ ...duelChoices }), damit eine spätere Änderung die wartende Anfrage nicht verändert
  saveProfileField("satz_duell", { ...duelChoices });
  // Bewusst kein automatisches Weiterblättern: Der Fokus bleibt, wo die Person ist
}

prevDuelBtn.addEventListener("click", () => showDuel(currentDuel - 1));
nextDuelBtn.addEventListener("click", () => showDuel(currentDuel + 1));

// ---------- Tonalität, Hausregeln, Wortwahl ----------

/** Alle angekreuzten Werte einer Checkbox-Gruppe, in der Reihenfolge auf der Seite. */
function checkedValues(name) {
  return Array.from(vertiefungForm.querySelectorAll(`input[name="${name}"]:checked`)).map((box) => box.value);
}

/** «echt, gemeinsam,, Echt» → ["echt", "gemeinsam"]: am Komma trennen, leere und doppelte weg. */
function splitWords(text) {
  const words = [];
  const seen = new Set();
  text.split(",").forEach((part) => {
    const word = part.trim();
    if (word !== "" && !seen.has(word.toLowerCase())) {
      seen.add(word.toLowerCase());
      words.push(word);
    }
  });
  return words;
}

vertiefungForm.querySelectorAll('input[name="tonalitaet"]').forEach((box) => {
  box.addEventListener("change", () => saveProfileField("tonalitaet", checkedValues("tonalitaet")));
});

RULE_FIELDS.forEach((key) => {
  vertiefungForm.querySelectorAll(`input[name="${key}"]`).forEach((radio) => {
    radio.addEventListener("change", () => saveProfileField(key, radio.value));
  });
});

WORD_FIELDS.forEach((key) => {
  const input = document.getElementById(key);
  input.addEventListener("change", () => {
    const words = splitWords(input.value);
    // Bereinigt ins Feld zurückschreiben, damit man sieht, was gespeichert wird
    input.value = words.join(", ");
    saveProfileField(key, words);
  });
});

// ---------- Formular füllen ----------

function fillForm(profile) {
  const felder = profile.felder;

  duelChoices = { ...(felder.satz_duell || {}) };
  renderDuels(profile.satz_duelle);

  const tonalitaet = felder.tonalitaet || [];
  vertiefungForm.querySelectorAll('input[name="tonalitaet"]').forEach((box) => {
    box.checked = tonalitaet.includes(box.value);
  });

  RULE_FIELDS.forEach((key) => {
    vertiefungForm.querySelectorAll(`input[name="${key}"]`).forEach((radio) => {
      radio.checked = radio.value === felder[key];
    });
  });

  WORD_FIELDS.forEach((key) => {
    document.getElementById(key).value = (felder[key] || []).join(", ");
  });
}

// ---------- Start ----------

async function loadVertiefung() {
  try {
    const profile = await fetchProfile();
    if (profile === undefined) return; // nicht eingeloggt, Weiterleitung zum Login läuft

    // S05 gibt es erst nach dem Schnellstart. replace: «Zurück» im Browser führt nicht wieder hierher.
    if (profile === null || profile.onboarding_status === "schnellstart") {
      window.location.replace("/onboarding.html");
      return;
    }

    fillForm(profile);
    vertiefungForm.inert = false;
  } catch (err) {
    console.error("Profil laden fehlgeschlagen:", err);
    document.getElementById("loadError").hidden = false;
  }
}

loadVertiefung();

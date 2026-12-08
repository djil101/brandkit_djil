// vertiefung.js: Onboarding Vertiefung (S05). Alles freiwillig.
// Der Login-Schutz kommt von auth.js. Laden und Speichern kommen aus profil-speichern.js.
// Ablauf: Profil laden (ohne abgeschlossenen Schnellstart zurück zu S04) → Formular füllen
// → jede Änderung automatisch speichern.
// Karten «Meine Sprache» und «Mein Look», Buttons «Zurück», «Überspringen», «Profil abschliessen».

const RULE_FIELDS = ["regel_emojis", "regel_mundart", "regel_gendern", "regel_anglizismen"];
const WORD_FIELDS = ["lieblingswort", "nogo_wort"];
const MAX_FARBEN = 10; // wie 'max' bei farbe in PROFILE_FIELDS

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

// ---------- Markenfarben ----------

const farbeList = document.getElementById("farbeList");
const addFarbeBtn = document.getElementById("addFarbeBtn");
const farbeInputWrap = document.getElementById("farbeInputWrap");
const farbePicker = document.getElementById("farbePicker");
const farbeHex = document.getElementById("farbeHex");
const farbeAddConfirm = document.getElementById("farbeAddConfirm");
const farbeAddCancel = document.getElementById("farbeAddCancel");
const tplFarbe = document.getElementById("tplFarbe");

let farben = []; // aktuelle Markenfarben, z. B. ["#693DD2", "#F2A8D3"]

/**
 * «693dd2» oder «#693dd2» → «#693DD2». Gibt null zurück, wenn es kein gültiger Farbcode ist.
 * Gleiche Regel wie im Backend (clean_value() in system/profile.php), das zusätzlich prüft.
 */
function normalizeHex(text) {
  let hex = text.trim();
  if (!hex.startsWith("#")) hex = "#" + hex;
  return /^#[0-9A-F]{6}$/i.test(hex) ? hex.toUpperCase() : null;
}

function renderFarben() {
  const items = farben.map((farbe, index) => {
    const li = tplFarbe.content.firstElementChild.cloneNode(true);
    // farbe ist geprüft (normalizeHex bzw. Backend), deshalb sicher als CSS-Wert
    li.querySelector(".ob-color-dot").style.backgroundColor = farbe;
    li.querySelector(".ob-color-code").textContent = farbe;
    const removeBtn = li.querySelector(".ob-value-remove");
    removeBtn.setAttribute("aria-label", `Farbe ${farbe} entfernen`);
    removeBtn.addEventListener("click", () => removeFarbe(index));
    return li;
  });
  farbeList.replaceChildren(...items);

  // Bei 10 Farben gibt es keinen «+ Farbe hinzufügen» mehr
  const full = farben.length >= MAX_FARBEN;
  addFarbeBtn.hidden = full || !farbeInputWrap.hidden;
  if (full) farbeInputWrap.hidden = true;
}

function openFarbeInput() {
  addFarbeBtn.hidden = true;
  farbeInputWrap.hidden = false;
  farbeHex.value = farbePicker.value.toUpperCase(); // Startwert aus dem Farbwähler
  farbeHex.removeAttribute("aria-invalid");
  farbeHex.select();
  farbeHex.focus();
}

function closeFarbeInput() {
  farbeInputWrap.hidden = true;
  addFarbeBtn.hidden = farben.length >= MAX_FARBEN;
  addFarbeBtn.focus();
}

/** Übernimmt den Code aus dem Hex-Feld als neue Markenfarbe. */
function addFarbe() {
  const farbe = normalizeHex(farbeHex.value);
  if (farbe === null) {
    farbeHex.setAttribute("aria-invalid", "true");
    setSaveStatus("Nicht gespeichert: Gib einen Farbcode wie #693DD2 ein.", true);
    farbeHex.focus();
    return;
  }
  if (farben.includes(farbe)) {
    setSaveStatus(`${farbe} ist schon in deinen Markenfarben.`, true);
    farbeHex.focus();
    return;
  }
  farben.push(farbe);
  renderFarben();
  saveProfileField("farbe", [...farben]); // Kopie, wie bei den Duellen
  closeFarbeInput();
  // Bei 10 Farben ist «+ Farbe hinzufügen» weg: Fokus auf das «×» der neuen Farbe
  if (farben.length >= MAX_FARBEN) farbeList.querySelector("li:last-child .ob-value-remove").focus();
}

function removeFarbe(index) {
  farben.splice(index, 1);
  renderFarben();
  saveProfileField("farbe", [...farben]);
  addFarbeBtn.focus(); // der Entfernen-Button ist weg, Fokus auf «+ Farbe hinzufügen»
}

// Farbwähler → Hex-Feld
farbePicker.addEventListener("input", () => {
  farbeHex.value = farbePicker.value.toUpperCase();
  farbeHex.removeAttribute("aria-invalid");
});

// Hex-Feld → Farbwähler, sobald ein gültiger Code dasteht
farbeHex.addEventListener("input", () => {
  const farbe = normalizeHex(farbeHex.value);
  if (farbe !== null) farbePicker.value = farbe.toLowerCase(); // der Farbwähler will Kleinbuchstaben
  farbeHex.removeAttribute("aria-invalid");
});

farbeHex.addEventListener("keydown", (e) => {
  if (e.key === "Enter") {
    e.preventDefault(); // Enter soll die Farbe übernehmen, nicht das Formular absenden
    addFarbe();
  } else if (e.key === "Escape") {
    closeFarbeInput();
  }
});

addFarbeBtn.addEventListener("click", openFarbeInput);
farbeAddConfirm.addEventListener("click", addFarbe);
farbeAddCancel.addEventListener("click", closeFarbeInput);

// ---------- Bildsprache ----------

vertiefungForm.querySelectorAll('input[name="bildsprache"]').forEach((box) => {
  box.addEventListener("change", () => saveProfileField("bildsprache", checkedValues("bildsprache")));
});

// ---------- Buttons «Überspringen» und «Profil abschliessen» ----------

const skipBtn = document.getElementById("skipBtn");
const finishBtn = document.getElementById("finishBtn");

/**
 * Schliesst die Vertiefung ab (Status «abgeschlossen») und geht zum Dashboard.
 * felder: was nochmals mitgeschickt wird. Alles andere ist beim Wählen schon gespeichert.
 */
async function finishVertiefung(felder) {
  skipBtn.disabled = true;
  finishBtn.disabled = true;
  try {
    const result = await finishProfileStep(felder, "vertiefung");
    if (result.ok) {
      window.location.href = "/dashboard.html";
      return;
    }
    const message = (result.data && result.data.message) || "Bitte versuch es nochmals.";
    setSaveStatus(`Nicht abgeschlossen: ${message}`, true);
  } catch (err) {
    console.error("Abschliessen fehlgeschlagen:", err);
    setSaveStatus("Nicht abgeschlossen: Keine Verbindung. Deine Eingaben bleiben stehen.", true);
  } finally {
    skipBtn.disabled = false;
    finishBtn.disabled = false;
  }
}

// Die Wortfelder speichern erst beim Verlassen (change). Damit sicher nichts verloren geht,
// gehen sie beim Abschliessen nochmals mit.
finishBtn.addEventListener("click", () => {
  const felder = {};
  WORD_FIELDS.forEach((key) => (felder[key] = splitWords(document.getElementById(key).value)));
  finishVertiefung(felder);
});

// Überspringen: nichts mitschicken, nur den Status setzen (sonst käme man bei jedem Login wieder auf S05)
skipBtn.addEventListener("click", () => finishVertiefung({}));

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

  farben = Array.isArray(felder.farbe) ? felder.farbe.slice(0, MAX_FARBEN) : [];
  renderFarben();

  const bildsprache = felder.bildsprache || [];
  vertiefungForm.querySelectorAll('input[name="bildsprache"]').forEach((box) => {
    box.checked = bildsprache.includes(box.value);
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

    // Link mit Anker (z. B. /vertiefung.html#farben aus dem Brand-Check): Der Browser ist schon beim
    // Laden dorthin gesprungen, aber die Duelle oben kamen erst jetzt dazu. Darum nochmals hinspringen.
    const target = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;
    if (target) target.scrollIntoView();
    // Erst jetzt freigeben: Vorher würde «Profil abschliessen» leere Wortfelder senden
    skipBtn.disabled = false;
    finishBtn.disabled = false;
  } catch (err) {
    console.error("Profil laden fehlgeschlagen:", err);
    document.getElementById("loadError").hidden = false;
  }
}

loadVertiefung();

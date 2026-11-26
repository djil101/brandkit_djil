// onboarding.js: Onboarding Schnellstart (S04).
// Der Login-Schutz kommt von auth.js (leitet ohne Login auf /login.html um).
// Ablauf: Profil laden und Formular füllen → jedes Feld beim Verlassen automatisch speichern (Entwurf)
// → «Zum Dashboard» oder «Marke vertiefen» prüft die Pflichtfelder und schliesst den Schnellstart ab.

const TEXT_FIELDS = ["markenname", "branche", "angebot", "zielgruppe", "region"];
const MAX_WERTE = 3;

// Pflichtfelder mit der Meldung, die unter dem Feld erscheint
const REQUIRED = {
  markenname: { label: "Markenname", error: "Gib den Namen deiner Marke ein." },
  branche: { label: "Branche", error: "Gib deine Branche ein." },
  angebot: { label: "Angebot", error: "Beschreibe dein Angebot in einem Satz." },
  ansprache: { label: "Ansprache", error: "Wähle, ob du deine Kund:innen duzt oder siezt." },
};

const form = document.getElementById("profileForm");
const formError = document.getElementById("formError");
const formErrorTitle = document.getElementById("formErrorTitle");
const formErrorText = document.getElementById("formErrorText");
const saveStatus = document.getElementById("saveStatus");
const finishBtn = document.getElementById("finishBtn");
const deepenBtn = document.getElementById("deepenBtn");
const wertList = document.getElementById("wertList");
const addWertBtn = document.getElementById("addWertBtn");
const wertInputWrap = document.getElementById("wertInputWrap");
const wertInput = document.getElementById("wertInput");

let werte = []; // aktuelle Werte, gleiche Reihenfolge wie im Profil

// ---------- Meldungen ----------

function showFormError(title, text) {
  formErrorTitle.textContent = title;
  formErrorText.textContent = text;
  formError.hidden = false;
  formError.scrollIntoView({ block: "center" });
}

/** Statuszeile bei den Buttons (aria-live): «Gespeichert» in Grün oder eine Fehlermeldung in Rot. */
function setStatus(text, isError = false) {
  saveStatus.textContent = text;
  saveStatus.classList.toggle("is-error", isError);
}

/** Meldung unter einem Pflichtfeld setzen (text) oder entfernen (null). */
function setFieldError(key, text) {
  const errorEl = document.getElementById(`${key}-error`);
  errorEl.textContent = text || "";
  errorEl.hidden = !text;
  // aria-invalid: Screenreader sagen «ungültig», CSS färbt den Rahmen rot
  const targets = key === "ansprache" ? form.querySelectorAll('input[name="ansprache"]') : [document.getElementById(key)];
  targets.forEach((el) => (text ? el.setAttribute("aria-invalid", "true") : el.removeAttribute("aria-invalid")));
}

// ---------- Mit der API reden ----------

/** Sendet Felder an profile-save.php. Gibt { ok, status, data } zurück, wirft nur bei Netzwerkfehlern. */
async function postProfile(body) {
  const response = await fetch("/api/profile-save.php", {
    method: "POST",
    credentials: "include",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });
  if (response.status === 401) {
    window.location.href = "/login.html";
  }
  const data = await response.json().catch(() => null);
  return { ok: response.ok && data && data.status === "success", status: response.status, data };
}

// Warteschlange: Speichervorgänge laufen nacheinander, nie gleichzeitig. Sonst könnte eine ältere
// Anfrage (z. B. Werte mit 2 Einträgen) nach einer neueren ankommen und sie überschreiben.
let saveQueue = Promise.resolve();

/** Speichert ein einzelnes Feld automatisch. Die Eingabe bleibt in jedem Fall im Feld stehen. */
function saveField(key, value) {
  saveQueue = saveQueue.then(async () => {
    setStatus("Speichert …");
    try {
      const result = await postProfile({ felder: { [key]: value } });
      if (result.ok) {
        setStatus("Gespeichert");
      } else {
        const message = (result.data && result.data.message) || "Bitte versuch es nochmals.";
        setStatus(`Nicht gespeichert: ${message}`, true);
      }
    } catch (err) {
      console.error("Speichern fehlgeschlagen:", err);
      setStatus("Nicht gespeichert: Keine Verbindung. Deine Eingabe bleibt stehen.", true);
    }
  });
  return saveQueue;
}

// ---------- Formular füllen und auslesen ----------

function fillForm(felder) {
  TEXT_FIELDS.forEach((key) => {
    document.getElementById(key).value = felder[key] || "";
  });
  form.querySelectorAll('input[name="ansprache"]').forEach((radio) => {
    radio.checked = radio.value === felder.ansprache;
  });
  werte = Array.isArray(felder.wert) ? felder.wert.slice(0, MAX_WERTE) : [];
  renderWerte();
}

function getAnsprache() {
  const checked = form.querySelector('input[name="ansprache"]:checked');
  return checked ? checked.value : "";
}

/** Alle S04-Felder, z. B. für den Abschluss. */
function collectFields() {
  const felder = {};
  TEXT_FIELDS.forEach((key) => {
    felder[key] = document.getElementById(key).value.trim();
  });
  felder.ansprache = getAnsprache();
  felder.wert = werte;
  return felder;
}

// ---------- Werte als Chips ----------

function renderWerte() {
  const items = werte.map((wert, index) => {
    const li = document.createElement("li");
    li.className = "ob-value-chip";
    const text = document.createElement("span");
    text.textContent = wert;
    const removeBtn = document.createElement("button");
    removeBtn.type = "button";
    removeBtn.className = "ob-value-remove";
    removeBtn.textContent = "×";
    removeBtn.setAttribute("aria-label", `${wert} entfernen`);
    removeBtn.addEventListener("click", () => removeWert(index));
    li.append(text, removeBtn);
    return li;
  });
  wertList.replaceChildren(...items);

  // Bei 3 Werten gibt es keinen «+ Wert hinzufügen» mehr
  const full = werte.length >= MAX_WERTE;
  addWertBtn.hidden = full || !wertInputWrap.hidden;
  if (full) wertInputWrap.hidden = true;
}

function openWertInput() {
  addWertBtn.hidden = true;
  wertInputWrap.hidden = false;
  wertInput.value = "";
  wertInput.focus();
}

function closeWertInput() {
  wertInputWrap.hidden = true;
  addWertBtn.hidden = werte.length >= MAX_WERTE;
}

/**
 * Übernimmt den Text aus dem kleinen Eingabefeld als neuen Wert.
 * fromBlur = true: Die Person hat das Feld verlassen. Dann den Fokus nicht zurückholen,
 * sonst käme man mit Tab nie aus dem Feld heraus.
 */
function addWert(fromBlur = false) {
  const wert = wertInput.value.trim();
  if (wert === "") {
    closeWertInput();
    return;
  }
  // Doppelte Werte (ohne Gross-/Kleinschreibung) nicht nochmals aufnehmen
  if (werte.some((w) => w.toLowerCase() === wert.toLowerCase())) {
    setStatus(`«${wert}» ist schon in deinen Werten.`, true);
    if (fromBlur) closeWertInput();
    else wertInput.select();
    return;
  }
  werte.push(wert);
  wertInput.value = "";
  renderWerte();
  saveField("wert", werte);

  if (fromBlur) {
    closeWertInput();
  } else if (werte.length < MAX_WERTE) {
    wertInput.focus(); // gleich den nächsten Wert eingeben
  } else {
    wertList.querySelector("li:last-child .ob-value-remove").focus();
  }
}

function removeWert(index) {
  werte.splice(index, 1);
  closeWertInput();
  renderWerte();
  saveField("wert", werte);
  addWertBtn.focus(); // der Entfernen-Button ist weg, Fokus auf «+ Wert hinzufügen»
}

addWertBtn.addEventListener("click", openWertInput);
wertInput.addEventListener("keydown", (e) => {
  if (e.key === "Enter") {
    e.preventDefault(); // Enter soll den Wert übernehmen, nicht das ganze Formular absenden
    addWert();
  } else if (e.key === "Escape") {
    closeWertInput();
    addWertBtn.focus();
  }
});
// Feld verlassen: Text übernehmen (wie bei den anderen Feldern)
wertInput.addEventListener("blur", () => {
  if (!wertInputWrap.hidden) addWert(true);
});

// ---------- Automatisch speichern ----------

// change feuert, wenn man ein Textfeld verlässt und der Text anders ist als vorher
TEXT_FIELDS.forEach((key) => {
  const input = document.getElementById(key);
  input.addEventListener("change", () => {
    const value = input.value.trim();
    if (REQUIRED[key] && value !== "") setFieldError(key, null);
    saveField(key, value);
  });
});

// Radio-Buttons: change feuert sofort beim Anklicken
form.querySelectorAll('input[name="ansprache"]').forEach((radio) => {
  radio.addEventListener("change", () => {
    setFieldError("ansprache", null);
    saveField("ansprache", radio.value);
  });
});

// ---------- Abschliessen: «Zum Dashboard» und «Marke vertiefen» ----------

/** Prüft die Pflichtfelder im Browser. Gibt die fehlenden field_keys zurück. */
function checkRequired(felder) {
  const missing = Object.keys(REQUIRED).filter((key) => !felder[key]);
  Object.keys(REQUIRED).forEach((key) => setFieldError(key, missing.includes(key) ? REQUIRED[key].error : null));
  return missing;
}

function showMissing(missing) {
  const labels = missing.map((key) => REQUIRED[key].label).join(", ");
  showFormError("Es fehlen noch Pflichtangaben", `Bitte ergänze: ${labels}.`);
  // Fokus aufs erste fehlende Feld (bei der Ansprache auf den ersten Radio-Button)
  const first = missing[0] === "ansprache" ? form.querySelector('input[name="ansprache"]') : document.getElementById(missing[0]);
  first.focus();
}

/** Speichert alle Felder, schliesst den Schnellstart ab und geht zu «target». */
async function finish(target) {
  formError.hidden = true;
  const felder = collectFields();

  const missing = checkRequired(felder);
  if (missing.length > 0) {
    showMissing(missing);
    return;
  }

  finishBtn.disabled = true;
  deepenBtn.disabled = true;
  try {
    await saveQueue; // laufende automatische Speichervorgänge zuerst fertig werden lassen
    setStatus("Speichert …");
    // Alle Felder nochmals mitsenden: falls ein change-Ereignis noch nicht kam (z. B. Enter im Feld)
    const result = await postProfile({ felder, abschliessen: "schnellstart" });

    if (result.ok) {
      setStatus("Gespeichert");
      window.location.href = target;
      return;
    }
    const data = result.data || {};
    if (Array.isArray(data.fehlende_pflichtfelder) && data.fehlende_pflichtfelder.length > 0) {
      const serverMissing = data.fehlende_pflichtfelder.filter((key) => REQUIRED[key]);
      serverMissing.forEach((key) => setFieldError(key, REQUIRED[key].error));
      showMissing(serverMissing);
    } else {
      showFormError("Speichern hat nicht geklappt", data.message || "Bitte versuch es nochmals.");
    }
    setStatus("");
  } catch (err) {
    console.error("Abschliessen fehlgeschlagen:", err);
    showFormError("Keine Verbindung", "Prüfe dein Internet und versuch es nochmals. Deine Eingaben bleiben stehen.");
    setStatus("");
  } finally {
    finishBtn.disabled = false;
    deepenBtn.disabled = false;
  }
}

form.addEventListener("submit", (e) => {
  e.preventDefault();
  finish("/dashboard.html");
});
deepenBtn.addEventListener("click", () => finish("/vertiefung.html"));

// ---------- Start: Profil laden (Entwurf weiterführen) ----------

async function loadProfile() {
  try {
    const response = await fetch("/api/profile-get.php", { credentials: "include" });
    if (response.status === 401) {
      window.location.href = "/login.html";
      return;
    }
    const data = await response.json();
    if (data.status !== "success") throw new Error(data.message || `HTTP ${response.status}`);

    // profile ist null, wenn noch nichts gespeichert wurde: Formular bleibt leer
    if (data.profile) fillForm(data.profile.felder);
    else renderWerte();
    form.inert = false;
  } catch (err) {
    console.error("Profil laden fehlgeschlagen:", err);
    showFormError("Dein Profil konnte nicht geladen werden", "Lade die Seite neu. Wenn es wieder nicht klappt, versuch es später nochmals.");
  }
}

loadProfile();

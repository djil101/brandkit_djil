// brand-check.js: Brand-Check-Seite (S09 Eingabe, S10 Laden, Ergebnis, Fehler).
// Der Login-Schutz kommt von auth.js (leitet ohne Login auf /login.html um).
// Aufbau: Zustände · Eingabe (Bilder, Vorschau, Fehlermarkierung) · Senden, Laden, Fehler ·
// Ergebnis (Vorschau, Teil A, Teil B, Hinweise, Prompt) · Kopieren und Buttons.

const MAX_IMAGES = 10;
const MAX_BYTES = 10 * 1024 * 1024; // 10 MB pro Bild (vor dem Verkleinern)
const ALLOWED_TYPES = ["image/jpeg", "image/png"];
const HINT_ALLOWED = "Lade JPG oder PNG bis 10 MB hoch.";

// ---------- Zustände ----------

const states = {
  profil: document.getElementById("stateProfil"),
  eingabe: document.getElementById("stateEingabe"),
  laden: document.getElementById("stateLaden"),
  ergebnis: document.getElementById("stateErgebnis"),
  fehler: document.getElementById("stateFehler"),
};

/** Zeigt genau einen der vier Blöcke an und setzt den Fokus auf dessen Titel. */
function showState(name) {
  for (const key in states) states[key].hidden = key !== name;
  window.scrollTo(0, 0);
  // h1 hat tabindex="-1": Tastatur und Screenreader landen so oben im neuen Zustand
  states[name].querySelector("h1").focus();
}

// ---------- Eingabe: Elemente ----------

const form = document.getElementById("checkForm");
const dropzone = document.getElementById("dropzone");
const chooseBtn = document.getElementById("chooseBtn");
const fileInput = document.getElementById("fileInput");
const previewList = document.getElementById("previewList");
const captionInput = document.getElementById("caption");
const inputError = document.getElementById("inputError");
const inputErrorTitle = document.getElementById("inputErrorTitle");
const inputErrorText = document.getElementById("inputErrorText");
const tplThumb = document.getElementById("tplThumb");

// Eigene Liste der Bilder, weil man fileInput.files nicht bearbeiten (z. B. ein Bild entfernen) kann.
// Jeder Eintrag: { file, url, error }. url = Vorschau-Adresse (nur bei gültigen Bildern),
// error = null oder Fehlertext. Fehlerhafte Dateien werden nie gesendet.
let images = [];

// ---------- Eingabe: Fehlermeldung oben in der Karte ----------

/** Zeigt die Meldung mit Titel und einer oder mehreren Zeilen an. */
function showInputError(title, lines) {
  inputErrorTitle.textContent = title;
  // Jede Zeile als eigener <span> mit Zeilenumbruch dazwischen (kein innerHTML nötig)
  const parts = [];
  lines.forEach((line, i) => {
    if (i > 0) parts.push(document.createElement("br"));
    const span = document.createElement("span");
    span.textContent = line;
    parts.push(span);
  });
  inputErrorText.replaceChildren(...parts);
  inputError.hidden = false;
}

function hideInputError() {
  inputError.hidden = true;
}

/** Meldung und roter Rahmen der Dropzone passend zu den fehlerhaften Dateien in der Liste. */
function updateFileErrors() {
  const errors = images.filter((img) => img.error).map((img) => img.error);
  dropzone.classList.toggle("has-error", errors.length > 0);

  if (errors.length === 0) {
    hideInputError();
  } else if (errors.length === 1) {
    showInputError("Eine Datei konnte nicht hochgeladen werden", errors);
  } else {
    showInputError(`${errors.length} Dateien konnten nicht hochgeladen werden`, errors);
  }
}

// ---------- Eingabe: Dateien hinzufügen und entfernen ----------

/** Prüft eine Datei. Gibt den Fehlertext zurück oder null, wenn sie gültig ist. */
function checkFile(file, validCount) {
  if (!ALLOWED_TYPES.includes(file.type)) {
    return `${file.name}: Dieses Format wird nicht unterstützt. ${HINT_ALLOWED}`;
  }
  if (file.size > MAX_BYTES) {
    return `${file.name}: Die Datei ist grösser als 10 MB. ${HINT_ALLOWED}`;
  }
  if (validCount >= MAX_IMAGES) {
    return `${file.name}: Du kannst höchstens ${MAX_IMAGES} Bilder hochladen.`;
  }
  return null;
}

/** Hängt neue Dateien an die Liste an (aus «Datei auswählen» oder per Drag & Drop). */
function addFiles(fileList) {
  for (const file of fileList) {
    const validCount = images.filter((img) => !img.error).length;
    const error = checkFile(file, validCount);
    // Die Vorschau-Adresse zeigt auf die Datei im Browser, es wird nichts hochgeladen
    const url = error ? null : URL.createObjectURL(file);
    images.push({ file, url, error });
  }
  // Feld leeren, damit dieselbe Datei nochmals gewählt werden kann (sonst kein change-Ereignis)
  fileInput.value = "";
  renderPreview();
  updateFileErrors();
}

/** Entfernt ein Bild aus der Liste und gibt seine Vorschau-Adresse frei. */
function removeImage(index) {
  const [removed] = images.splice(index, 1);
  if (removed.url) URL.revokeObjectURL(removed.url);
  renderPreview();
  updateFileErrors();
  // Der Entfernen-Button ist weg, der Fokus springt zurück auf «Datei auswählen»
  chooseBtn.focus();
}

/** Zeichnet die Kacheln neu: gültig = Vorschaubild, fehlerhaft = rote Kachel mit «!» und Dateiname. */
function renderPreview() {
  const items = images.map((img, index) => {
    const li = tplThumb.content.firstElementChild.cloneNode(true);
    const imgEl = li.querySelector("img");
    const mark = li.querySelector(".bc-thumb-mark");
    const name = li.querySelector(".bc-thumb-name");
    const removeBtn = li.querySelector(".bc-thumb-remove");

    if (img.error) {
      li.classList.add("bc-thumb-error");
      imgEl.remove();
      mark.hidden = false;
      name.hidden = false;
      name.textContent = img.file.name;
      removeBtn.setAttribute("aria-label", `${img.file.name} entfernen`);
    } else {
      imgEl.src = img.url;
      removeBtn.setAttribute("aria-label", `Bild ${index + 1} entfernen`);
    }

    removeBtn.addEventListener("click", () => removeImage(index));
    return li;
  });

  // replaceChildren leert die Liste und setzt die neuen Kacheln ein
  previewList.replaceChildren(...items);
}

// ---------- Eingabe: Ereignisse ----------

// Der sichtbare Button öffnet den Dateidialog des versteckten Datei-Felds
chooseBtn.addEventListener("click", () => fileInput.click());
fileInput.addEventListener("change", () => addFiles(fileInput.files));

// Drag & Drop: preventDefault verhindert, dass der Browser das Bild einfach öffnet
dropzone.addEventListener("dragover", (e) => {
  e.preventDefault();
  dropzone.classList.add("is-dragover");
});
dropzone.addEventListener("dragleave", (e) => {
  // dragleave kommt auch beim Wechsel auf ein Kind-Element; nur entfernen, wenn man wirklich rausgeht
  if (!dropzone.contains(e.relatedTarget)) dropzone.classList.remove("is-dragover");
});
dropzone.addEventListener("drop", (e) => {
  e.preventDefault();
  dropzone.classList.remove("is-dragover");
  addFiles(e.dataTransfer.files);
});

// «Post prüfen»: Eingaben prüfen. Bei einem Fehler bleibt man auf der Eingabe.
form.addEventListener("submit", (e) => {
  e.preventDefault();

  const validImages = images.filter((img) => !img.error);
  const caption = captionInput.value.trim();

  if (images.some((img) => img.error)) {
    showInputError("Bitte prüfe deine Bilder", ["Entferne zuerst die markierte Datei."]);
  } else if (validImages.length === 0) {
    showInputError("Es fehlt noch ein Bild", ["Lade mindestens ein Bild hoch. " + HINT_ALLOWED]);
  } else if (caption === "") {
    showInputError("Es fehlt noch die Caption", ["Füge die Caption deines Posts ein."]);
  } else {
    hideInputError();
    runCheck();
    return;
  }
  // Meldung in den sichtbaren Bereich holen, damit man sie auch auf dem Handy sieht
  inputError.scrollIntoView({ block: "center" });
});

// ---------- Senden, Laden, Fehler ----------

const checkBtn = document.getElementById("checkBtn");
const errorMessage = document.getElementById("errorMessage");
const FALLBACK_ERROR = "Etwas ist schiefgelaufen. Bitte versuch es nochmals.";

// Verhindert, dass derselbe Post zweimal gleichzeitig geprüft (und bezahlt) wird
let isChecking = false;

// Die gültigen Bilder, die zuletzt gesendet wurden (für Meta-Zeile und Post-Vorschau)
let checkedImages = [];

/** Wechselt in den Fehlerzustand. Bilder und Caption bleiben in der Eingabe erhalten. */
function showCheckError(message) {
  errorMessage.textContent = message || FALLBACK_ERROR;
  showState("fehler");
}

/**
 * Verkleinert die gültigen Bilder, sendet sie mit der Caption an die API und wertet die Antwort aus.
 * Wird von «Post prüfen» und «Erneut versuchen» aufgerufen, immer mit den aktuellen Eingaben.
 */
async function runCheck() {
  if (isChecking) return;
  isChecking = true;
  checkBtn.disabled = true;
  showState("laden");

  try {
    // Gleiche Schleife wie auf der Testseite: verkleinern, dann als bild-1.jpg, bild-2.jpg … anhängen
    const formData = new FormData();
    formData.append("caption", captionInput.value.trim());
    const validImages = images.filter((img) => !img.error);
    // Merken, welche Bilder geprüft wurden: genau diese zeigt das Ergebnis in der Vorschau
    checkedImages = validImages;
    for (let i = 0; i < validImages.length; i++) {
      const blob = await resizeImage(validImages[i].file);
      formData.append("bilder[]", blob, `bild-${i + 1}.jpg`);
    }

    // Kein Content-Type setzen: Bei FormData setzt der Browser ihn selbst (inkl. Trennzeichen)
    const response = await fetch("/api/brand-check.php", {
      method: "POST",
      credentials: "include",
      body: formData,
    });

    if (response.status === 401) {
      window.location.href = "/login.html";
      return;
    }

    // Antwort als JSON lesen. Scheitert das (z. B. PHP-Fehlerseite), ist data null.
    const data = await response.json().catch(() => null);

    if (data && data.status === "success") {
      // Nur auf der Testversion vorhanden (BRAND_CHECK_DEBUG), hilft beim Stabilitätstest
      if (data.debug) console.log("Brand-Check debug:", data.debug);
      renderResult(data.result);
      showState("ergebnis");
    } else if (response.status === 409) {
      // Profil fehlt oder Schnellstart nicht abgeschlossen (z. B. in einem anderen Tab geändert)
      await checkProfile();
    } else if (response.status === 400 || response.status === 413) {
      // Eingabe ungültig (Flow-Regel): zurück zur Eingabe, Meldung oben in der Karte
      showState("eingabe");
      showInputError("Bitte prüfe deine Eingaben", [(data && data.message) || FALLBACK_ERROR]);
    } else {
      // KI nicht erreichbar, ungültige Antwort oder Serverfehler (500, 502, 503)
      if (data && data.detail) console.error("Brand-Check detail:", data.detail);
      showCheckError(data && data.message);
    }
  } catch (err) {
    // Netzwerkfehler (z. B. offline) oder ein Bild liess sich nicht verkleinern
    console.error("Brand-Check Fehler:", err);
    showCheckError("Die Verbindung hat nicht geklappt. Prüfe dein Internet und versuch es nochmals.");
  } finally {
    isChecking = false;
    checkBtn.disabled = false;
  }
}

// «Zurück zur Eingabe»: nichts wird geleert, Bilder und Caption stehen noch da
document.getElementById("backBtn").addEventListener("click", () => showState("eingabe"));

// «Erneut versuchen»: dieselben Eingaben nochmals senden
document.getElementById("retryBtn").addEventListener("click", () => runCheck());

// ---------- Ergebnis ----------

// Feste Texte im Browser, nicht von der KI
const CRITERIA = {
  A1: "Ansprache & Hausregeln",
  A2: "Tonalität",
  A3: "Wortwahl",
  A4: "Werte",
  A5: "Farben",
  A6: "Bildsprache",
  B1: "Verständlichkeit",
  B2: "Relevanz für deine Zielgruppe",
  B3: "Konkret statt behauptet",
  B4: "Glaubwürdigkeit",
};
// Wo man die Angabe für ein Kriterium ergänzt, wenn es «nicht beurteilbar» ist.
// A1 fehlt: dank Ansprache (Pflichtfeld) immer beurteilbar. Teil B kennt kein «nicht beurteilbar».
const PROFILE_LINKS = {
  A2: "/vertiefung.html#satz-duelle", // Satz-Duelle und gleich darunter die Tonalität
  A3: "/vertiefung.html#wortwahl",
  A4: "/onboarding.html#werte",
  A5: "/vertiefung.html#farben",
  A6: "/vertiefung.html#bildsprache",
};

/** Link zum ersten Kriterium der Liste, das einen Bereich im Profil hat. Sonst die Vertiefung. */
function profileLinkFor(codes) {
  const code = codes.find((c) => PROFILE_LINKS[c]);
  return code ? PROFILE_LINKS[code] : "/vertiefung.html";
}

const VERDICTS = {
  gruen: "Passt",
  gelb: "Teilweise",
  rot: "Passt nicht",
  nicht_beurteilbar: "Nicht beurteilbar",
};

const tplMarke = document.getElementById("tplMarke");
const tplText = document.getElementById("tplText");
const postImage = document.getElementById("postImage");
const postNav = document.getElementById("postNav");
const postCounter = document.getElementById("postCounter");
const promptText = document.getElementById("promptText");
const improveBtn = document.getElementById("improveBtn");

// Welches Bild in der Post-Vorschau gerade angezeigt wird (0 = erstes)
let currentImage = 0;

/** Titel einer Zeile: Teil A mit Nummer («A3 Wortwahl»), Teil B nur mit Namen (Teil B zeigt keine Codes). */
function criterionTitle(code) {
  const name = CRITERIA[code] || code;
  return code.startsWith("A") ? `${code} ${name}` : name;
}

/** Klont die erste Zeile (<li>) aus einer <template>. */
function cloneRow(template) {
  return template.content.firstElementChild.cloneNode(true);
}

/** Setzt alle Teile des Ergebnisses ein. Jede Liste wird vorher geleert (replaceChildren). */
function renderResult(result) {
  renderMeta();
  currentImage = 0;
  showImage();
  document.getElementById("postCaption").textContent = captionInput.value.trim();
  renderSummary(result.marke || []);
  renderMarke(result.marke || []);
  renderQualitaet(result.qualitaet || []);
  renderHinweise(result.hinweise || []);
  renderBeobachtungen(result.weitere_beobachtungen || []);
  renderPrompt(result.verbesserter_prompt || "");

  // «Profil erweitern»: zum ersten nicht beurteilbaren Kriterium, sonst zur Vertiefung
  const notAssessable = (result.marke || []).filter((item) => item.urteil === "nicht_beurteilbar").map((item) => item.kriterium);
  document.getElementById("profilErweiternLink").href = profileLinkFor(notAssessable);
}

/** «Instagram · Einzelbild» oder «Instagram · Karussell · 3 Bilder». Gezählt werden nur geprüfte Bilder. */
function renderMeta() {
  const n = checkedImages.length;
  const text = n === 1 ? "Instagram · Einzelbild" : `Instagram · Karussell · ${n} Bilder`;
  document.getElementById("resultMeta").textContent = text;
}

/** Zeigt das aktuelle Bild der Post-Vorschau. Die Pfeile erscheinen nur bei mehreren Bildern. */
function showImage() {
  const n = checkedImages.length;
  postImage.src = checkedImages[currentImage].url;
  postImage.alt = `Bild ${currentImage + 1} deines Posts`;
  postImage.hidden = false;
  postNav.hidden = n < 2;
  postCounter.textContent = `Bild ${currentImage + 1} von ${n}`;
}

/** Blättert um «step» Bilder (−1 oder +1). Nach dem letzten Bild geht es wieder beim ersten los. */
function moveImage(step) {
  const n = checkedImages.length;
  // Rundlauf statt Sperren: Ein gesperrter Button würde den Tastatur-Fokus verlieren
  currentImage = (currentImage + step + n) % n;
  showImage();
}

/** Zählt die Urteile aus Teil A und wählt die passende Überschrift. */
function renderSummary(marke) {
  const count = { gruen: 0, gelb: 0, rot: 0, nicht_beurteilbar: 0 };
  marke.forEach((item) => {
    if (item.urteil in count) count[item.urteil]++;
  });

  let title = "Passt zu deiner Marke";
  if (count.rot > 0) title = "Passt in einzelnen Punkten nicht zu deiner Marke";
  else if (count.gelb > 0) title = "Passt grösstenteils zu deiner Marke";

  document.getElementById("summaryTitle").textContent = title;
  document.getElementById("countGruen").textContent = count.gruen;
  document.getElementById("countGelb").textContent = count.gelb;
  document.getElementById("countRot").textContent = count.rot;
  document.getElementById("countNa").textContent = count.nicht_beurteilbar;
}

/** Teil A: eine Zeile pro Kriterium mit Punkt UND Textlabel (nie nur Farbe). */
function renderMarke(marke) {
  const rows = marke.map((item) => {
    const li = cloneRow(tplMarke);
    // Die Farbe kommt über die Klasse, z. B. verdict-gelb (siehe style.css)
    li.classList.add(`verdict-${item.urteil}`);
    li.querySelector(".bc-row-title").textContent = criterionTitle(item.kriterium);
    li.querySelector(".bc-badge").textContent = VERDICTS[item.urteil] || item.urteil;
    li.querySelector(".bc-row-text").textContent = item.begruendung;

    // Beleg: natives <details>, per Tastatur aufklappbar. Ohne Beleg ganz entfernen.
    const beleg = (item.beleg || "").trim();
    if (beleg === "") {
      li.querySelector(".bc-beleg").remove();
    } else {
      li.querySelector(".bc-beleg-text").textContent = beleg;
    }

    // Nicht beurteilbar: Link direkt zum Bereich, in dem die Angabe fehlt
    if (item.urteil === "nicht_beurteilbar") {
      const link = li.querySelector(".bc-profile-link");
      link.href = profileLinkFor([item.kriterium]);
      link.hidden = false;
    }
    return li;
  });
  document.getElementById("markeList").replaceChildren(...rows);
}

/** Teil B: nur Kriterium und Begründung. Das Urteil wird bewusst nicht angezeigt (zweite Meinung). */
function renderQualitaet(qualitaet) {
  const rows = qualitaet.map((item) => {
    const li = cloneRow(tplText);
    li.querySelector(".bc-row-title").textContent = criterionTitle(item.kriterium);
    li.querySelector(".bc-row-text").textContent = item.begruendung;
    return li;
  });
  document.getElementById("qualitaetList").replaceChildren(...rows);
}

/** Nächste Schritte: pro Hinweis Kriterium und Text. Keine Hinweise = Karte ausblenden. */
function renderHinweise(hinweise) {
  const rows = hinweise.map((item) => {
    const li = cloneRow(tplText);
    li.querySelector(".bc-row-title").textContent = criterionTitle(item.kriterium);
    li.querySelector(".bc-row-text").textContent = item.text;
    return li;
  });
  document.getElementById("hinweiseList").replaceChildren(...rows);
  document.getElementById("hinweiseCard").hidden = rows.length === 0;
}

/** Weitere Beobachtungen als einfache Liste. Leer = Karte ausblenden. */
function renderBeobachtungen(beobachtungen) {
  const items = beobachtungen.map((text) => {
    const li = document.createElement("li");
    li.textContent = text;
    return li;
  });
  document.getElementById("beobachtungenList").replaceChildren(...items);
  document.getElementById("beobachtungenCard").hidden = items.length === 0;
}

/** Verbesserter Prompt. Ohne Prompt gibt es nichts zu kopieren: Karte und «Post verbessern» ausblenden. */
function renderPrompt(prompt) {
  promptText.textContent = prompt;
  const empty = prompt.trim() === "";
  document.getElementById("promptCard").hidden = empty;
  improveBtn.hidden = empty;
}

// ---------- Kopieren und Buttons ----------

const copyPromptStatus = document.getElementById("copyPromptStatus");
const improveStatus = document.getElementById("improveStatus");
let statusTimer = null;

/** Kopiert den Prompt und zeigt die Bestätigung 3 Sekunden lang im aria-live-Element an. */
async function copyPrompt(statusEl, successText) {
  // Nur eine Bestätigung gleichzeitig: alte Meldung und alten Timer entfernen
  clearTimeout(statusTimer);
  copyPromptStatus.textContent = "";
  improveStatus.textContent = "";

  try {
    await navigator.clipboard.writeText(promptText.textContent);
    statusEl.textContent = successText;
    statusEl.classList.remove("is-error");
  } catch (err) {
    console.error("Kopieren fehlgeschlagen:", err);
    statusEl.textContent = "Kopieren hat nicht geklappt. Markiere den Text und kopiere ihn selbst.";
    statusEl.classList.add("is-error");
  }
  statusTimer = setTimeout(() => (statusEl.textContent = ""), 3000);
}

/** «Neuen Post prüfen»: alles leeren und Vorschau-Adressen freigeben. */
function resetAll() {
  images.forEach((img) => img.url && URL.revokeObjectURL(img.url));
  images = [];
  checkedImages = [];
  captionInput.value = "";
  postImage.src = "";
  renderPreview();
  updateFileErrors();
  showState("eingabe");
}

document.getElementById("prevBtn").addEventListener("click", () => moveImage(-1));
document.getElementById("nextBtn").addEventListener("click", () => moveImage(1));
document.getElementById("copyPromptBtn").addEventListener("click", () => copyPrompt(copyPromptStatus, "Kopiert"));
improveBtn.addEventListener("click", () =>
  copyPrompt(improveStatus, "Kopiert, füge ihn in ChatGPT, Claude oder Gemini ein."),
);
document.getElementById("newCheckBtn").addEventListener("click", resetAll);

// ---------- Profil: Brand-Check nur mit abgeschlossenem Schnellstart ----------

/** Zeigt statt der Eingabe die Karte mit Link zu S04. */
function showProfileCard(title, text, linkText) {
  document.getElementById("profilTitle").textContent = title;
  document.getElementById("profilText").textContent = text;
  document.getElementById("profilLink").textContent = linkText;
  showState("profil");
}

/** «Tonalität, Farben und Bildsprache»: Liste mit «und» vor dem letzten Eintrag. */
function joinWithUnd(items) {
  if (items.length <= 1) return items.join("");
  return `${items.slice(0, -1).join(", ")} und ${items[items.length - 1]}`;
}

/** Hinweis «Profil unvollständig» oben in der Eingabe-Karte, wenn Kriterien nicht beurteilbar sind. */
function renderProfileHint(criteria) {
  const hint = document.getElementById("profilHinweis");
  if (criteria.length === 0) {
    hint.hidden = true;
    return;
  }
  const names = criteria.map((code) => CRITERIA[code] || code);
  document.getElementById("profilHinweisText").textContent =
    `Diese Kriterien kann die KI nicht beurteilen, weil Angaben fehlen: ${joinWithUnd(names)}.`;
  document.getElementById("profilHinweisLink").href = profileLinkFor(criteria);
  hint.hidden = false;
}

/** Lädt das Profil und zeigt danach die Eingabe oder die Karte «Profil fehlt». */
async function checkProfile() {
  let profile;
  try {
    const response = await fetch("/api/profile-get.php", { credentials: "include" });
    if (response.status === 401) {
      window.location.href = "/login.html";
      return;
    }
    const data = await response.json();
    if (data.status !== "success") throw new Error(data.message || `HTTP ${response.status}`);
    profile = data.profile;
  } catch (err) {
    // Profil nicht ladbar: Eingabe trotzdem zeigen. Der Server prüft das Profil beim Senden nochmals (409).
    console.error("Profil laden fehlgeschlagen:", err);
    showState("eingabe");
    return;
  }

  if (!profile) {
    showProfileCard(
      "Lege zuerst dein Markenprofil an",
      "Der Brand-Check vergleicht deinen Post mit deinem Markenprofil. Dafür braucht es zuerst die Angaben aus dem Schnellstart.",
      "Profil anlegen",
    );
  } else if (!profile.check_bereit) {
    showProfileCard(
      "Schliesse zuerst den Schnellstart ab",
      "Fülle die Pflichtfelder aus und schliesse den Schnellstart ab. Dein Entwurf ist gespeichert, du machst dort weiter, wo du aufgehört hast.",
      "Schnellstart fortsetzen",
    );
  } else {
    renderProfileHint(profile.nicht_beurteilbar || []);
    showState("eingabe");
  }
}

// ---------- Start ----------

renderPreview();
updateFileErrors();
checkProfile(); // zeigt danach die Eingabe oder die Karte «Profil fehlt»

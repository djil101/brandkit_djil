// profil-speichern.js: gemeinsamer Code fürs Markenprofil auf S04 (onboarding.js) und S05 (vertiefung.js).
// Laden, automatisch speichern mit Warteschlange, einen Onboarding-Schritt abschliessen.
// Muss vor dem Seitenskript geladen werden.
//
// Erwartet auf der Seite ein Element mit id="saveStatus" (aria-live) für «Gespeichert» und Fehler.
// Alle Namen beginnen mit «profile» bzw. «SaveStatus», damit sie nicht mit den Seitenskripten kollidieren.

/** Statuszeile (aria-live): «Gespeichert» in Grün oder eine Fehlermeldung in Rot (Klasse is-error). */
function setSaveStatus(text, isError = false) {
  const statusEl = document.getElementById("saveStatus");
  statusEl.textContent = text;
  statusEl.classList.toggle("is-error", isError);
}

/**
 * Lädt das eigene Profil von profile-get.php.
 * Gibt das Profil zurück, null (noch kein Profil) oder undefined (nicht eingeloggt, Weiterleitung läuft).
 * Wirft bei Netzwerk- oder Serverfehlern.
 */
async function fetchProfile() {
  const response = await fetch("/api/profile-get.php", { credentials: "include" });
  if (response.status === 401) {
    window.location.href = "/login.html";
    return undefined;
  }
  const data = await response.json();
  if (data.status !== "success") throw new Error(data.message || `HTTP ${response.status}`);
  return data.profile;
}

/** Sendet an profile-save.php. Gibt { ok, status, data } zurück, wirft nur bei Netzwerkfehlern. */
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
  return { ok: response.ok && data !== null && data.status === "success", status: response.status, data };
}

// Warteschlange: Speichervorgänge laufen nacheinander, nie gleichzeitig. Sonst könnte eine ältere
// Anfrage (z. B. Werte mit 2 Einträgen) nach einer neueren ankommen und sie überschreiben.
let profileSaveQueue = Promise.resolve();

/** Speichert ein einzelnes Feld automatisch. Die Eingabe bleibt in jedem Fall im Feld stehen. */
function saveProfileField(key, value) {
  profileSaveQueue = profileSaveQueue.then(async () => {
    setSaveStatus("Speichert …");
    try {
      const result = await postProfile({ felder: { [key]: value } });
      if (result.ok) {
        setSaveStatus("Gespeichert");
      } else {
        const message = (result.data && result.data.message) || "Bitte versuch es nochmals.";
        setSaveStatus(`Nicht gespeichert: ${message}`, true);
      }
    } catch (err) {
      console.error("Speichern fehlgeschlagen:", err);
      setSaveStatus("Nicht gespeichert: Keine Verbindung. Deine Eingabe bleibt stehen.", true);
    }
  });
  return profileSaveQueue;
}

/**
 * Schliesst einen Onboarding-Schritt ab ("schnellstart" oder "vertiefung").
 * Wartet zuerst, bis laufende automatische Speichervorgänge fertig sind, und sendet dann alle Felder
 * nochmals mit (falls ein change-Ereignis noch nicht kam, z. B. nach Enter im Feld).
 * Gibt { ok, status, data } zurück wie postProfile(), wirft nur bei Netzwerkfehlern.
 */
async function finishProfileStep(felder, step) {
  await profileSaveQueue;
  setSaveStatus("Speichert …");
  const result = await postProfile({ felder, abschliessen: step });
  setSaveStatus(result.ok ? "Gespeichert" : "");
  return result;
}

// ki-briefing.js: KI-Briefing (S08).
// Der Login-Schutz kommt von auth.js. Den Text setzt der Server aus einer Vorlage zusammen
// (api/briefing-get.php, ohne KI). Diese Datei zeigt ihn an, füllt die Übersicht
// «Daraus besteht dein Briefing» und kümmert sich um Kopieren und Herunterladen.

// Namen der Kriterien, die ohne Angaben «nicht beurteilbar» sind, und wo man die Angabe ergänzt.
// Gleiche Zuordnung wie PROFILE_LINKS in brand-check.js, dort bei Änderungen mitführen.
const MISSING_PARTS = {
  A2: { name: "Tonalität", link: "/vertiefung.html#satz-duelle" },
  A3: { name: "Wortwahl", link: "/vertiefung.html#wortwahl" },
  A4: { name: "Werte", link: "/onboarding.html#werte" },
  A5: { name: "Farben", link: "/vertiefung.html#farben" },
  A6: { name: "Bildsprache", link: "/vertiefung.html#bildsprache" },
};

const briefingText = document.getElementById("briefingText");
const copyStatus = document.getElementById("copyStatus");

let briefing = ""; // der Text, so wie er kopiert und heruntergeladen wird
let markenname = ""; // für den Dateinamen
let statusTimer;

// ---------- Kopieren und Herunterladen ----------

/** Kurze Rückmeldung neben den Buttons, verschwindet nach 3 Sekunden. */
function showStatus(text, isError = false) {
  clearTimeout(statusTimer);
  copyStatus.textContent = text;
  copyStatus.classList.toggle("is-error", isError);
  statusTimer = setTimeout(() => (copyStatus.textContent = ""), 3000);
}

document.getElementById("copyBtn").addEventListener("click", async () => {
  try {
    await navigator.clipboard.writeText(briefing);
    showStatus("Kopiert");
  } catch (err) {
    console.error("Kopieren fehlgeschlagen:", err);
    showStatus("Kopieren hat nicht geklappt. Markiere den Text und kopiere ihn selbst.", true);
  }
});

// Die Datei entsteht im Browser (Blob), der Server speichert nichts.
document.getElementById("downloadBtn").addEventListener("click", () => {
  const blob = new Blob([briefing], { type: "text/plain;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  // Zeichen, die in Dateinamen nicht erlaubt sind, durch «-» ersetzen
  link.download = `KI-Briefing ${markenname}`.trim().replace(/[\\/:*?"<>|]/g, "-") + ".txt";
  link.click();
  // Adresse erst etwas später freigeben, sonst bricht der Download in manchen Browsern ab
  setTimeout(() => URL.revokeObjectURL(url), 1000);
});

// ---------- Übersicht «Daraus besteht dein Briefing» ----------

/** «Farben und Bildsprache» bzw. «Werte, Farben und Bildsprache». */
function joinWithUnd(items) {
  if (items.length <= 1) return items.join("");
  return `${items.slice(0, -1).join(", ")} und ${items[items.length - 1]}`;
}

function chip(text) {
  const li = document.createElement("li");
  li.className = "kb-chip";
  li.textContent = text;
  return li;
}

function renderParts(profile) {
  const felder = profile.felder;

  // Chips: Ansprache, Tonalität, Anzahl Werte
  const chips = [chip(felder.ansprache)];
  (felder.tonalitaet || []).forEach((ton) => chips.push(chip(ton)));
  const werte = (felder.wert || []).length;
  if (werte > 0) chips.push(chip(werte === 1 ? "1 Wert" : `${werte} Werte`));
  document.getElementById("partChips").replaceChildren(...chips);

  // Farbkreise mit dem Hex-Code für Screenreader
  const farben = felder.farbe || [];
  const colorList = document.getElementById("partColors");
  colorList.replaceChildren(
    ...farben.map((farbe) => {
      const li = document.createElement("li");
      li.className = "ob-color-dot";
      li.style.backgroundColor = farbe; // vom Server als Hex-Code geprüft
      li.title = farbe;
      const label = document.createElement("span");
      label.className = "visually-hidden";
      label.textContent = farbe;
      li.append(label);
      return li;
    }),
  );
  colorList.hidden = farben.length === 0;

  // «Noch leer: Farben und Bildsprache. Ergänzen» mit Link zum ersten fehlenden Bereich
  const missing = (profile.nicht_beurteilbar || []).filter((code) => MISSING_PARTS[code]);
  const missingEl = document.getElementById("partMissing");
  if (missing.length > 0) {
    document.getElementById("partMissingText").textContent =
      `Noch leer: ${joinWithUnd(missing.map((code) => MISSING_PARTS[code].name))}.`;
    document.getElementById("partMissingLink").href = MISSING_PARTS[missing[0]].link;
  }
  missingEl.hidden = missing.length === 0;
}

// ---------- Start ----------

async function loadBriefing() {
  const loading = document.getElementById("loading");
  try {
    const response = await fetch("/api/briefing-get.php", { credentials: "include" });
    if (response.status === 401) {
      window.location.href = "/login.html";
      return;
    }
    const data = await response.json();

    // 409: kein Profil oder Schnellstart nicht abgeschlossen → Karte mit Link zu S04
    if (response.status === 409) {
      document.getElementById("profilTitle").textContent = data.message;
      document.getElementById("profilCard").hidden = false;
      loading.hidden = true;
      return;
    }
    if (data.status !== "success") throw new Error(data.message || `HTTP ${response.status}`);

    briefing = data.briefing;
    markenname = data.profile.felder.markenname || "";
    briefingText.textContent = briefing; // textContent: Profiltext wird nie als HTML gelesen
    renderParts(data.profile);
    document.getElementById("briefingContent").hidden = false;
  } catch (err) {
    console.error("Briefing laden fehlgeschlagen:", err);
    document.getElementById("loadError").hidden = false;
  }
  loading.hidden = true;
}

loadBriefing();

// brandcheck-test.js: Testseite für den Brand-Check.
// Der Login-Schutz kommt von auth.js (leitet ohne Login auf /login.html um).
// Ablauf: Eingaben prüfen → Bilder verkleinern → als FormData an /api/brand-check.php → JSON roh anzeigen.

const MAX_IMAGES = 10;
const MAX_BYTES = 10 * 1024 * 1024; // 10 MB pro Bild (vor dem Verkleinern)
const MAX_CAPTION = 2200;
const ALLOWED_TYPES = ["image/jpeg", "image/png"];
const MAX_SIDE = 1500; // längste Seite nach dem Verkleinern, in Pixeln
const JPEG_QUALITY = 0.85;

const form = document.getElementById("checkForm");
const fileInput = document.getElementById("bilder");
const captionInput = document.getElementById("caption");
const formError = document.getElementById("formError");
const checkBtn = document.getElementById("checkBtn");
const checkStatus = document.getElementById("checkStatus");
const checkResult = document.getElementById("checkResult");

/**
 * Prüft die Eingaben wie der Server. Gibt eine Fehlermeldung zurück oder null, wenn alles passt.
 * (Der Server prüft trotzdem nochmals, weil man dem Browser nie trauen darf.)
 */
function validateInput(files, caption) {
  if (files.length < 1) return "Bitte lade mindestens ein Bild hoch.";
  if (files.length > MAX_IMAGES) return `Du kannst höchstens ${MAX_IMAGES} Bilder hochladen.`;

  for (let i = 0; i < files.length; i++) {
    if (!ALLOWED_TYPES.includes(files[i].type)) return `Bild ${i + 1} ist kein JPG oder PNG.`;
    if (files[i].size > MAX_BYTES) return `Bild ${i + 1} ist zu gross (max. 10 MB).`;
  }

  if (caption === "") return "Bitte gib eine Caption ein.";
  if (caption.length > MAX_CAPTION) return `Die Caption ist länger als ${MAX_CAPTION} Zeichen.`;
  return null;
}

/**
 * Verkleinert ein Bild auf max. MAX_SIDE Pixel (lange Seite) und gibt es als JPEG-Blob zurück.
 * Kleinere Bilder werden nicht vergrössert, aber ebenfalls als JPEG gespeichert.
 */
async function resizeImage(file) {
  // createImageBitmap dekodiert das Bild und beachtet die Drehung aus den Kamera-Daten (EXIF)
  const bitmap = await createImageBitmap(file);
  const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
  const width = Math.round(bitmap.width * scale);
  const height = Math.round(bitmap.height * scale);

  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");

  // Zuerst weiss füllen: JPEG kennt keine Transparenz. Ohne diesen Schritt würden
  // transparente PNG-Bereiche schwarz und die KI sähe falsche Farben (A5).
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(0, 0, width, height);
  ctx.drawImage(bitmap, 0, 0, width, height);
  bitmap.close(); // Speicher sofort freigeben

  // toBlob arbeitet mit einem Callback, hier in ein Promise verpackt
  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (blob) => (blob ? resolve(blob) : reject(new Error("Bild konnte nicht verkleinert werden."))),
      "image/jpeg",
      JPEG_QUALITY,
    );
  });
}

function showError(message) {
  formError.textContent = message;
  formError.hidden = false;
}

function showResult(text) {
  // textContent statt innerHTML: Text aus der KI-Antwort wird nie als HTML ausgeführt
  checkResult.textContent = text;
  checkResult.hidden = false;
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();

  const files = Array.from(fileInput.files);
  const caption = captionInput.value.trim();

  formError.hidden = true;
  checkResult.hidden = true;

  const error = validateInput(files, caption);
  if (error) {
    showError(error);
    return;
  }

  // Button sperren, damit nicht zweimal geprüft (und bezahlt) wird.
  // Die Eingaben bleiben stehen, damit man nach einem Fehler direkt nochmals prüfen kann.
  checkBtn.disabled = true;

  try {
    checkStatus.textContent = "Bilder werden verkleinert …";
    const formData = new FormData();
    formData.append("caption", caption);
    for (let i = 0; i < files.length; i++) {
      const blob = await resizeImage(files[i]);
      formData.append("bilder[]", blob, `bild-${i + 1}.jpg`);
    }

    checkStatus.textContent = "Die KI prüft deinen Post. Das kann bis zu einer Minute dauern …";
    const start = Date.now();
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

    const seconds = ((Date.now() - start) / 1000).toFixed(1);
    const text = await response.text();

    // Wenn möglich schön formatiert anzeigen, sonst den Rohtext (z. B. eine PHP-Fehlerseite)
    try {
      showResult(JSON.stringify(JSON.parse(text), null, 2));
    } catch {
      showResult(text);
    }
    checkStatus.textContent = `HTTP ${response.status}, Antwort nach ${seconds} s`;
  } catch (err) {
    console.error("Brand-Check Fehler:", err);
    checkStatus.textContent = "";
    showError(err.message || "Etwas ist schiefgelaufen. Bitte versuch es nochmals.");
  } finally {
    checkBtn.disabled = false;
  }
});

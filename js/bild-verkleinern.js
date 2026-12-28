// bild-verkleinern.js: verkleinert Bilder im Browser vor dem Upload zum Brand-Check.
// Gebraucht von brand-check.js. Eigene Datei, weil die Aufgabe für sich steht (Canvas, JPEG).
// Muss vor brand-check.js geladen werden.

const MAX_SIDE = 1500; // längste Seite nach dem Verkleinern, in Pixeln
const JPEG_QUALITY = 0.85;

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

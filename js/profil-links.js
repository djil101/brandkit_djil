// profil-links.js: Wo man fehlende Profilangaben ergänzt. Gemeinsam für brand-check.js (S09/S10),
// ki-briefing.js (S08) und dashboard.js (S06). Muss vor dem Seitenskript geladen werden.
//
// Ein Kriterium ist «nicht beurteilbar», wenn ihm Angaben im Profil fehlen (Regel in brand_check.php,
// unrateable_criteria()). Die Seiten bekommen diese Kriterien als nicht_beurteilbar von der API.

// Kriterium → kurzer Name des Bereichs und Link zum Anker auf S04 oder S05.
// A1 fehlt: dank Ansprache (Pflichtfeld) immer beurteilbar. Teil B kennt kein «nicht beurteilbar».
const PROFILE_PARTS = {
  A2: { name: "Tonalität", link: "/vertiefung.html#satz-duelle" }, // Satz-Duelle und gleich darunter die Tonalität
  A3: { name: "Wortwahl", link: "/vertiefung.html#wortwahl" },
  A4: { name: "Werte", link: "/onboarding.html#werte" },
  A5: { name: "Farben", link: "/vertiefung.html#farben" },
  A6: { name: "Bildsprache", link: "/vertiefung.html#bildsprache" },
};

/** Nur die Kriterien, die einen Bereich im Profil haben, z. B. ["A5", "A6"]. */
function profilePartCodes(codes) {
  return codes.filter((code) => PROFILE_PARTS[code]);
}

/** Link zum ersten Kriterium der Liste, das einen Bereich im Profil hat. Sonst die Vertiefung. */
function profileLinkFor(codes) {
  const code = codes.find((c) => PROFILE_PARTS[c]);
  return code ? PROFILE_PARTS[code].link : "/vertiefung.html";
}

/** «Farben und Bildsprache» bzw. «Werte, Farben und Bildsprache»: Liste mit «und» vor dem letzten Eintrag. */
function joinWithUnd(items) {
  if (items.length <= 1) return items.join("");
  return `${items.slice(0, -1).join(", ")} und ${items[items.length - 1]}`;
}

/** Namen der fehlenden Bereiche als Text, z. B. «Farben und Bildsprache». */
function profilePartNames(codes) {
  return joinWithUnd(profilePartCodes(codes).map((code) => PROFILE_PARTS[code].name));
}

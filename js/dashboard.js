// dashboard.js: Dashboard (S06). Ersetzt protected.js aus dem Boilerplate.
// Der Login-Schutz kommt von auth.js. Daten nur aus profile-get.php.
// Namen und Links der fehlenden Profilangaben kommen aus profil-links.js.

async function loadDashboard() {
  const loading = document.getElementById("loading");
  try {
    const response = await fetch("/api/profile-get.php", { credentials: "include" });
    if (response.status === 401) {
      window.location.href = "/login.html";
      return;
    }
    const data = await response.json();
    if (data.status !== "success") throw new Error(data.message || `HTTP ${response.status}`);
    const profile = data.profile;

    // Kein Profil oder Schnellstart nicht abgeschlossen: Karte mit Link zu S04
    if (!profile || !profile.check_bereit) {
      document.getElementById("profilTitle").textContent = profile
        ? "Schliesse zuerst den Schnellstart ab"
        : "Lege zuerst dein Markenprofil an";
      document.getElementById("profilLink").textContent = profile ? "Schnellstart fortsetzen" : "Profil anlegen";
      document.getElementById("profilCard").hidden = false;
      loading.hidden = true;
      return;
    }

    // Begrüssung mit dem Markennamen (es gibt keinen Personennamen). textContent: nie als HTML gelesen.
    document.getElementById("greeting").textContent = `Hallo ${profile.felder.markenname}`;

    // Profilhinweis und Status in der Karte «Markenprofil»
    const missing = profilePartCodes(profile.nicht_beurteilbar || []);
    const status = document.getElementById("profilStatus");
    if (missing.length > 0) {
      document.getElementById("profilHinweisNamen").textContent = profilePartNames(missing);
      document.getElementById("profilHinweisLink").href = profileLinkFor(missing);
      document.getElementById("profilHinweis").hidden = false;
      status.textContent = `Es fehlen: ${profilePartNames(missing)}`;
    } else {
      status.textContent = "Alle Angaben für den Brand-Check sind da.";
    }

    document.getElementById("dashboardContent").hidden = false;
  } catch (err) {
    console.error("Profil laden fehlgeschlagen:", err);
    document.getElementById("loadError").hidden = false;
  }
  loading.hidden = true;
}

loadDashboard();

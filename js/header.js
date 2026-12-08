// header.js: setzt die Kopfzeile in <header id="site-header"> ein.
// data-variant="app" = eingeloggte Seiten, data-variant="public" = ausgeloggte Seiten.
// Muss vor logout.js geladen werden, weil logout.js den Button #logoutBtn braucht.

const siteHeader = document.getElementById("site-header");

const appNav = `
  <div class="container">
    <a class="logo" href="/dashboard.html">brandkit</a>
    <nav class="site-nav" aria-label="Hauptnavigation">
      <ul>
        <li><a href="/dashboard.html">Dashboard</a></li>
        <!-- Keine eigene Profilseite (S07): Bearbeiten auf S04 und S05 -->
        <li><a href="/onboarding.html">Markenprofil</a></li>
        <li><a href="/ki-briefing.html">KI-Briefing</a></li>
        <li><a href="/brand-check.html">Brand-Check</a></li>
        <li><button type="button" id="logoutBtn" class="btn btn-secondary">Abmelden</button></li>
      </ul>
    </nav>
  </div>
`;

const publicNav = `
  <div class="container">
    <a class="logo" href="/">brandkit</a>
    <nav class="site-nav" aria-label="Hauptnavigation">
      <ul>
        <li><a href="/login.html">Anmelden</a></li>
        <li><a href="/register.html">Registrieren</a></li>
      </ul>
    </nav>
  </div>
`;

siteHeader.className = "site-header";
siteHeader.innerHTML = siteHeader.dataset.variant === "app" ? appNav : publicNav;

// Aktuelle Seite markieren (für CSS-Hervorhebung und Screenreader)
siteHeader.querySelectorAll(".site-nav a").forEach((link) => {
  if (link.getAttribute("href") === window.location.pathname) {
    link.setAttribute("aria-current", "page");
  }
});

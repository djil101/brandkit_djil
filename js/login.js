// login.js
document.getElementById("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();

  try {
    const response = await fetch("/api/login.php", {
      method: "POST",
      // credentials: 'include', // uncomment if front-end & back-end are on different domains
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password }),
    });
    const result = await response.json();

    if (result.status === "success") {
      // login.php sagt, wohin es geht: ohne fertigen Schnellstart zu S04, sonst zum Dashboard.
      // Nur Pfade auf dieser Website erlauben (beginnt mit «/», aber nicht «//» = andere Domain).
      const weiter = result.weiter || "";
      const target = weiter.startsWith("/") && !weiter.startsWith("//") ? weiter : "/dashboard.html";
      window.location.href = target;
    } else {
      alert(result.message || "Anmeldung fehlgeschlagen.");
    }
  } catch (error) {
    console.error("Error:", error);
    alert("Etwas ist schiefgelaufen. Bitte versuch es nochmals.");
  }
});

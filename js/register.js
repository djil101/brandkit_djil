// register.js
document
  .getElementById("registerForm")
  .addEventListener("submit", async (e) => {
    e.preventDefault();

    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value.trim();

    try {
      const response = await fetch("/api/register.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ email, password }),
      });
      const result = await response.json();

      if (result.status === "success") {
        alert("Dein Konto ist erstellt. Du kannst dich jetzt anmelden.");
        window.location.href = "/login.html";
      } else {
        alert(result.message || "Registrierung fehlgeschlagen.");
      }
    } catch (error) {
      console.error("Error:", error);
      alert("Etwas ist schiefgelaufen. Bitte versuch es nochmals.");
    }
  });

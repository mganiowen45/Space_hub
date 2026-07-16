// Compatibility helpers for legacy static pages. The active application is PHP-backed.
function qs(name) {
  return new URLSearchParams(location.search).get(name);
}

function fmtTZS(value) {
  return "Tsh " + Number(value || 0).toLocaleString();
}

function mountChrome() {}

function requireAuth() {
  location.href = "login.php";
  return null;
}


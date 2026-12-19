import { auth, onAuthStateChanged, signOut, e } from "../firebase-config.js";

export function requireAuth(onAuthenticated) {
  onAuthStateChanged(auth, (user) => {
    if (!user) {
      window.location.replace("/login.html");
      return;
    }
    onAuthenticated(user);
  });
}

export function renderPortalHeader(containerId, user, activeLabel = "") {
  const el = document.getElementById(containerId);
  if (!el) return;
  const name = user.displayName || user.email?.split("@")[0] || "Student";
  const initial = name.charAt(0).toUpperCase();

  el.innerHTML = `
    <header class="portal-header">
      <a href="/app.html" class="portal-brand">
        <span class="brand-icon"><i class="fa-solid fa-calculator"></i></span>
        <span>Cloud-Tally</span>
        <span class="brand-tag">NTA Mock Portal</span>
      </a>
      <div class="header-user">
        ${activeLabel ? `<a href="/app.html" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>` : ""}
        <div class="avatar-circle" title="${e(name)}">${e(initial)}</div>
        <div class="user-info-text">
          <div class="user-info-name">${e(name)}</div>
          <div class="user-info-sub">${e(user.email || "")}</div>
        </div>
        <button id="headerLogoutBtn" class="btn btn-outline btn-sm" title="Logout">
          <i class="fa-solid fa-right-from-bracket"></i> Logout
        </button>
      </div>
    </header>
  `;

  document.getElementById("headerLogoutBtn").onclick = async () => {
    await signOut(auth);
    window.location.replace("/login.html");
  };
}

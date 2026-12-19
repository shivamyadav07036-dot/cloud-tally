import { e } from "../firebase-config.js";
import { requireAuth, renderPortalHeader } from "../services/auth-guard.js";
import { getAttemptById } from "../services/attempts-service.js";

function formatDuration(sec) {
  const m = Math.floor(sec / 60);
  const s = Math.floor(sec % 60);
  return `${m}m ${s}s`;
}

requireAuth(async (user) => {
  renderPortalHeader("portalHeader", user, "Dashboard");
  const root = document.getElementById("resultRoot");
  const attemptId = new URLSearchParams(window.location.search).get("attemptId");

  if (!attemptId) {
    root.innerHTML = `<div class="error-box">Missing attempt ID. <a href="/app.html">Back to Dashboard</a></div>`;
    return;
  }

  try {
    const attempt = await getAttemptById(user.uid, attemptId);
    if (!attempt) throw new Error("Result not found.");
    if (attempt.status !== "submitted") {
      window.location.replace(`/exam.html?attemptId=${encodeURIComponent(attemptId)}`);
      return;
    }

    root.innerHTML = `
      <div class="welcome-banner">
        <div>
          <h1>Test Submitted Successfully!</h1>
          <p>${e(attempt.testTitle || attempt.testId)} &bull; Submitted on ${new Date(attempt.submittedAt).toLocaleString()}</p>
        </div>
        <div style="text-align:right;">
          <div style="font-size:12px; color:#CBD5E1;">FINAL SCORE</div>
          <div style="font-size:32px; font-weight:800;">${attempt.score} / ${attempt.totalMarks}</div>
        </div>
      </div>

      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">Correct Answers (+4)</div>
          <div class="kpi-value" style="color:#16A34A;">${attempt.correctCount}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Wrong Answers (-1)</div>
          <div class="kpi-value" style="color:#DC2626;">${attempt.wrongCount}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Unanswered (0)</div>
          <div class="kpi-value" style="color:#64748B;">${attempt.unansweredCount}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Accuracy</div>
          <div class="kpi-value" style="color:#2563EB;">${attempt.accuracy}%</div>
          <div class="kpi-sub">Time taken: ${formatDuration(attempt.timeTakenSeconds || 0)}</div>
        </div>
      </div>

      <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
          <h3 style="margin:0 0 4px;">Detailed Question-by-Question Review</h3>
          <p style="margin:0; font-size:13px; color:#64748B;">Inspect your answers, official solutions, and explanations.</p>
        </div>
        <div style="display:flex; gap:10px;">
          <a href="/app.html" class="btn btn-outline"><i class="fa-solid fa-house"></i> Back to Dashboard</a>
          <a href="/review.html?attemptId=${encodeURIComponent(attemptId)}" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Review Answers</a>
        </div>
      </div>
    `;
  } catch (err) {
    root.innerHTML = `<div class="error-box">Could not load result: ${e(err.message)}</div>`;
  }
});

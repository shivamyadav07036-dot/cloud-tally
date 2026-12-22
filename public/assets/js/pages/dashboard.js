import { e } from "../firebase-config.js";
import { requireAuth, renderPortalHeader } from "../services/auth-guard.js";
import { getAllTests } from "../services/tests-service.js";
import { getUserAttempts } from "../services/attempts-service.js";
import { getAllWorkshops, getUserWorkshopProgressMap } from "../services/workshops-service.js";

requireAuth(async (user) => {
  renderPortalHeader("portalHeader", user);
  const root = document.getElementById("dashboardRoot");
  const studentName = user.displayName || user.email?.split("@")[0] || "Student";

  try {
    const [tests, attempts, wsCatalog, wsProgressMap] = await Promise.all([
      getAllTests(),
      getUserAttempts(user.uid),
      getAllWorkshops(),
      getUserWorkshopProgressMap(user.uid)
    ]);
    const workshops = wsCatalog.workshops || [];

    const submitted = attempts.filter((a) => a.status === "submitted");
    const bestScore = submitted.length
      ? Math.max(...submitted.map((a) => Number(a.score ?? 0)))
      : null;
    const lastAttempt = submitted[0] || attempts[0] || null;
    const inProgressByTest = {};
    attempts.forEach((a) => {
      if (a.status === "in_progress" && !inProgressByTest[a.testId]) {
        inProgressByTest[a.testId] = a;
      }
    });

    root.innerHTML = `
      <section class="welcome-banner">
        <div>
          <h1>Welcome back, ${e(studentName)}!</h1>
          <p>Practice TallyPrime, GST &amp; Inventory in an authentic NTA JEE Main style CBT mock environment.</p>
        </div>
        <span class="badge" style="background:rgba(255,255,255,0.15); padding:8px 14px; border-radius:999px; font-size:12.5px;">
          <i class="fa-solid fa-shield-check"></i> Marking: +4 Correct / -1 Wrong
        </span>
      </section>

      <section class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">Available Mock Tests</div>
          <div class="kpi-value">${tests.length}</div>
          <div class="kpi-sub">Ready to attempt</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Attempted Tests</div>
          <div class="kpi-value">${submitted.length}</div>
          <div class="kpi-sub">Completed submissions</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Best Score</div>
          <div class="kpi-value" style="color:#16A34A;">${bestScore !== null ? bestScore : "—"}</div>
          <div class="kpi-sub">${bestScore !== null ? "Highest marks scored" : "No submitted test yet"}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Last Attempt</div>
          <div class="kpi-value" style="font-size:16px; line-height:1.4;">
            ${lastAttempt ? e(lastAttempt.testTitle || lastAttempt.testId) : "None yet"}
          </div>
          <div class="kpi-sub">
            ${lastAttempt ? (lastAttempt.status === "submitted" ? `Score: ${lastAttempt.score}/${lastAttempt.totalMarks} (${lastAttempt.accuracy}%)` : "In Progress") : "Start your first mock test"}
          </div>
        </div>
      </section>

      <section id="mockTests" class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
          <h2 style="margin:0; font-size:18px;">Available Mock Tests</h2>
          <span style="font-size:12.5px; color:#64748B;">Select a test to read NTA instructions &amp; begin</span>
        </div>

        ${tests.length === 0 ? `<div class="error-box">No mock tests found in Firestore.</div>` : `
          <div class="tests-grid">
            ${tests.map((t, idx) => {
              const active = inProgressByTest[t.id];
              return `
                <div class="test-card">
                  <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                      <span class="test-badge">Test ${idx + 1} &bull; ${e(t.category || "Accounting")}</span>
                      ${active ? `<span class="test-badge" style="background:#FEF9C3; color:#854D0E;">In Progress</span>` : ""}
                    </div>
                    <h3 style="margin:0 0 6px; font-size:17px;">${e(t.title)}</h3>
                    <p style="margin:0; font-size:13px; color:#64748B;">${e(t.description || "")}</p>
                  </div>
                  <div class="test-meta">
                    <div><span>Duration</span><strong>${Number(t.durationMinutes || 15)} min</strong></div>
                    <div><span>Questions</span><strong>${Number(t.totalQuestions || t.questions?.length || 10)}</strong></div>
                    <div><span>Total Marks</span><strong>${Number(t.totalMarks || 40)}</strong></div>
                  </div>
                  <div style="display:flex; gap:8px;">
                    ${active
                      ? `<a href="/exam.html?attemptId=${encodeURIComponent(active.id)}" class="btn btn-success" style="flex:1;"><i class="fa-solid fa-play"></i> Resume Test</a>`
                      : `<a href="/instructions.html?testId=${encodeURIComponent(t.id)}" class="btn btn-primary" style="flex:1;"><i class="fa-solid fa-play"></i> Start Test</a>`
                    }
                  </div>
                </div>
              `;
            }).join("")}
          </div>
        `}
      </section>

      ${submitted.length > 0 ? `
        <section class="card">
          <h2 style="margin:0 0 14px; font-size:18px;">Recent Completed Attempts</h2>
          <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:13.5px;">
              <thead>
                <tr style="text-align:left; border-bottom:1px solid #E2E8F0; color:#64748B;">
                  <th style="padding:10px 8px;">Test</th>
                  <th style="padding:10px 8px;">Score</th>
                  <th style="padding:10px 8px;">Accuracy</th>
                  <th style="padding:10px 8px;">Submitted</th>
                  <th style="padding:10px 8px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${submitted.slice(0, 6).map((a) => `
                  <tr style="border-bottom:1px solid #F1F5F9;">
                    <td style="padding:10px 8px;"><strong>${e(a.testTitle || a.testId)}</strong></td>
                    <td style="padding:10px 8px;">${a.score} / ${a.totalMarks}</td>
                    <td style="padding:10px 8px;">${a.accuracy}%</td>
                    <td style="padding:10px 8px;">${new Date(a.submittedAt).toLocaleString()}</td>
                    <td style="padding:10px 8px; display:flex; gap:8px;">
                      <a href="/result.html?attemptId=${encodeURIComponent(a.id)}" class="btn btn-outline btn-sm">Result</a>
                      <a href="/review.html?attemptId=${encodeURIComponent(a.id)}" class="btn btn-primary btn-sm">Review</a>
                    </td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        </section>
      ` : ""}

      <section id="practiceWorkshop" class="card">
        <div class="workshop-section-header">
          <div>
            <h2><i class="fa-solid fa-graduation-cap" style="color:var(--nta-blue);"></i> Practice Workshop</h2>
            <p class="workshop-section-subtitle">Learn Tally step by step, no timer, no marks.</p>
          </div>
          <span style="font-size:12.5px; color:#64748B;">Progress saves automatically to your account</span>
        </div>

        ${workshops.length === 0 ? `<div class="error-box">No practice workshops available right now. Please try again later.</div>` : `
          <div class="tests-grid">
            ${workshops.map((w, idx) => {
              const prog = wsProgressMap[w.id] || null;
              const total = Number(w.totalSteps || w.steps?.length || 0);
              const done = Array.isArray(prog?.completedSteps) ? prog.completedSteps.length : 0;
              const pct = total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;
              const isCompleted = prog?.status === "completed" || (total > 0 && done >= total);
              const isStarted = Boolean(prog) && !isCompleted;
              const diffClass = String(w.difficulty || "Beginner").toLowerCase() === "intermediate"
                ? "difficulty-intermediate"
                : "difficulty-beginner";
              const btnLabel = isCompleted ? "Review Workshop" : (isStarted ? "Continue" : "Start Workshop");
              const btnClass = isCompleted ? "btn-outline" : (isStarted ? "btn-success" : "btn-primary");
              const btnHref = `/workshop.html?workshopId=${encodeURIComponent(w.id)}${isCompleted ? "&review=1" : ""}`;

              return `
                <div class="test-card">
                  <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px; flex-wrap:wrap;">
                      <span class="test-badge">${e(w.tag || `Workshop ${idx + 1}`)}</span>
                      <span class="difficulty-badge ${diffClass}">${e(w.difficulty || "Beginner")}</span>
                    </div>
                    <h3 style="margin:0 0 6px; font-size:17px;">${e(w.title)}</h3>
                    <p style="margin:0; font-size:13px; color:#64748B;">${e(w.description || "")}</p>
                  </div>

                  <div class="test-meta" style="grid-template-columns: repeat(2, 1fr);">
                    <div><span>Steps</span><strong>${total} steps</strong></div>
                    <div><span>Est. Time</span><strong>${Number(w.estimatedMinutes || 15)} min</strong></div>
                  </div>

                  <div class="ws-progress-wrap">
                    <div class="ws-progress-label">
                      <span>${isCompleted ? "Completed" : (isStarted ? "In Progress" : "Not Started")}</span>
                      <span>${done}/${total} steps done</span>
                    </div>
                    <div class="ws-progress-track">
                      <div class="ws-progress-fill ${isCompleted ? "done" : ""}" style="width:${pct}%"></div>
                    </div>
                  </div>

                  <div style="display:flex; gap:8px;">
                    <a href="${btnHref}" class="btn ${btnClass}" style="flex:1;">
                      <i class="fa-solid ${isCompleted ? "fa-rotate-left" : "fa-play"}"></i> ${btnLabel}
                    </a>
                  </div>
                </div>
              `;
            }).join("")}
          </div>
        `}
      </section>
    `;
  } catch (err) {
    root.innerHTML = `<div class="error-box">Failed to load dashboard: ${e(err.message)}</div>`;
  }
});

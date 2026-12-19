import { e } from "../firebase-config.js";
import { requireAuth, renderPortalHeader } from "../services/auth-guard.js";
import { getTestById } from "../services/tests-service.js";
import { startOrResumeAttempt } from "../services/attempts-service.js";

requireAuth(async (user) => {
  renderPortalHeader("portalHeader", user, "Dashboard");
  const root = document.getElementById("instructionsRoot");
  const params = new URLSearchParams(window.location.search);
  const testId = params.get("testId");

  if (!testId) {
    root.innerHTML = `<div class="error-box">No test selected. <a href="/app.html">Go back to Dashboard</a></div>`;
    return;
  }

  try {
    const test = await getTestById(testId);
    if (!test) {
      root.innerHTML = `<div class="error-box">Mock test not found. <a href="/app.html">Go back</a></div>`;
      return;
    }

    root.innerHTML = `
      <div class="card">
        <div style="border-bottom:1px solid #E2E8F0; padding-bottom:14px; margin-bottom:18px;">
          <span class="test-badge">${e(test.category || "Mock Test")}</span>
          <h1 style="margin:8px 0 4px; font-size:22px;">General Instructions — ${e(test.title)}</h1>
          <p style="margin:0; color:#64748B; font-size:13.5px;">Please read all NTA-style examination instructions carefully before starting.</p>
        </div>

        <div class="test-meta" style="margin-bottom:20px;">
          <div><span>Duration</span><strong>${Number(test.durationMinutes || 15)} Minutes</strong></div>
          <div><span>Total Questions</span><strong>${Number(test.totalQuestions || test.questions?.length || 10)}</strong></div>
          <div><span>Maximum Marks</span><strong>${Number(test.totalMarks || 40)}</strong></div>
        </div>

        <h3 style="font-size:15px; margin-bottom:8px;">1. Marking Scheme</h3>
        <ul style="font-size:13.5px; color:#334155; line-height:1.7; margin-top:0;">
          <li><strong>+4 Marks</strong> for every correct answer.</li>
          <li><strong>-1 Mark</strong> (negative marking) for every wrong answer.</li>
          <li><strong>0 Marks</strong> for unanswered / unattempted questions.</li>
        </ul>

        <h3 style="font-size:15px; margin:18px 0 10px;">2. Question Palette Legend</h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:10px; font-size:13px; margin-bottom:20px;">
          <div class="legend-item"><span class="legend-dot st-not-visited">1</span> You have not visited the question yet.</div>
          <div class="legend-item"><span class="legend-dot st-not-answered">2</span> You have not answered the question.</div>
          <div class="legend-item"><span class="legend-dot st-answered">3</span> You have answered the question.</div>
          <div class="legend-item"><span class="legend-dot st-marked">4</span> Marked for review (not answered).</div>
          <div class="legend-item"><span class="legend-dot st-answered-marked">5</span> Answered &amp; Marked for Review (evaluated).</div>
        </div>

        <h3 style="font-size:15px; margin-bottom:8px;">3. Navigation &amp; Auto-Save</h3>
        <ul style="font-size:13.5px; color:#334155; line-height:1.7; margin-top:0;">
          <li>The countdown timer at the top right will auto-submit your test when it reaches <strong>00:00</strong>.</li>
          <li>Your answers and remaining time are automatically saved to Cloud Firestore so refreshing the page will not lose progress.</li>
          <li>You can click <strong>Open Tally</strong> anytime during the exam to view the Gateway of Tally workspace shell.</li>
        </ul>

        <div style="background:#F8FAFC; border:1px solid #CBD5E1; border-radius:10px; padding:14px 16px; margin:20px 0;">
          <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-size:13.5px; font-weight:600;">
            <input type="checkbox" id="agreeCheck" style="margin-top:3px; width:17px; height:17px; accent-color:#2563EB;">
            <span>I have read and understood all the general instructions, marking scheme, and question palette rules.</span>
          </label>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
          <a href="/app.html" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
          <button id="startTestBtn" class="btn btn-primary" disabled>
            <i class="fa-solid fa-rocket"></i> Start Test
          </button>
        </div>
      </div>
    `;

    const agreeCheck = document.getElementById("agreeCheck");
    const startBtn = document.getElementById("startTestBtn");
    agreeCheck.onchange = () => {
      startBtn.disabled = !agreeCheck.checked;
    };

    startBtn.onclick = async () => {
      startBtn.disabled = true;
      startBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Preparing Exam...';
      try {
        const attempt = await startOrResumeAttempt(user.uid, test);
        window.location.href = `/exam.html?attemptId=${encodeURIComponent(attempt.id)}`;
      } catch (err) {
        alert("Could not start test: " + err.message);
        startBtn.disabled = false;
        startBtn.innerHTML = '<i class="fa-solid fa-rocket"></i> Start Test';
      }
    };
  } catch (err) {
    root.innerHTML = `<div class="error-box">Error loading instructions: ${e(err.message)}</div>`;
  }
});

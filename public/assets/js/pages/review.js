import { e } from "../firebase-config.js";
import { requireAuth, renderPortalHeader } from "../services/auth-guard.js";
import { getTestById, getAnswerKey } from "../services/tests-service.js";
import { getAttemptById } from "../services/attempts-service.js";

requireAuth(async (user) => {
  renderPortalHeader("portalHeader", user, "Dashboard");
  const root = document.getElementById("reviewRoot");
  const attemptId = new URLSearchParams(window.location.search).get("attemptId");

  if (!attemptId) {
    root.innerHTML = `<div class="error-box">Missing attempt ID. <a href="/app.html">Dashboard</a></div>`;
    return;
  }

  try {
    const attempt = await getAttemptById(user.uid, attemptId);
    if (!attempt || attempt.status !== "submitted") {
      throw new Error("Submitted attempt not found.");
    }

    const [test, keyDoc] = await Promise.all([
      getTestById(attempt.testId),
      getAnswerKey(attempt.testId)
    ]);

    const keyMap = keyDoc?.answers || {};
    const answers = attempt.answers || {};

    root.innerHTML = `
      <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
          <h1 style="margin:0 0 4px; font-size:20px;">Answer Review — ${e(test.title)}</h1>
          <p style="margin:0; font-size:13px; color:#64748B;">Score: <strong>${attempt.score} / ${attempt.totalMarks}</strong> &bull; Accuracy: <strong>${attempt.accuracy}%</strong></p>
        </div>
        <div style="display:flex; gap:10px;">
          <a href="/result.html?attemptId=${encodeURIComponent(attemptId)}" class="btn btn-outline btn-sm">Scorecard</a>
          <a href="/app.html" class="btn btn-primary btn-sm">Dashboard</a>
        </div>
      </div>

      ${(test.questions || []).map((q, idx) => {
        const userAns = answers[q.id];
        const hasAns = userAns !== undefined && userAns !== null && String(userAns).trim() !== "";
        const entry = keyMap[q.id] || {};
        const expected = entry.correctAnswer;
        const isCorrect = hasAns && (
          q.type === "numerical"
            ? Number(userAns) === Number(expected)
            : String(userAns).trim().toLowerCase() === String(expected).trim().toLowerCase()
        );

        const stateClass = !hasAns ? "unanswered" : (isCorrect ? "correct" : "wrong");
        const marksLabel = !hasAns ? "0" : (isCorrect ? "+4" : "-1");
        const statusLabel = !hasAns ? "Unanswered" : (isCorrect ? "Correct" : "Incorrect");

        return `
          <div class="card review-item ${stateClass}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; gap:10px;">
              <strong>Question ${idx + 1} (${q.type === "numerical" ? "Numerical" : "MCQ"})</strong>
              <span class="test-badge" style="background:${!hasAns ? "#F1F5F9" : (isCorrect ? "#DCFCE7" : "#FEE2E2")}; color:${!hasAns ? "#475569" : (isCorrect ? "#166534" : "#991B1B")};">
                ${statusLabel} (${marksLabel})
              </span>
            </div>
            <p style="font-size:15px; font-weight:600; margin:0 0 12px;">${e(q.question)}</p>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:13.5px; margin-bottom:12px;">
              <div style="background:#F8FAFC; padding:10px 12px; border-radius:8px; border:1px solid #E2E8F0;">
                <span style="color:#64748B; display:block; font-size:11.5px;">Your Answer</span>
                <strong>${hasAns ? e(userAns) : "Not Attempted"}</strong>
              </div>
              <div style="background:#ECFDF5; padding:10px 12px; border-radius:8px; border:1px solid #A7F3D0;">
                <span style="color:#065F46; display:block; font-size:11.5px;">Correct Answer</span>
                <strong style="color:#065F46;">${e(expected)}</strong>
              </div>
            </div>
            <div style="font-size:13px; color:#334155; background:#F8FAFC; padding:10px 12px; border-radius:8px;">
              <strong>Explanation:</strong> ${e(entry.explanation || "No explanation provided.")}
            </div>
          </div>
        `;
      }).join("")}
    `;
  } catch (err) {
    root.innerHTML = `<div class="error-box">Could not load review: ${e(err.message)}</div>`;
  }
});

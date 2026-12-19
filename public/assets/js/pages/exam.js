import { e } from "../firebase-config.js";
import { requireAuth } from "../services/auth-guard.js";
import { getTestById } from "../services/tests-service.js";
import {
  getAttemptById,
  saveAttemptProgress,
  submitAttemptAndScore
} from "../services/attempts-service.js";
import { mountTallyDrawer } from "../components/tally-drawer.js";

requireAuth(async (user) => {
  const root = document.getElementById("examRoot");
  const params = new URLSearchParams(window.location.search);
  const attemptId = params.get("attemptId");

  if (!attemptId) {
    root.innerHTML = `<div class="page-wrap"><div class="error-box">Missing attempt ID. <a href="/app.html">Go to Dashboard</a></div></div>`;
    return;
  }

  let attempt;
  let test;
  try {
    attempt = await getAttemptById(user.uid, attemptId);
    if (!attempt) throw new Error("Exam attempt not found.");
    if (attempt.status === "submitted") {
      window.location.replace(`/result.html?attemptId=${encodeURIComponent(attemptId)}`);
      return;
    }
    test = await getTestById(attempt.testId);
    if (!test || !test.questions?.length) throw new Error("Test questions could not be loaded.");
  } catch (err) {
    root.innerHTML = `<div class="page-wrap"><div class="error-box">${e(err.message)} <a href="/app.html">Dashboard</a></div></div>`;
    return;
  }

  const questions = test.questions;
  const candidateName = user.displayName || user.email?.split("@")[0] || "Candidate";
  let currentIndex = Math.min(Number(attempt.currentQuestionIndex || 0), questions.length - 1);
  let remainingSeconds = Math.max(0, Number(attempt.remainingSeconds ?? Number(test.durationMinutes || 15) * 60));
  const answers = { ...(attempt.answers || {}) };
  const statuses = { ...(attempt.statuses || {}) };
  let isSubmitting = false;

  // Ensure initial statuses exist
  questions.forEach((q, idx) => {
    if (!statuses[q.id]) statuses[q.id] = idx === currentIndex ? "not-answered" : "not-visited";
  });

  const tallyDrawer = mountTallyDrawer("tallyDrawerHost");

  function formatTimer(sec) {
    const m = Math.floor(sec / 60).toString().padStart(2, "0");
    const s = Math.floor(sec % 60).toString().padStart(2, "0");
    return `${m}:${s}`;
  }

  function countStatuses() {
    const counts = { "not-visited": 0, "not-answered": 0, answered: 0, marked: 0, "answered-marked": 0 };
    questions.forEach((q) => {
      const st = statuses[q.id] || "not-visited";
      counts[st] = (counts[st] || 0) + 1;
    });
    return counts;
  }

  async function persistProgress() {
    if (isSubmitting) return;
    try {
      await saveAttemptProgress(user.uid, attemptId, {
        answers,
        statuses,
        currentQuestionIndex: currentIndex,
        remainingSeconds
      });
    } catch (err) {
      console.error("Failed to sync progress:", err);
    }
  }

  function readCurrentInputValue(q) {
    if (q.type === "numerical") {
      const inp = document.getElementById("numericalInput");
      return inp ? inp.value.trim() : "";
    }
    const checked = document.querySelector('input[name="mcqOption"]:checked');
    return checked ? checked.value : "";
  }

  function markVisitedIfNeeded(idx) {
    const q = questions[idx];
    if (q && statuses[q.id] === "not-visited") {
      statuses[q.id] = "not-answered";
    }
  }

  function renderExam() {
    const q = questions[currentIndex];
    markVisitedIfNeeded(currentIndex);
    const savedVal = answers[q.id] ?? "";
    const counts = countStatuses();

    root.innerHTML = `
      <header class="exam-topbar">
        <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
          <strong style="font-size:15px;"><i class="fa-solid fa-calculator" style="color:#60A5FA;"></i> ${e(test.title)}</strong>
          <span style="font-size:12.5px; color:#CBD5E1;">Candidate: <strong>${e(candidateName)}</strong></span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
          <button id="openTallyBtn" class="btn btn-sm" style="background:#F59E0B; color:#0F172A; font-weight:700;">
            <i class="fa-solid fa-desktop"></i> Open Tally
          </button>
          <div id="timerDisplay" class="exam-timer ${remainingSeconds <= 60 ? "warning" : ""}">
            <i class="fa-regular fa-clock"></i> ${formatTimer(remainingSeconds)}
          </div>
          <button id="mobilePaletteBtn" class="btn btn-outline btn-sm mobile-palette-toggle">
            <i class="fa-solid fa-grip"></i> Palette
          </button>
          <button id="topSubmitBtn" class="btn btn-success btn-sm">
            <i class="fa-solid fa-paper-plane"></i> Submit Test
          </button>
        </div>
      </header>

      <div class="exam-shell">
        <section class="question-panel">
          <div class="question-head">
            <div>
              <strong>Question ${currentIndex + 1} of ${questions.length}</strong>
              <span class="test-badge" style="margin-left:8px;">${q.type === "numerical" ? "Numerical Value" : "Single Choice MCQ"}</span>
            </div>
            <div style="font-size:12.5px; color:#475569;">
              <span style="color:#16A34A; font-weight:700;">+4</span> / <span style="color:#DC2626; font-weight:700;">-1</span>
            </div>
          </div>

          <div class="question-body">
            <div class="question-text">${e(q.question)}</div>
            ${q.type === "numerical" ? `
              <div>
                <label class="form-label" style="display:block; font-size:13px; color:#475569; margin-bottom:8px;">Enter Numerical Answer:</label>
                <input id="numericalInput" type="number" step="any" class="numerical-input" value="${e(savedVal)}" placeholder="Type value...">
              </div>
            ` : `
              <div class="option-list">
                ${(q.options || []).map((opt, idx) => {
                  const isSel = String(savedVal) === String(opt);
                  return `
                    <label class="option-item ${isSel ? "selected" : ""}">
                      <input type="radio" name="mcqOption" value="${e(opt)}" ${isSel ? "checked" : ""}>
                      <span><strong>(${String.fromCharCode(65 + idx)})</strong> ${e(opt)}</span>
                    </label>
                  `;
                }).join("")}
              </div>
            `}
          </div>

          <div class="question-actions">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button id="saveNextBtn" class="btn btn-success"><i class="fa-solid fa-check"></i> Save &amp; Next</button>
              <button id="markReviewBtn" class="btn btn-purple"><i class="fa-solid fa-bookmark"></i> Mark for Review &amp; Next</button>
              <button id="clearBtn" class="btn btn-outline"><i class="fa-solid fa-eraser"></i> Clear Response</button>
            </div>
            <div style="display:flex; gap:8px;">
              <button id="prevBtn" class="btn btn-outline" ${currentIndex === 0 ? "disabled" : ""}><i class="fa-solid fa-chevron-left"></i> Previous</button>
              <button id="nextBtn" class="btn btn-outline" ${currentIndex === questions.length - 1 ? "disabled" : ""}>Next <i class="fa-solid fa-chevron-right"></i></button>
            </div>
          </div>
        </section>

        <aside id="palettePanel" class="palette-panel">
          <h3 style="margin:0 0 12px; font-size:15px;">Question Palette</h3>
          <div class="palette-legend">
            <div class="legend-item"><span class="legend-dot st-answered">${counts.answered}</span> Answered</div>
            <div class="legend-item"><span class="legend-dot st-not-answered">${counts["not-answered"]}</span> Not Answered</div>
            <div class="legend-item"><span class="legend-dot st-not-visited">${counts["not-visited"]}</span> Not Visited</div>
            <div class="legend-item"><span class="legend-dot st-marked">${counts.marked}</span> Marked</div>
            <div class="legend-item" style="grid-column:span 2;"><span class="legend-dot st-answered-marked">${counts["answered-marked"]}</span> Answered &amp; Marked for Review</div>
          </div>
          <div class="palette-grid">
            ${questions.map((item, idx) => {
              const st = statuses[item.id] || "not-visited";
              return `<button class="q-btn st-${st} ${idx === currentIndex ? "current" : ""}" data-qidx="${idx}">${idx + 1}</button>`;
            }).join("")}
          </div>
        </aside>
      </div>
    `;

    // Bind events
    document.getElementById("openTallyBtn").onclick = () => tallyDrawer.open();
    document.getElementById("topSubmitBtn").onclick = openSubmitModal;
    document.getElementById("mobilePaletteBtn").onclick = () => {
      document.getElementById("palettePanel").classList.toggle("open");
    };

    document.querySelectorAll(".option-item input").forEach((inp) => {
      inp.onchange = () => {
        document.querySelectorAll(".option-item").forEach((l) => l.classList.remove("selected"));
        inp.closest(".option-item").classList.add("selected");
      };
    });

    document.getElementById("saveNextBtn").onclick = async () => {
      const val = readCurrentInputValue(q);
      if (val !== "") {
        answers[q.id] = val;
        statuses[q.id] = "answered";
      } else {
        delete answers[q.id];
        statuses[q.id] = "not-answered";
      }
      if (currentIndex < questions.length - 1) currentIndex++;
      markVisitedIfNeeded(currentIndex);
      renderExam();
      await persistProgress();
    };

    document.getElementById("markReviewBtn").onclick = async () => {
      const val = readCurrentInputValue(q);
      if (val !== "") {
        answers[q.id] = val;
        statuses[q.id] = "answered-marked";
      } else {
        delete answers[q.id];
        statuses[q.id] = "marked";
      }
      if (currentIndex < questions.length - 1) currentIndex++;
      markVisitedIfNeeded(currentIndex);
      renderExam();
      await persistProgress();
    };

    document.getElementById("clearBtn").onclick = async () => {
      delete answers[q.id];
      statuses[q.id] = "not-answered";
      renderExam();
      await persistProgress();
    };

    document.getElementById("prevBtn").onclick = async () => {
      if (currentIndex > 0) {
        currentIndex--;
        markVisitedIfNeeded(currentIndex);
        renderExam();
        await persistProgress();
      }
    };

    document.getElementById("nextBtn").onclick = async () => {
      if (currentIndex < questions.length - 1) {
        currentIndex++;
        markVisitedIfNeeded(currentIndex);
        renderExam();
        await persistProgress();
      }
    };

    document.querySelectorAll("[data-qidx]").forEach((btn) => {
      btn.onclick = async () => {
        currentIndex = Number(btn.dataset.qidx);
        markVisitedIfNeeded(currentIndex);
        renderExam();
        await persistProgress();
      };
    });
  }

  async function finalizeSubmit() {
    if (isSubmitting) return;
    isSubmitting = true;
    clearInterval(timerInterval);
    clearInterval(syncInterval);
    try {
      await saveAttemptProgress(user.uid, attemptId, {
        answers,
        statuses,
        currentQuestionIndex: currentIndex,
        remainingSeconds
      });
      await submitAttemptAndScore(user.uid, attemptId, test);
      window.location.replace(`/result.html?attemptId=${encodeURIComponent(attemptId)}`);
    } catch (err) {
      isSubmitting = false;
      alert("Submission failed: " + err.message);
    }
  }

  function openSubmitModal() {
    const counts = countStatuses();
    const host = document.getElementById("submitModalHost");
    host.innerHTML = `
      <div class="modal-backdrop open" id="submitModal">
        <div class="modal-card">
          <h3 style="margin:0 0 8px;">Submit Mock Test?</h3>
          <p style="margin:0 0 16px; font-size:13.5px; color:#64748B;">Please review your attempt summary before final submission:</p>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:20px; font-size:13px;">
            <div class="card" style="margin:0; padding:12px;">Answered: <strong style="color:#16A34A;">${counts.answered + counts["answered-marked"]}</strong></div>
            <div class="card" style="margin:0; padding:12px;">Not Answered: <strong style="color:#DC2626;">${counts["not-answered"]}</strong></div>
            <div class="card" style="margin:0; padding:12px;">Marked for Review: <strong style="color:#7C3AED;">${counts.marked + counts["answered-marked"]}</strong></div>
            <div class="card" style="margin:0; padding:12px;">Not Visited: <strong>${counts["not-visited"]}</strong></div>
          </div>
          <div style="display:flex; justify-content:flex-end; gap:10px;">
            <button id="cancelSubmitBtn" class="btn btn-outline">Continue Test</button>
            <button id="confirmSubmitBtn" class="btn btn-success"><i class="fa-solid fa-check"></i> Confirm Submit</button>
          </div>
        </div>
      </div>
    `;
    document.getElementById("cancelSubmitBtn").onclick = () => { host.innerHTML = ""; };
    document.getElementById("confirmSubmitBtn").onclick = async () => {
      const btn = document.getElementById("confirmSubmitBtn");
      btn.disabled = true;
      btn.textContent = "Submitting...";
      await finalizeSubmit();
    };
  }

  renderExam();

  const timerInterval = setInterval(() => {
    if (remainingSeconds <= 0) {
      finalizeSubmit();
      return;
    }
    remainingSeconds--;
    const tEl = document.getElementById("timerDisplay");
    if (tEl) {
      tEl.innerHTML = `<i class="fa-regular fa-clock"></i> ${formatTimer(remainingSeconds)}`;
      if (remainingSeconds <= 60) tEl.classList.add("warning");
    }
  }, 1000);

  const syncInterval = setInterval(persistProgress, 10000);
  window.addEventListener("beforeunload", () => {
    persistProgress();
  });
});

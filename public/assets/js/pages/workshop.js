// CLOUD-TALLY: Practice Workshop Split-Screen Page Controller
import { e } from "../firebase-config.js";
import { requireAuth } from "../services/auth-guard.js";
import {
  getWorkshopById,
  getUserWorkshopProgress,
  saveWorkshopProgress,
  getWorkshopSandbox,
  saveWorkshopSandbox,
  resetWorkshopSandbox
} from "../services/workshops-service.js";
import { validateWorkshopStep } from "../services/workshop-validator.js";
import { mountTallyPracticeShell } from "../components/tally-practice-shell.js";

requireAuth(async (user) => {
  const root = document.getElementById("workshopRoot");
  const params = new URLSearchParams(window.location.search);
  const workshopId = params.get("workshopId");

  if (!workshopId) {
    root.innerHTML = `<div class="page-wrap"><div class="error-box">Missing workshop ID. <a href="/app.html">Go to Dashboard</a></div></div>`;
    return;
  }

  let workshop;
  let progress;
  let sandbox;

  try {
    workshop = await getWorkshopById(workshopId);
    if (!workshop || !Array.isArray(workshop.steps) || workshop.steps.length === 0) {
      throw new Error("Workshop not found.");
    }
    [progress, sandbox] = await Promise.all([
      getUserWorkshopProgress(user.uid, workshopId),
      getWorkshopSandbox(user.uid)
    ]);
  } catch (err) {
    root.innerHTML = `<div class="page-wrap"><div class="error-box">Failed to load workshop: ${e(err.message)} <a href="/app.html">Back to Dashboard</a></div></div>`;
    return;
  }

  const steps = workshop.steps;
  const totalSteps = steps.length;

  let currentStep = Math.min(Math.max(0, Number(progress?.currentStep || 0)), totalSteps - 1);
  let completedSteps = Array.isArray(progress?.completedSteps) ? Array.from(new Set(progress.completedSteps)) : [];
  let status = progress?.status || "in_progress";
  let startedAt = progress?.startedAt || new Date().toISOString();
  let completedAt = progress?.completedAt ?? null;
  let showHint = false;
  let feedback = null; // { ok: bool, message: string }
  let showCompleteScreen = status === "completed" && completedSteps.length >= totalSteps && params.get("review") !== "1";

  let tallyShell = null;

  const persist = async () => {
    const res = await saveWorkshopProgress(user.uid, workshopId, {
      currentStep,
      completedSteps,
      status,
      totalSteps,
      startedAt,
      completedAt
    });
    return res;
  };

  // Mark as started immediately on first visit so dashboard shows "Continue"
  if (!progress) {
    await persist();
  }

  function renderComplete() {
    const pct = 100;
    root.innerHTML = `
      <header class="ws-topbar">
        <div class="ws-topbar-left">
          <div>
            <div class="ws-topbar-title">${e(workshop.title)}</div>
            <div class="ws-topbar-sub">${e(workshop.tag)}</div>
          </div>
        </div>
        <div class="ws-topbar-progress">
          <div class="ws-progress-track"><div class="ws-progress-fill done" style="width:${pct}%"></div></div>
          <span>${totalSteps} of ${totalSteps} done</span>
        </div>
        <div class="ws-topbar-actions">
          <a href="/app.html" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
        </div>
      </header>
      <main class="page-wrap">
        <section class="card ws-complete-card">
          <div class="ws-complete-icon"><i class="fa-solid fa-trophy"></i></div>
          <h1 style="margin:0 0 8px; font-size:26px;">Workshop Completed!</h1>
          <p style="margin:0; color:#475569; font-size:15px;">
            Shabash! You completed <strong>${e(workshop.title)}</strong> with no timer and unlimited practice.
          </p>
          <div class="ws-summary-grid">
            <div class="ws-summary-stat">
              <strong>${completedSteps.length}/${totalSteps}</strong>
              <span>Steps Completed</span>
            </div>
            <div class="ws-summary-stat">
              <strong>${e(workshop.difficulty)}</strong>
              <span>Difficulty</span>
            </div>
            <div class="ws-summary-stat">
              <strong>${(sandbox.ledgers || []).length}</strong>
              <span>Sandbox Ledgers</span>
            </div>
            <div class="ws-summary-stat">
              <strong>${(sandbox.vouchers || []).length}</strong>
              <span>Sandbox Vouchers</span>
            </div>
          </div>
          <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:20px;">
            <a href="/app.html#mockTests" class="btn btn-primary"><i class="fa-solid fa-play"></i> Try a Mock Test</a>
            <button id="wsReviewStepsBtn" class="btn btn-outline"><i class="fa-solid fa-rotate-left"></i> Practice Steps Again</button>
            <a href="/app.html" class="btn btn-outline"><i class="fa-solid fa-house"></i> Back to Dashboard</a>
          </div>
        </section>
      </main>
    `;

    document.getElementById("wsReviewStepsBtn").onclick = () => {
      showCompleteScreen = false;
      currentStep = 0;
      feedback = null;
      showHint = false;
      renderWorkspace();
    };
  }

  function renderWorkspace() {
    if (showCompleteScreen) {
      renderComplete();
      return;
    }

    const step = steps[currentStep];
    const isStepDone = completedSteps.includes(step.id);
    const pct = Math.round((completedSteps.length / totalSteps) * 100);
    const isLastStep = currentStep === totalSteps - 1;

    root.innerHTML = `
      <header class="ws-topbar">
        <div class="ws-topbar-left">
          <div>
            <div class="ws-topbar-title">${e(workshop.title)}</div>
            <div class="ws-topbar-sub">${e(workshop.tag)} &bull; ${e(workshop.difficulty)} &bull; No timer, no marks</div>
          </div>
        </div>

        <div class="ws-topbar-progress">
          <div class="ws-progress-track">
            <div class="ws-progress-fill ${completedSteps.length === totalSteps ? "done" : ""}" style="width:${pct}%"></div>
          </div>
          <span>Step ${currentStep + 1} of ${totalSteps}</span>
        </div>

        <div class="ws-topbar-actions">
          <a href="/app.html" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Exit Workshop</a>
        </div>
      </header>

      <main class="ws-shell">
        <section class="ws-instruction-panel">
          <div class="ws-instruction-head">
            <span class="ws-step-pill ${isStepDone ? "done" : ""}">
              ${isStepDone ? `<i class="fa-solid fa-check"></i> Completed` : `Step ${currentStep + 1} of ${totalSteps}`}
            </span>
            <div class="ws-step-dots">
              ${steps.map((s, idx) => `
                <button type="button" class="ws-dot ${completedSteps.includes(s.id) ? "done" : ""} ${idx === currentStep ? "current" : ""}" data-jump-step="${idx}" title="Go to Step ${idx + 1}">
                  ${idx + 1}
                </button>
              `).join("")}
            </div>
          </div>

          <div class="ws-instruction-body">
            <h2 class="ws-step-title">${e(step.title)}</h2>
            <p class="ws-step-desc">${e(step.instruction)}</p>

            <div class="ws-why-box">
              <strong><i class="fa-solid fa-lightbulb"></i> Why this matters:</strong><br>
              ${e(step.why)}
            </div>

            <div class="ws-example-box">
              <strong><i class="fa-solid fa-flask"></i> Example:</strong><br>
              ${e(step.example)}
            </div>

            <div>
              <button type="button" id="wsHintBtn" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-circle-question"></i> ${showHint ? "Hide Hint" : "Show Hint"}
              </button>
            </div>

            ${showHint ? `
              <div class="ws-hint-box">
                <strong>Hint:</strong> ${e(step.hint)}
              </div>
            ` : ""}

            ${feedback ? `
              <div class="ws-feedback ${feedback.ok ? "success" : "error"}">
                <i class="fa-solid ${feedback.ok ? "fa-circle-check" : "fa-circle-xmark"}" style="margin-top:2px;"></i>
                <div>${e(feedback.message)}</div>
              </div>
            ` : ""}
          </div>

          <div class="ws-instruction-actions">
            <div class="ws-action-row">
              <button type="button" id="wsCheckBtn" class="btn btn-success">
                <i class="fa-solid fa-check-double"></i> Check My Work
              </button>
              <button type="button" id="wsResetStepBtn" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-rotate-left"></i> Reset Step
              </button>
            </div>

            <div class="ws-action-row">
              <button type="button" id="wsPrevBtn" class="btn btn-outline btn-sm" ${currentStep === 0 ? "disabled" : ""}>
                <i class="fa-solid fa-arrow-left"></i> Previous Step
              </button>
              <button type="button" id="wsNextBtn" class="btn btn-primary btn-sm">
                ${isLastStep ? `<i class="fa-solid fa-flag-checkered"></i> Finish Workshop` : `Next Step <i class="fa-solid fa-arrow-right"></i>`}
              </button>
            </div>
          </div>
        </section>

        <section id="wsTallyHost"></section>
      </main>
    `;

    tallyShell = mountTallyPracticeShell("wsTallyHost", {
      sandbox,
      initialView: step.targetView || "create-company",
      presetVoucherType: step.presetVoucherType || "Sales",
      initialReport: step.presetReport || "trial-balance",
      onSandboxChange: async (nextSandbox) => {
        sandbox = nextSandbox;
        await saveWorkshopSandbox(user.uid, sandbox);
      },
      onResetSandbox: async () => {
        const res = await resetWorkshopSandbox(user.uid);
        sandbox = res.sandbox;
        feedback = { ok: false, message: "Sandbox data reset ho gaya! Ab aap fresh start kar sakte ho." };
        renderWorkspace();
      }
    });

    document.getElementById("wsHintBtn").onclick = () => {
      showHint = !showHint;
      renderWorkspace();
    };

    document.getElementById("wsCheckBtn").onclick = async () => {
      const result = validateWorkshopStep(step, sandbox);
      feedback = result;
      if (result.ok) {
        if (!completedSteps.includes(step.id)) {
          completedSteps = [...completedSteps, step.id];
        }
        if (completedSteps.length >= totalSteps) {
          status = "completed";
          completedAt = new Date().toISOString();
        } else {
          status = "in_progress";
        }
        await persist();
      }
      renderWorkspace();
    };

    document.getElementById("wsResetStepBtn").onclick = async () => {
      completedSteps = completedSteps.filter((id) => id !== step.id);
      if (status === "completed" && completedSteps.length < totalSteps) {
        status = "in_progress";
        completedAt = null;
      }
      feedback = null;
      showHint = false;
      await persist();
      renderWorkspace();
    };

    document.getElementById("wsPrevBtn").onclick = async () => {
      if (currentStep > 0) {
        currentStep -= 1;
        feedback = null;
        showHint = false;
        await persist();
        renderWorkspace();
      }
    };

    document.getElementById("wsNextBtn").onclick = async () => {
      if (currentStep < totalSteps - 1) {
        currentStep += 1;
        feedback = null;
        showHint = false;
        await persist();
        renderWorkspace();
      } else {
        // Finish screen — mark completed if all steps checked or let user see summary
        if (completedSteps.length >= totalSteps) {
          status = "completed";
          completedAt = completedAt || new Date().toISOString();
          await persist();
          showCompleteScreen = true;
          renderWorkspace();
        } else {
          const remaining = totalSteps - completedSteps.length;
          feedback = {
            ok: false,
            message: `Abhi ${remaining} step(s) check karna baaki hai. Green dot wale steps complete ho chuke hain — bache hue steps par 'Check My Work' click karo.`
          };
          renderWorkspace();
        }
      }
    };

    root.querySelectorAll("[data-jump-step]").forEach((btn) => {
      btn.onclick = async () => {
        const idx = Number(btn.dataset.jumpStep);
        if (idx >= 0 && idx < totalSteps) {
          currentStep = idx;
          feedback = null;
          showHint = false;
          await persist();
          renderWorkspace();
        }
      };
    });

    if (tallyShell && step.presetReport && step.targetView === "reports") {
      // Keep view aligned when switching steps
    }
  }

  renderWorkspace();
});

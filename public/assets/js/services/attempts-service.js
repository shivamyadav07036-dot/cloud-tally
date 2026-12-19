import {
  db,
  collection,
  doc,
  getDoc,
  getDocs,
  addDoc,
  setDoc,
  updateDoc
} from "../firebase-config.js";
import { getAnswerKey } from "./tests-service.js";

export async function getUserAttempts(uid) {
  const snap = await getDocs(collection(db, "users", uid, "attempts"));
  const list = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
  return list.sort((a, b) => String(b.startedAt || "").localeCompare(String(a.startedAt || "")));
}

export async function getAttemptById(uid, attemptId) {
  const snap = await getDoc(doc(db, "users", uid, "attempts", attemptId));
  return snap.exists() ? { id: snap.id, ...snap.data() } : null;
}

export async function findInProgressAttempt(uid, testId) {
  const all = await getUserAttempts(uid);
  return all.find((a) => a.testId === testId && a.status === "in_progress") || null;
}

export async function startOrResumeAttempt(uid, test) {
  const existing = await findInProgressAttempt(uid, test.id);
  if (existing) return existing;

  const statuses = {};
  (test.questions || []).forEach((q, idx) => {
    statuses[q.id] = idx === 0 ? "not-answered" : "not-visited";
  });

  const payload = {
    testId: test.id,
    testTitle: test.title,
    status: "in_progress",
    startedAt: new Date().toISOString(),
    durationSeconds: Number(test.durationMinutes || 15) * 60,
    remainingSeconds: Number(test.durationMinutes || 15) * 60,
    currentQuestionIndex: 0,
    answers: {},
    statuses
  };

  const ref = await addDoc(collection(db, "users", uid, "attempts"), payload);
  return { id: ref.id, ...payload };
}

export async function saveAttemptProgress(uid, attemptId, patch) {
  await updateDoc(doc(db, "users", uid, "attempts", attemptId), patch);
}

function normalizeAnswer(val) {
  return String(val ?? "").trim().toLowerCase();
}

export async function submitAttemptAndScore(uid, attemptId, test) {
  const attempt = await getAttemptById(uid, attemptId);
  if (!attempt) throw new Error("Attempt not found.");
  if (attempt.status === "submitted") return attempt;

  const submittedAt = new Date().toISOString();
  const totalDur = Number(attempt.durationSeconds || Number(test.durationMinutes || 15) * 60);
  const remaining = Math.max(0, Number(attempt.remainingSeconds ?? 0));
  const timeTakenSeconds = Math.max(1, totalDur - remaining);

  // 1. Mark attempt submitted first so Firestore rules allow reading answer key via marker
  await updateDoc(doc(db, "users", uid, "attempts", attemptId), {
    status: "submitted",
    submittedAt,
    timeTakenSeconds
  });

  // 2. Write submitted_tests marker verified by Firestore rules
  await setDoc(doc(db, "users", uid, "submitted_tests", test.id), {
    attemptId,
    testId: test.id,
    submittedAt
  });

  // 3. Fetch answer key & compute score (+4 correct, -1 wrong, 0 unanswered)
  const keyDoc = await getAnswerKey(test.id);
  const keyMap = keyDoc?.answers || {};
  const answers = attempt.answers || {};
  const scheme = test.markingScheme || { correct: 4, wrong: -1, unanswered: 0 };

  let correctCount = 0;
  let wrongCount = 0;
  let unansweredCount = 0;
  let score = 0;

  (test.questions || []).forEach((q) => {
    const userAns = answers[q.id];
    const hasAns = userAns !== undefined && userAns !== null && String(userAns).trim() !== "";
    if (!hasAns) {
      unansweredCount++;
      score += Number(scheme.unanswered ?? 0);
      return;
    }

    const expected = keyMap[q.id]?.correctAnswer;
    const isCorrect =
      q.type === "numerical"
        ? Number(userAns) === Number(expected)
        : normalizeAnswer(userAns) === normalizeAnswer(expected);

    if (isCorrect) {
      correctCount++;
      score += Number(scheme.correct ?? 4);
    } else {
      wrongCount++;
      score += Number(scheme.wrong ?? -1);
    }
  });

  const attemptedCount = correctCount + wrongCount;
  const accuracy = attemptedCount > 0 ? Math.round((correctCount / attemptedCount) * 100) : 0;

  const finalStats = {
    score,
    totalMarks: Number(test.totalMarks || (test.questions?.length || 10) * 4),
    correctCount,
    wrongCount,
    unansweredCount,
    accuracy,
    timeTakenSeconds
  };

  await updateDoc(doc(db, "users", uid, "attempts", attemptId), finalStats);
  return { ...attempt, status: "submitted", submittedAt, ...finalStats };
}

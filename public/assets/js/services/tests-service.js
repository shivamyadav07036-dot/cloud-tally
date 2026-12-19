import { db, collection, doc, getDoc, getDocs } from "../firebase-config.js";

export async function getAllTests() {
  const snap = await getDocs(collection(db, "mock_tests"));
  const tests = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
  return tests.sort((a, b) => Number(a.order || 99) - Number(b.order || 99));
}

export async function getTestById(testId) {
  const snap = await getDoc(doc(db, "mock_tests", testId));
  if (!snap.exists()) return null;
  return { id: snap.id, ...snap.data() };
}

export async function getAnswerKey(testId) {
  const snap = await getDoc(doc(db, "mock_test_answers", testId));
  if (!snap.exists()) return null;
  return snap.data();
}

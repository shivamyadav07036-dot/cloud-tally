// CLOUD-TALLY: Practice Workshop Firestore Service (with safe fallback)
import {
  db,
  collection,
  doc,
  getDoc,
  getDocs,
  setDoc
} from "../firebase-config.js";
import { WORKSHOPS_SEED } from "../data/workshops-seed.js";

const LOCAL_PROG_PREFIX = "cloud_tally_ws_progress_";
const LOCAL_SANDBOX_PREFIX = "cloud_tally_ws_sandbox_";

function readLocalJson(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    return raw ? JSON.parse(raw) : fallback;
  } catch {
    return fallback;
  }
}

function writeLocalJson(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    // Ignore storage quota errors
  }
}

export function createEmptySandbox() {
  return {
    company: null,
    features: {
      gstEnabled: false,
      gstin: "",
      inventoryEnabled: false,
      billWiseEnabled: false
    },
    groups: [],
    ledgers: [],
    vouchers: [],
    reportsViewed: [],
    createdAt: new Date().toISOString(),
    updatedAt: new Date().toISOString()
  };
}

export async function getAllWorkshops() {
  try {
    const snap = await getDocs(collection(db, "workshops"));
    if (!snap.empty) {
      const list = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
      return {
        workshops: list.sort((a, b) => Number(a.order || 99) - Number(b.order || 99)),
        source: "firestore"
      };
    }
  } catch (err) {
    console.warn("Workshops catalog fallback to built-in seed:", err?.code || err?.message);
  }
  return { workshops: WORKSHOPS_SEED, source: "seed" };
}

export async function getWorkshopById(workshopId) {
  const { workshops } = await getAllWorkshops();
  return workshops.find((w) => w.id === workshopId) || null;
}

export async function getUserWorkshopProgressMap(uid) {
  const localMap = readLocalJson(LOCAL_PROG_PREFIX + uid, {});
  try {
    const snap = await getDocs(collection(db, "users", uid, "workshops"));
    const remoteMap = {};
    snap.docs.forEach((d) => {
      remoteMap[d.id] = { id: d.id, ...d.data() };
    });
    const merged = { ...localMap, ...remoteMap };
    return merged;
  } catch (err) {
    console.warn("Workshop progress read fallback:", err?.code || err?.message);
    return localMap;
  }
}

export async function getUserWorkshopProgress(uid, workshopId) {
  const localMap = readLocalJson(LOCAL_PROG_PREFIX + uid, {});
  try {
    const snap = await getDoc(doc(db, "users", uid, "workshops", workshopId));
    if (snap.exists()) {
      return { id: snap.id, ...snap.data() };
    }
  } catch (err) {
    console.warn("Single workshop progress fallback:", err?.code || err?.message);
  }
  return localMap[workshopId] || null;
}

export async function saveWorkshopProgress(uid, workshopId, data) {
  const payload = {
    workshopId,
    currentStep: Number(data.currentStep || 0),
    completedSteps: Array.isArray(data.completedSteps) ? Array.from(new Set(data.completedSteps)) : [],
    status: data.status || "in_progress",
    totalSteps: Number(data.totalSteps || 0),
    startedAt: data.startedAt || new Date().toISOString(),
    completedAt: data.completedAt ?? null,
    lastUpdated: new Date().toISOString()
  };

  // Keep local backup synced for resilience if rules aren't deployed yet
  const localMap = readLocalJson(LOCAL_PROG_PREFIX + uid, {});
  localMap[workshopId] = payload;
  writeLocalJson(LOCAL_PROG_PREFIX + uid, localMap);

  try {
    await setDoc(doc(db, "users", uid, "workshops", workshopId), payload);
    return { savedTo: "firestore", payload };
  } catch (err) {
    console.warn("Workshop progress saved locally (Firestore unavailable):", err?.code || err?.message);
    return { savedTo: "local", payload, error: err };
  }
}

export async function getWorkshopSandbox(uid) {
  const local = readLocalJson(LOCAL_SANDBOX_PREFIX + uid, null);
  try {
    const snap = await getDoc(doc(db, "users", uid, "workshop_sandbox", "state"));
    if (snap.exists()) {
      return { ...createEmptySandbox(), ...snap.data() };
    }
  } catch (err) {
    console.warn("Workshop sandbox read fallback:", err?.code || err?.message);
  }
  return local ? { ...createEmptySandbox(), ...local } : createEmptySandbox();
}

export async function saveWorkshopSandbox(uid, sandbox) {
  const payload = {
    company: sandbox.company || null,
    features: {
      gstEnabled: Boolean(sandbox.features?.gstEnabled),
      gstin: String(sandbox.features?.gstin || ""),
      inventoryEnabled: Boolean(sandbox.features?.inventoryEnabled),
      billWiseEnabled: Boolean(sandbox.features?.billWiseEnabled)
    },
    groups: Array.isArray(sandbox.groups) ? sandbox.groups.slice(0, 100) : [],
    ledgers: Array.isArray(sandbox.ledgers) ? sandbox.ledgers.slice(0, 200) : [],
    vouchers: Array.isArray(sandbox.vouchers) ? sandbox.vouchers.slice(0, 200) : [],
    reportsViewed: Array.isArray(sandbox.reportsViewed) ? Array.from(new Set(sandbox.reportsViewed)).slice(0, 50) : [],
    createdAt: sandbox.createdAt || new Date().toISOString(),
    updatedAt: new Date().toISOString()
  };

  writeLocalJson(LOCAL_SANDBOX_PREFIX + uid, payload);

  try {
    await setDoc(doc(db, "users", uid, "workshop_sandbox", "state"), payload);
    return { savedTo: "firestore", payload };
  } catch (err) {
    console.warn("Workshop sandbox saved locally (Firestore unavailable):", err?.code || err?.message);
    return { savedTo: "local", payload, error: err };
  }
}

export async function resetWorkshopSandbox(uid) {
  const empty = createEmptySandbox();
  writeLocalJson(LOCAL_SANDBOX_PREFIX + uid, empty);
  try {
    await setDoc(doc(db, "users", uid, "workshop_sandbox", "state"), empty);
    return { resetIn: "firestore", sandbox: empty };
  } catch (err) {
    console.warn("Workshop sandbox reset locally:", err?.code || err?.message);
    return { resetIn: "local", sandbox: empty, error: err };
  }
}

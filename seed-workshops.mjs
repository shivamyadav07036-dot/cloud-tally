// CLOUD-TALLY: Admin/Seed Script for Firestore `workshops` collection
// Usage (with Firebase Admin / GOOGLE_APPLICATION_CREDENTIALS):
//   node scripts/seed-workshops.mjs
// Note: Requires `firebase-admin` installed or run via Firestore Console import.

import { WORKSHOPS_SEED } from "../public/assets/js/data/workshops-seed.js";

async function main() {
  if (process.argv.includes("--json")) {
    console.log(JSON.stringify(WORKSHOPS_SEED, null, 2));
    return;
  }

  let admin;
  try {
    admin = await import("firebase-admin");
  } catch {
    console.error("firebase-admin is not installed. Run with --json to inspect seed documents, or install firebase-admin to push directly to Firestore.");
    process.exitCode = 1;
    return;
  }

  if (!admin.default.apps.length) {
    admin.default.initializeApp();
  }
  const db = admin.default.firestore();
  const batch = db.batch();

  for (const workshop of WORKSHOPS_SEED) {
    const ref = db.collection("workshops").doc(workshop.id);
    batch.set(ref, {
      ...workshop,
      updatedAt: new Date().toISOString()
    });
  }

  await batch.commit();
  console.log(`Seeded ${WORKSHOPS_SEED.length} workshops into Firestore /workshops.`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});

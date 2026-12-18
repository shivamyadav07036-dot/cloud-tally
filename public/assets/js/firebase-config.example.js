// CLOUD-TALLY: Firebase Web SDK Configuration & Firestore Data Layer
import { initializeApp } from "https://www.gstatic.com/firebasejs/11.0.2/firebase-app.js";
import {
  getAuth,
  onAuthStateChanged,
  signInWithEmailAndPassword,
  createUserWithEmailAndPassword,
  sendPasswordResetEmail,
  updateProfile,
  signOut
} from "https://www.gstatic.com/firebasejs/11.0.2/firebase-auth.js";
import {
  getFirestore,
  collection,
  doc,
  getDoc,
  getDocs,
  setDoc,
  addDoc,
  updateDoc,
  deleteDoc,
  query,
  orderBy,
  serverTimestamp
} from "https://www.gstatic.com/firebasejs/11.0.2/firebase-firestore.js";

const firebaseConfig = {
  projectId: "cloud-tally",
  appId: "1:1021659186864:web:84b72dbecf1f36c6d6dd75",
  storageBucket: "cloud-tally.firebasestorage.app",
  apiKey: "YOUR_FIREBASE_API_KEY",
  authDomain: "cloud-tally.firebaseapp.com",
  messagingSenderId: "1021659186864",
  measurementId: "G-S3CHRWJNZ5"
};

export const app = initializeApp(firebaseConfig);
export const auth = getAuth(app);
export const db = getFirestore(app);

export {
  onAuthStateChanged,
  signInWithEmailAndPassword,
  createUserWithEmailAndPassword,
  sendPasswordResetEmail,
  updateProfile,
  signOut,
  collection,
  doc,
  getDoc,
  getDocs,
  setDoc,
  addDoc,
  updateDoc,
  deleteDoc,
  query,
  orderBy,
  serverTimestamp
};

export function e(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

export function formatINR(amount, symbol = "₹") {
  const num = Number(amount || 0);
  const abs = Math.abs(num).toLocaleString("en-IN", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
  return `${num < 0 ? "-" : ""}${symbol} ${abs}`;
}

export function companySubCol(uid, companyId, colName) {
  return collection(db, "users", uid, "companies", companyId, colName);
}

export async function getUserProfile(uid) {
  const snap = await getDoc(doc(db, "users", uid));
  return snap.exists() ? { id: snap.id, ...snap.data() } : null;
}

export async function ensureUserAndSeedDemo(user, fullNameOverride = "") {
  const userRef = doc(db, "users", user.uid);
  const userSnap = await getDoc(userRef);

  if (!userSnap.exists()) {
    await setDoc(userRef, {
      full_name: fullNameOverride || user.displayName || user.email.split("@")[0],
      email: user.email,
      role: "user",
      status: "active",
      active_company_id: "",
      created_at: new Date().toISOString()
    });
  }

  const companiesRef = collection(db, "users", user.uid, "companies");
  const compSnap = await getDocs(companiesRef);

  if (compSnap.empty) {
    await seedDemoCompany(user.uid);
  }
}

export async function seedDemoCompany(uid) {
  const companiesRef = collection(db, "users", uid, "companies");
  const compDoc = await addDoc(companiesRef, {
    name: "Apex Infotech Pvt Ltd",
    gstin: "27AABCA1234F1Z5",
    pan: "AABCA1234F",
    address: "402, Tech Park, Andheri East, Mumbai",
    state: "Maharashtra",
    currency_symbol: "₹",
    is_default: true,
    created_at: new Date().toISOString()
  });

  const cid = compDoc.id;
  await updateDoc(doc(db, "users", uid), { active_company_id: cid });

  const ledgers = [
    { name: "Sales Account", group_name: "Sales Accounts", group_type: "Income", opening_balance: 0, balance_type: "Cr", current_balance: 292640 },
    { name: "Purchase Account", group_name: "Purchase Accounts", group_type: "Expenses", opening_balance: 0, balance_type: "Dr", current_balance: 159300 },
    { name: "Office Rent & Utilities", group_name: "Indirect Expenses", group_type: "Expenses", opening_balance: 0, balance_type: "Dr", current_balance: 42000 },
    { name: "Capital Account", group_name: "Capital Account", group_type: "Liabilities", opening_balance: 500000, balance_type: "Cr", current_balance: 500000 },
    { name: "Output CGST", group_name: "Duties & Taxes", group_type: "Liabilities", opening_balance: 0, balance_type: "Cr", current_balance: 22320 },
    { name: "Output SGST", group_name: "Duties & Taxes", group_type: "Liabilities", opening_balance: 0, balance_type: "Cr", current_balance: 22320 }
  ];
  for (const l of ledgers) await addDoc(companySubCol(uid, cid, "ledgers"), l);

  const parties = [
    { name: "Reliance Retail Solutions", type: "customer", gstin: "27AAACR5055K1Z1", email: "accounts@relianceretail.in", phone: "9820112233", state: "Maharashtra", address: "BKC, Mumbai", opening_balance: 0, current_balance: 59000 },
    { name: "Infosys BPO Services", type: "customer", gstin: "29AAACI4798L1Z4", email: "billing@infosysbpo.com", phone: "9845098450", state: "Karnataka", address: "Electronic City, Bengaluru", opening_balance: 0, current_balance: 0 },
    { name: "TechSource Distributors", type: "supplier", gstin: "27AABCT9988G1Z9", email: "sales@techsource.in", phone: "9819001122", state: "Maharashtra", address: "Lamington Road, Mumbai", opening_balance: 0, current_balance: 35400 }
  ];
  const partyRefs = [];
  for (const p of parties) {
    const ref = await addDoc(companySubCol(uid, cid, "parties"), p);
    partyRefs.push({ id: ref.id, ...p });
  }

  const products = [
    { name: "Cloud ERP License (Annual)", sku: "CT-ERP-01", hsn_sac: "998314", category: "Software", unit: "Nos", purchase_price: 12000, selling_price: 25000, tax_rate: 18, stock_qty: 45, reorder_level: 10 },
    { name: "HP LaserJet Pro Printer", sku: "HW-PRN-02", hsn_sac: "844332", category: "Hardware", unit: "Nos", purchase_price: 15000, selling_price: 19500, tax_rate: 18, stock_qty: 8, reorder_level: 10 },
    { name: "GST Compliance Audit Pack", sku: "SRV-GST-03", hsn_sac: "998221", category: "Services", unit: "Pack", purchase_price: 3000, selling_price: 8500, tax_rate: 18, stock_qty: 100, reorder_level: 15 }
  ];
  for (const prod of products) await addDoc(companySubCol(uid, cid, "products"), prod);

  const banks = [
    { bank_name: "HDFC Bank Current A/c", account_number: "50200048912345", ifsc: "HDFC0000142", account_type: "Bank", opening_balance: 450000, current_balance: 511330 },
    { bank_name: "Petty Cash Drawer", account_number: "CASH-001", ifsc: "-", account_type: "Cash", opening_balance: 25000, current_balance: 25000 }
  ];
  for (const b of banks) await addDoc(companySubCol(uid, cid, "bank_accounts"), b);

  const today = new Date().toISOString().slice(0, 10);
  await addDoc(companySubCol(uid, cid, "invoices"), {
    invoice_number: "INV-2026-001",
    date: today,
    due_date: today,
    party_id: partyRefs[0].id,
    party_name: partyRefs[0].name,
    party_gstin: partyRefs[0].gstin,
    items: [{ name: "Cloud ERP License (Annual)", qty: 2, rate: 25000, tax_rate: 18, amount: 59000 }],
    subtotal: 50000,
    cgst: 4500,
    sgst: 4500,
    igst: 0,
    total_amount: 59000,
    paid_amount: 0,
    status: "unpaid",
    notes: "Annual SaaS subscription"
  });

  await addDoc(companySubCol(uid, cid, "invoices"), {
    invoice_number: "INV-2026-002",
    date: today,
    due_date: today,
    party_id: partyRefs[1].id,
    party_name: partyRefs[1].name,
    party_gstin: partyRefs[1].gstin,
    items: [{ name: "Cloud ERP License (Annual)", qty: 8, rate: 24750, tax_rate: 18, amount: 233640 }],
    subtotal: 198000,
    cgst: 0,
    sgst: 0,
    igst: 35640,
    total_amount: 233640,
    paid_amount: 233640,
    status: "paid",
    notes: "Inter-state supply (IGST)"
  });

  await addDoc(companySubCol(uid, cid, "purchases"), {
    bill_number: "PUR-2026-001",
    date: today,
    due_date: today,
    party_id: partyRefs[2].id,
    party_name: partyRefs[2].name,
    party_gstin: partyRefs[2].gstin,
    items: [{ name: "HP LaserJet Pro Printer", qty: 9, rate: 15000, tax_rate: 18, amount: 159300 }],
    subtotal: 135000,
    cgst: 12150,
    sgst: 12150,
    igst: 0,
    total_amount: 159300,
    paid_amount: 123900,
    status: "partial",
    notes: "Office hardware procurement"
  });

  await addDoc(companySubCol(uid, cid, "journal_entries"), {
    voucher_no: "JV-2026-001",
    date: today,
    narration: "Monthly office rent & utilities paid via HDFC Bank",
    items: [
      { ledger_name: "Office Rent & Utilities", debit: 42000, credit: 0 },
      { ledger_name: "HDFC Bank Current A/c", debit: 0, credit: 42000 }
    ],
    total_amount: 42000
  });

  return cid;
}
